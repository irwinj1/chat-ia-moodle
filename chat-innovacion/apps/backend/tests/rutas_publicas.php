<?php

/*
|--------------------------------------------------------------------------
| Rutas públicas del proyecto
|--------------------------------------------------------------------------
|
| Rutas de api/* que no exigen JWT (->withoutMiddleware('auth:api')), como
| "MÉTODO uri" (p. ej. 'GET api/catalogos/{catalogo}'). Las verifica
| tests/Feature/RutasProtegidasTest.php: una ruta pública que no esté aquí
| hace fallar la suite. Cada ruta lleva un comentario con la razón por la
| que es pública.
|
| Este archivo es del proyecto: la plantilla lo trae vacío y no lo cambia.
| Las rutas públicas de los módulos de la plantilla (login, refresh) están
| en el propio test; si el proyecto quita una, no hay que tocar nada. Una
| ruta que solo existe en algunos entornos también se declara aquí.
|
*/

return [
    // Registro público: crear una cuenta es, por definición, previo a tener
    // sesión. El rol lo fija el servidor (siempre USUARIO), nunca la petición.
    'POST api/auth/registro',

    // Acceso por código: pedirlo y canjearlo son, por definición, previos a
    // tener sesión. Van con throttle porque solicitar() envía un correo.
    'POST api/auth/codigo/solicitar',
    'POST api/auth/codigo/verificar',

    // Identidad visual de la plataforma (nombre, textos e imágenes): se necesita
    // antes de iniciar sesión para renderizar la pantalla de login y registro.
    'GET api/sistema/apariencia',
    'GET api/sistema/apariencia/imagen/{tipo}',
];
