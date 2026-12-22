<?php

namespace App\Services\Chat;

use App\Exceptions\ApiException;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Extrae texto seguro y acotado de archivos enviados en el chat para que el
 * modelo de IA pueda analizarlos sin depender de herramientas externas.
 */
class ExtractorContenidoArchivoService
{
    public const EXTENSIONES_TEXTO = [
        'txt', 'md', 'csv', 'tsv', 'json', 'xml', 'yaml', 'yml',
        'log', 'html', 'htm', 'sql', 'php', 'js', 'ts', 'py',
        'java', 'css', 'c', 'cpp', 'cs',
    ];

    public const EXTENSIONES_OFFICE = ['docx', 'xlsx', 'pptx'];

    public const EXTENSIONES_PDF = ['pdf'];

    private const MAX_BYTES_DESCOMPRIMIDOS = 10485760;

    /** @return array<int, string> */
    public static function extensionesPermitidas(): array
    {
        return array_merge(self::EXTENSIONES_TEXTO, self::EXTENSIONES_OFFICE, self::EXTENSIONES_PDF);
    }

    /**
     * @param  array<int, UploadedFile>  $archivos
     * @return array<int, array{
     *     nombre: string,
     *     extension: string,
     *     mime_type: string,
     *     tamano_bytes: int,
     *     caracteres_extraidos: int,
     *     truncado: bool,
     *     extracto: string
     * }>
     */
    public function extraerDeArchivos(array $archivos): array
    {
        if ($archivos === []) {
            return [];
        }

        $maxArchivos = max(1, (int) config('chat.max_archivos_por_mensaje', 5));

        if (count($archivos) > $maxArchivos) {
            throw new ApiException(
                "Puedes adjuntar como máximo {$maxArchivos} archivos por mensaje",
                422,
                'CHAT_DEMASIADOS_ARCHIVOS',
            );
        }

        $maxBytes = max(1024, (int) config('chat.max_archivo_bytes', 5242880));
        $maxPorArchivo = max(1000, (int) config('chat.max_caracteres_por_archivo', 20000));
        $maxTotal = max($maxPorArchivo, (int) config('chat.max_caracteres_archivos_total', 40000));
        $restanteTotal = $maxTotal;
        $resultado = [];

        foreach ($archivos as $archivo) {
            $nombreOriginal = basename(str_replace('\\', '/', trim($archivo->getClientOriginalName())));
            $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

            if ($nombreOriginal === '' || ! in_array($extension, self::extensionesPermitidas(), true)) {
                throw new ApiException(
                    "El archivo «{$nombreOriginal}» no tiene un formato compatible para análisis",
                    422,
                    'CHAT_ARCHIVO_NO_PERMITIDO',
                );
            }

            $binario = @file_get_contents($archivo->getRealPath());

            if (! is_string($binario) || $binario === '') {
                throw new ApiException(
                    "El archivo «{$nombreOriginal}» está vacío o no se pudo leer",
                    422,
                    'CHAT_ARCHIVO_VACIO',
                );
            }

            $tamano = strlen($binario);

            if ($tamano > $maxBytes) {
                $mb = round($maxBytes / 1048576, 1);

                throw new ApiException(
                    "El archivo «{$nombreOriginal}» supera el límite permitido de {$mb} MB",
                    422,
                    'CHAT_ARCHIVO_DEMASIADO_GRANDE',
                );
            }

            $textoCrudo = $this->extraerTexto($binario, $extension, $nombreOriginal);
            $textoLimpio = $this->sanearTexto($textoCrudo);

            if ($textoLimpio === '') {
                throw new ApiException(
                    "No se pudo extraer texto analizable de «{$nombreOriginal}»"
                    . ($extension === 'pdf' ? ' (puede tratarse de un PDF escaneado sin texto seleccionable)' : ''),
                    422,
                    'CHAT_ARCHIVO_SIN_TEXTO',
                );
            }

            $limite = min($maxPorArchivo, max(0, $restanteTotal));
            $longitudOriginal = mb_strlen($textoLimpio, 'UTF-8');
            $truncado = $longitudOriginal > $limite;
            $extracto = $truncado ? mb_substr($textoLimpio, 0, $limite, 'UTF-8') : $textoLimpio;
            $caracteres = mb_strlen($extracto, 'UTF-8');
            $restanteTotal = max(0, $restanteTotal - $caracteres);

            $mime = trim((string) ($archivo->getMimeType() ?: $archivo->getClientMimeType() ?: 'application/octet-stream'));

            $resultado[] = [
                'nombre'               => Str::limit($nombreOriginal, 200, ''),
                'extension'            => $extension,
                'mime_type'            => Str::limit($mime, 120, ''),
                'tamano_bytes'         => $tamano,
                'caracteres_extraidos' => $caracteres,
                'truncado'             => $truncado,
                'extracto'             => $extracto,
            ];
        }

        return $resultado;
    }

