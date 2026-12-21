<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Mail\CodigoAccesoMail;
use App\Models\MntCodigoAcceso;
use App\Models\MntUsuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Acceso con código de un solo uso enviado al correo.
 *
 * Sustituye a la contraseña: el usuario escribe su correo, recibe un código y
 * lo teclea. No hay nada que recordar ni que robar de una base filtrada.
 */
class CodigoAccesoService
{
    public function __construct(
        private readonly AuthService $auth,
    ) {}

    /**
     * Genera un código y lo envía por correo.
     *
     * **Responde igual exista o no la cuenta.** Si dijera "ese correo no está
     * registrado", cualquiera podría averiguar quién tiene cuenta probando
     * direcciones. El que no existe simplemente no recibe nada.
     *
     * @throws ApiException 429 si pide otro demasiado pronto
     */
    public function solicitar(string $email, ?string $ip = null): void
    {
        $usuario = MntUsuario::where('email', $email)->first();

        if ($usuario === null || ! $usuario->puedeIngresar()) {
            // Se registra para poder investigar, pero el cliente no lo nota
            Log::info('Código solicitado para un correo sin cuenta activa', ['email' => $email]);

            return;
        }

        $this->verificarEspera($usuario);

        $codigo = $this->generarCodigo();

        // Un código nuevo invalida el anterior: si no, quedarían varios vivos
        MntCodigoAcceso::where('usuario_id', $usuario->id)
            ->whereNull('usado_en')
            ->update(['usado_en' => now()]);

        MntCodigoAcceso::create([
            'usuario_id'  => $usuario->id,
            'codigo_hash' => Hash::make($codigo),
            'expira_en'   => now()->addMinutes((int) config('acceso.codigo.vigencia_minutos')),
            'ip'          => $ip,
        ]);

        Mail::to($usuario->email)->send(new CodigoAccesoMail($codigo, $usuario->nombre));
    }

    /**
     * Valida el código y devuelve la sesión.
     *
     * @return array<string, mixed> el mismo payload que devolvía el login
     *
     * @throws ApiException 422 si el código no sirve
     */
    public function verificar(string $email, string $codigo): array
    {
        $usuario = MntUsuario::where('email', $email)->first();

        if ($usuario === null || ! $usuario->puedeIngresar()) {
            throw $this->codigoInvalido();
        }

        $registro = MntCodigoAcceso::where('usuario_id', $usuario->id)
            ->whereNull('usado_en')
            ->latest('id')
            ->first();

        if ($registro === null || $registro->expira_en->isPast()) {
            throw $this->codigoInvalido();
        }

        if (! Hash::check(mb_strtoupper(trim($codigo)), $registro->codigo_hash)) {
            $registro->increment('intentos');

            // Sin esto, 6 caracteres se prueban por fuerza bruta
            if ($registro->intentos >= (int) config('acceso.codigo.max_intentos')) {
                $registro->update(['usado_en' => now()]);

                throw new ApiException(
                    'Demasiados intentos fallidos. Solicita un código nuevo',
                    422,
                    'CODIGO_BLOQUEADO',
                );
            }

            throw $this->codigoInvalido();
        }

        // De un solo uso: se marca antes de emitir el token
        $registro->update(['usado_en' => now()]);

        return $this->auth->iniciarSesionDe($usuario);
    }

    /**
     * Código en mayúsculas, con un alfabeto sin caracteres ambiguos.
     *
     * `random_int` y no `rand`: esto es material criptográfico.
     */
    private function generarCodigo(): string
    {
        $alfabeto = (string) config('acceso.codigo.alfabeto');
        $longitud = (int) config('acceso.codigo.longitud');
        $maximo   = mb_strlen($alfabeto) - 1;

        $codigo = '';

        for ($i = 0; $i < $longitud; $i++) {
            $codigo .= mb_substr($alfabeto, random_int(0, $maximo), 1);
        }

        return $codigo;
    }

    /**
     * @throws ApiException 429
     */
    private function verificarEspera(MntUsuario $usuario): void
    {
        $espera = (int) config('acceso.codigo.espera_reenvio_segundos');

        $ultimo = MntCodigoAcceso::where('usuario_id', $usuario->id)
            ->latest('id')
            ->first();

        if ($ultimo === null) {
            return;
        }

        $segundos = $ultimo->created_at->diffInSeconds(now());

        if ($segundos < $espera) {
            throw new ApiException(
                'Espera unos segundos antes de pedir otro código',
                429,
                'CODIGO_DEMASIADO_PRONTO',
            );
        }
    }

    /**
     * El mismo error para "no existe", "venció" y "no coincide": distinguirlos
     * le diría a quien prueba si acertó el correo.
     */
    private function codigoInvalido(): ApiException
    {
        return new ApiException('El código no es válido o ya venció', 422, 'CODIGO_INVALIDO');
    }

    /**
     * Borra los códigos vencidos o usados hace más de un día.
     */
    public function purgar(): int
    {
        return MntCodigoAcceso::where('created_at', '<', now()->subDay())->delete();
    }
}
