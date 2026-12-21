<x-mail::message>
# ¡Hola{{ $nombre ? ', ' . $nombre : '' }}!

Tu solicitud de registro en **{{ $plataforma }}** fue aprobada y tu cuenta ya se encuentra **activa**.

@if (count($roles) > 0)
**Rol(es) asignado(s):** {{ implode(', ', $roles) }}
@endif

Ya puedes ingresar con tu correo electrónico solicitando un código de acceso de un solo uso desde la pantalla de inicio de sesión.

{{ $institucion }}
</x-mail::message>