    private function extraerTexto(string $binario, string $extension, string $nombre): string
    {
        if (in_array($extension, self::EXTENSIONES_TEXTO, true)) {
            if (in_array($extension, ['html', 'htm'], true)) {
                $sinScripts = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $binario) ?? $binario;

                return html_entity_decode(strip_tags($sinScripts), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            return $binario;
        }

        return match ($extension) {
            'docx'  => $this->extraerDocx($binario, $nombre),
            'xlsx'  => $this->extraerXlsx($binario, $nombre),
            'pptx'  => $this->extraerPptx($binario, $nombre),
            'pdf'   => $this->extraerPdf($binario),
            default => '',
        };
    }

    private function extraerDocx(string $binario, string $nombre): string
    {
        $entradas = $this->leerEntradasZip($binario, ['word/document.xml']);
        $xml = $entradas['word/document.xml'] ?? null;

        if (! is_string($xml) || $xml === '') {
            throw new ApiException("El archivo DOCX «{$nombre}» está dañado o no es válido", 422, 'CHAT_ARCHIVO_INVALIDO');
        }

        $dom = $this->cargarXml($xml);
        if ($dom === null) {
            return '';
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $parrafos = $xpath->query('//w:body//w:p');

        if ($parrafos === false) {
            return '';
        }

        $lineas = [];
        foreach ($parrafos as $p) {
            $nodosTexto = $xpath->query('.//w:t', $p);
            if ($nodosTexto === false) {
                continue;
            }

            $linea = '';
            foreach ($nodosTexto as $t) {
                $linea .= $t->textContent;
            }

            $linea = trim($linea);
            if ($linea !== '') {
                $lineas[] = $linea;
            }
        }

        return implode("\n", $lineas);
    }

    private function extraerXlsx(string $binario, string $nombre): string
    {
        $entradas = $this->leerEntradasZip($binario, null, static fn (string $ruta): bool => $ruta === 'xl/sharedStrings.xml'
            || (bool) preg_match('#^xl/worksheets/sheet\d+\.xml$#', $ruta));

        $hojas = array_filter(
            array_keys($entradas),
            static fn (string $ruta): bool => str_starts_with($ruta, 'xl/worksheets/sheet'),
        );

        if ($hojas === []) {
            throw new ApiException("El archivo XLSX «{$nombre}» está dañado o no contiene hojas", 422, 'CHAT_ARCHIVO_INVALIDO');
        }

        natsort($hojas);

        $cadenasCompartidas = [];
        if (isset($entradas['xl/sharedStrings.xml'])) {
            $domShared = $this->cargarXml($entradas['xl/sharedStrings.xml']);
            if ($domShared !== null) {
                $xpathShared = new DOMXPath($domShared);
                $xpathShared->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $items = $xpathShared->query('//s:si');
                if ($items !== false) {
                    foreach ($items as $si) {
                        $cadenasCompartidas[] = trim($si->textContent);
                    }
                }
            }
        }

        $salida = [];
        $numHoja = 0;

        foreach ($hojas as $rutaHoja) {
            $numHoja++;
            $dom = $this->cargarXml($entradas[$rutaHoja]);
            if ($dom === null) {
                continue;
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $filas = $xpath->query('//s:sheetData/s:row');
            if ($filas === false) {
                continue;
            }

            $lineasHoja = [];
            foreach ($filas as $fila) {
                $celdas = $xpath->query('./s:c', $fila);
                if ($celdas === false) {
                    continue;
                }

                $valores = [];
                foreach ($celdas as $celda) {
                    $attrTipo = $celda->attributes?->getNamedItem('t');
                    $tipo = $attrTipo !== null ? (string) $attrTipo->nodeValue : '';
                    $listaV = $xpath->query('./s:v', $celda);
                    $listaIs = $xpath->query('./s:is', $celda);
                    $valorNodo = $listaV !== false ? $listaV->item(0) : null;
                    $inlineNodo = $listaIs !== false ? $listaIs->item(0) : null;

                    $valor = '';
                    if ($tipo === 's' && $valorNodo !== null) {
                        $idx = (int) trim($valorNodo->textContent);
                        $valor = $cadenasCompartidas[$idx] ?? '';
                    } elseif ($tipo === 'inlineStr' && $inlineNodo !== null) {
                        $valor = trim($inlineNodo->textContent);
                    } elseif ($valorNodo !== null) {
                        $valor = trim($valorNodo->textContent);
                    }

                    $valores[] = str_replace(["\r", "\n", "\t"], ' ', $valor);
                }

                if (implode('', $valores) !== '') {
                    $lineasHoja[] = implode(' | ', $valores);
                }

                if (count($lineasHoja) >= 400) {
                    break;
                }
            }

            if ($lineasHoja !== []) {
                $salida[] = "--- Hoja {$numHoja} ---\n" . implode("\n", $lineasHoja);
            }
        }

        return implode("\n\n", $salida);
    }
    private function extraerPptx(string $binario, string $nombre): string
    {
        $entradas = $this->leerEntradasZip($binario, null, static fn (string $ruta): bool => (bool) preg_match('#^ppt/slides/slide\d+\.xml$#', $ruta));

        if ($entradas === []) {
            throw new ApiException("El archivo PPTX «{$nombre}» está dañado o no contiene diapositivas", 422, 'CHAT_ARCHIVO_INVALIDO');
        }

        $rutas = array_keys($entradas);
        natsort($rutas);

        $salida = [];
        foreach ($rutas as $ruta) {
            $dom = $this->cargarXml($entradas[$ruta]);
            if ($dom === null) {
                continue;
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $nodos = $xpath->query('//a:t');
            if ($nodos === false) {
                continue;
            }

            $fragmentos = [];
            foreach ($nodos as $nodo) {
                $txt = trim($nodo->textContent);
                if ($txt !== '') {
                    $fragmentos[] = $txt;
                }
            }

            if ($fragmentos !== []) {
                $num = preg_replace('/\D+/', '', basename($ruta)) ?: '?';
                $salida[] = "--- Diapositiva {$num} ---\n" . implode(' ', $fragmentos);
            }
        }

        return implode("\n\n", $salida);
    }

    private function extraerPdf(string $binario): string
    {
        if (! str_starts_with($binario, '%PDF-')) {
            return '';
        }

        $bloques = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binario, $matches) > 0) {
            $acumuladoBytes = 0;

            foreach ($matches[1] as $streamCrudo) {
                $datos = @gzuncompress($streamCrudo);
                if (! is_string($datos)) {
                    $datos = @gzinflate($streamCrudo);
                }
                if (! is_string($datos)) {
                    $datos = $streamCrudo;
                }

                $acumuladoBytes += strlen($datos);
                if ($acumuladoBytes > self::MAX_BYTES_DESCOMPRIMIDOS) {
                    break;
                }

                $extraido = $this->extraerTextoDeStreamPdf($datos);
                if ($extraido !== '') {
                    $bloques[] = $extraido;
                }
            }
        }

        if ($bloques === []) {
            $directo = $this->extraerTextoDeStreamPdf($binario);
            if ($directo !== '') {
                $bloques[] = $directo;
            }
        }

        return implode("\n", $bloques);
    }

    private function extraerTextoDeStreamPdf(string $stream): string
    {
        if (! str_contains($stream, 'BT') || ! str_contains($stream, 'ET')) {
            return '';
        }

        $lineas = [];

        if (preg_match_all('/BT\b(.*?)\bET/s', $stream, $btMatches) > 0) {
            foreach ($btMatches[1] as $bloque) {
                $textoBloque = [];

                if (preg_match_all('/(\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>)\s*(?:Tj|\'|")/s', $bloque, $tjMatches) > 0) {
                    foreach ($tjMatches[1] as $token) {
                        $decodificado = $this->decodificarTokenPdf($token);
                        if ($decodificado !== '') {
                            $textoBloque[] = $decodificado;
                        }
                    }
                }

                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $bloque, $arrMatches) > 0) {
                    foreach ($arrMatches[1] as $contenidoArr) {
                        if (preg_match_all('/(\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>)/s', $contenidoArr, $elemMatches) > 0) {
                            $parte = '';
                            foreach ($elemMatches[1] as $token) {
                                $parte .= $this->decodificarTokenPdf($token);
                            }
                            if (trim($parte) !== '') {
                                $textoBloque[] = $parte;
                            }
                        }
                    }
                }

                $unido = trim(implode(' ', $textoBloque));
                if ($unido !== '') {
                    $lineas[] = $unido;
                }
            }
        }

        return implode("\n", $lineas);
    }
    private function decodificarTokenPdf(string $token): string
    {
        if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
            $interior = substr($token, 1, -1);
            $interior = preg_replace_callback('/\\\\([0-7]{1,3})/', static fn (array $m): string => chr((int) octdec($m[1])), $interior) ?? $interior;
            $interior = str_replace(
                ['\\n', '\\r', '\\t', '\\b', '\\f', '\\(', '\\)', '\\\\'],
                ["\n", "\r", "\t", '', '', '(', ')', '\\'],
                $interior,
            );

            if (str_starts_with($interior, "\xFE\xFF")) {
                return mb_convert_encoding(substr($interior, 2), 'UTF-8', 'UTF-16BE');
            }

            return mb_check_encoding($interior, 'UTF-8')
                ? $interior
                : mb_convert_encoding($interior, 'UTF-8', 'Windows-1252');
        }

