<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Acceso por código de un solo uso
    |--------------------------------------------------------------------------
    |
    | El usuario escribe su correo y recibe un código; no hay contraseña.
    |
    | duracion_sesion_minutos es lo que dura la sesión antes de volver al
    | login. Se aplica a JWT_TTL y JWT_REFRESH_TTL juntos: el interceptor de
    | Axios renueva el token vencido sin avisar, así que quien decide cuándo
    | el usuario vuelve al login es el refresh, no el ttl.
    |
    | longitud: dígitos y letras. 6 alfanuméricos en mayúscula (sin los
    | caracteres ambiguos) son ~1.000 millones de combinaciones, suficiente
    | con el límite de intentos y la expiración corta.
    |
    | max_intentos: fallos permitidos sobre un mismo código antes de anularlo.
    | Sin esto, 6 caracteres se podrían probar por fuerza bruta.
    |
    | espera_reenvio_segundos: tiempo mínimo entre dos solicitudes del mismo
    | correo. Evita usar la plataforma para bombardear un buzón ajeno.
    |
    */

    'duracion_sesion_minutos' => (int) env('SESSION_TTL_MINUTES', 30),

    'codigo' => [
        'longitud'                => (int) env('CODIGO_LONGITUD', 6),
        'vigencia_minutos'        => (int) env('CODIGO_VIGENCIA_MINUTOS', 10),
        'max_intentos'            => (int) env('CODIGO_MAX_INTENTOS', 5),
        'espera_reenvio_segundos' => (int) env('CODIGO_ESPERA_REENVIO', 60),

        /*
        | Alfabeto sin caracteres que se confunden al leerlos de un correo:
        | sin O/0, I/1/L, S/5, B/8, Z/2. Quien teclea mal un código cree que
        | el sistema falla, y el soporte lo paga.
        */
        'alfabeto' => 'ACDEFGHJKMNPQRTUVWXY34679',
    ],

];
