<x-mail::message>
# Hola{{ $nombre ? ', ' . $nombre : '' }}

Este es tu código para entrar a **{{ $plataforma }}**:

<x-mail::panel>
# {{ $codigo }}
</x-mail::panel>

Vence en {{ $minutos }} minutos y solo sirve una vez.

Si no pediste entrar, puedes ignorar este correo: sin el código nadie accede a
tu cuenta.

{{ $institucion }}
</x-mail::message>