        if (str_starts_with($token, '<') && str_ends_with($token, '>')) {
            $hex = preg_replace('/\s+/', '', substr($token, 1, -1)) ?? '';
            if ($hex === '') {
                return '';
            }
            if (strlen($hex) % 2 !== 0) {
                $hex .= '0';
            }
            $bytes = @hex2bin($hex);
            if (! is_string($bytes) || $bytes === '') {
                return '';
            }
            if (str_starts_with($bytes, "\xFE\xFF")) {
                return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
            }
            if (strlen($bytes) % 2 === 0 && str_contains($bytes, "\x00")) {
                return mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
            }

            return mb_check_encoding($bytes, 'UTF-8')
                ? $bytes
                : mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        }

        return '';
    }
    /**
     * Lector ZIP mínimo en PHP puro (Central Directory + deflate vía zlib) para
     * leer DOCX/XLSX/PPTX sin depender de la extensión php-zip ni de shells.
     *
     * @param  array<int, string>|null  $rutasExactas
     * @param  (callable(string): bool)|null  $filtro
     * @return array<string, string>
     */
    private function leerEntradasZip(string $binario, ?array $rutasExactas = null, ?callable $filtro = null): array
    {
        $longitud = strlen($binario);
        if ($longitud < 22 || ! str_starts_with($binario, "PK\x03\x04")) {
            return [];
        }

        $busquedaInicio = max(0, $longitud - 65557);
        $eocdPos = strrpos(substr($binario, $busquedaInicio), "PK\x05\x06");

        if ($eocdPos === false) {
            return [];
        }

        $eocdPos += $busquedaInicio;
        $eocd = unpack('Vsignature/vdisk/vcdDisk/ventriesDisk/ventriesTotal/VcdSize/VcdOffset/vcommentLen', substr($binario, $eocdPos, 22));

        if (! is_array($eocd)) {
            return [];
        }

        $offset = (int) $eocd['cdOffset'];
        $totalEntradas = min((int) $eocd['entriesTotal'], 500);
        $entradas = [];
        $bytesLeidos = 0;

        for ($i = 0; $i < $totalEntradas; $i++) {
            if ($offset + 46 > $longitud || substr($binario, $offset, 4) !== "PK\x01\x02") {
                break;
            }

            $cd = unpack(
                'Vsig/vverMade/vverNeeded/vflags/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vinternAttr/VexternAttr/VlocalOffset',
                substr($binario, $offset, 46),
            );

            if (! is_array($cd)) {
                break;
            }

            $nameLen = (int) $cd['nameLen'];
            $extraLen = (int) $cd['extraLen'];
            $commentLen = (int) $cd['commentLen'];
            $nombreEntrada = substr($binario, $offset + 46, $nameLen);
            $offset += 46 + $nameLen + $extraLen + $commentLen;

            $coincide = ($rutasExactas !== null && in_array($nombreEntrada, $rutasExactas, true))
                || ($filtro !== null && $filtro($nombreEntrada));

            if (! $coincide) {
                continue;
            }

            $localOffset = (int) $cd['localOffset'];
            if ($localOffset + 30 > $longitud || substr($binario, $localOffset, 4) !== "PK\x03\x04") {
                continue;
            }

            $lh = unpack('Vsig/vver/vflags/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($binario, $localOffset, 30));
            if (! is_array($lh)) {
                continue;
            }

            $datosOffset = $localOffset + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $compSize = (int) $cd['compSize'];
            $uncompSize = (int) $cd['uncompSize'];

            if ($compSize < 0 || $uncompSize > self::MAX_BYTES_DESCOMPRIMIDOS || $datosOffset + $compSize > $longitud) {
                continue;
            }

            $datosComp = substr($binario, $datosOffset, $compSize);
            $metodo = (int) $cd['method'];

            $contenido = match ($metodo) {
                0       => $datosComp,
                8       => @gzinflate($datosComp),
                default => false,
            };

            if (! is_string($contenido)) {
                continue;
            }

            $bytesLeidos += strlen($contenido);
            if ($bytesLeidos > self::MAX_BYTES_DESCOMPRIMIDOS) {
                break;
            }

            $entradas[$nombreEntrada] = $contenido;
        }

        return $entradas;
    }

    private function cargarXml(string $xml): ?DOMDocument
    {
        $dom = new DOMDocument();
        $previo = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        return $ok ? $dom : null;
    }

    private function sanearTexto(string $texto): string
    {
        if (! mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
        }

        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? $texto;
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;

        return trim($texto);
    }
}
