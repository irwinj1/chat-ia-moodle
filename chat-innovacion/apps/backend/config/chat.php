<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Límites del chat
    |--------------------------------------------------------------------------
    |
    | mensajes_contexto: cuántos mensajes previos se envían al modelo en cada
    | petición. Guardar todo el historial no significa enviarlo todo: el costo
    | crecería sin límite y acabaría excediendo la ventana del modelo.
    |
    | tokens_diarios_por_usuario: tope de tokens de respuesta por día y usuario.
    | 0 = sin tope.
    |
    | retencion_meses: meses que se conservan las conversaciones archivadas sin
    | actividad antes de purgarlas. 0 = sin purga.
    |
    | max_caracteres_mensaje: longitud máxima de un mensaje del usuario.
    |
    */

    'mensajes_contexto' => (int) env('CHAT_MENSAJES_CONTEXTO', 20),

    'tokens_diarios_por_usuario' => (int) env('CHAT_TOKENS_DIARIOS_POR_USUARIO', 100000),

    'retencion_meses' => (int) env('CHAT_RETENCION_MESES', 12),

    'max_caracteres_mensaje' => (int) env('CHAT_MAX_CARACTERES_MENSAJE', 8000),

    /*
    |--------------------------------------------------------------------------
    | Comportamiento por defecto
    |--------------------------------------------------------------------------
    |
    | Esta es una plataforma de chat general: una conversación no exige agente.
    | Sin agente se usa este prompt, que solo fija el idioma y la honestidad,
    | sin imponerle al modelo una personalidad ni una especialidad.
    |
    | Dejarlo vacío (CHAT_PROMPT_SISTEMA="") envía la conversación sin mensaje
    | de sistema: el modelo se comporta tal cual viene de fábrica.
    |
    | temperatura_por_defecto se usa cuando no hay agente que la defina.
    |
    */

    'prompt_sistema' => env(
        'CHAT_PROMPT_SISTEMA',
        'Eres un asistente útil. Respondes en español, de forma clara y directa. '
        . 'Si no sabes algo o no estás seguro, lo dices en vez de inventarlo.'
    ),

    'temperatura_por_defecto' => (float) env('CHAT_TEMPERATURA', 0.7),

    /*
    |--------------------------------------------------------------------------
    | Límites del motor de agentes y herramientas
    |--------------------------------------------------------------------------
    */

    'agente_max_iteraciones'        => (int) env('AGENT_MAX_ITERATIONS', 6),
    'agente_max_llamadas_tool'      => (int) env('AGENT_MAX_TOOL_CALLS', 10),
    'agente_timeout_segundos'       => (int) env('AGENT_RUN_TIMEOUT', 180),
    'workspace_max_archivo_bytes'   => (int) env('WORKSPACE_MAX_FILE_BYTES', 5242880),
    'workspace_max_archivos_usuario' => (int) env('WORKSPACE_MAX_FILES_PER_USER', 50),

    /*
    |--------------------------------------------------------------------------
    | Archivos adjuntos en mensajes del chat
    |--------------------------------------------------------------------------
    */

    'max_archivos_por_mensaje'      => (int) env('CHAT_MAX_ARCHIVOS_MENSAJE', 5),
    'max_archivo_bytes'             => (int) env('CHAT_MAX_ARCHIVO_BYTES', 5242880),
    'max_caracteres_por_archivo'    => (int) env('CHAT_MAX_CARACTERES_ARCHIVO', 20000),
    'max_caracteres_archivos_total' => (int) env('CHAT_MAX_CARACTERES_ARCHIVOS_TOTAL', 40000),

];
