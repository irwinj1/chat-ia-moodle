<?php

namespace App\Integrations\BusquedaWeb\Dto;

final readonly class ResultadoBusquedaWebDto
{
    public function __construct(
        public string $titulo,
        public string $url,
        public string $resumen,
        public ?string $publicadoEn = null,
        public ?string $fuente = null,
    ) {}

    /**
     * @return array{titulo: string, url: string, resumen: string, publicado_en: ?string, fuente: ?string}
     */
    public function aArreglo(): array
    {
        return [
            'titulo'       => $this->titulo,
            'url'          => $this->url,
            'resumen'      => $this->resumen,
            'publicado_en' => $this->publicadoEn,
            'fuente'       => $this->fuente,
        ];
    }
}
