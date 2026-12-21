<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy institucional de modelos de IA
    |--------------------------------------------------------------------------
    |
    | Gateway compatible con la API de OpenAI. La API key solo vive aquí: nunca
    | se envía al navegador. Los dos timeouts están separados a propósito: en
    | una respuesta en streaming lo que debe acotarse es la conexión (primer
    | byte), no la duración total de la generación.
    |
    */

    'proxy_ia' => [
        'base_url'                 => env('AI_PROXY_BASE_URL', 'https://proxyia.egob.sv/v1'),
        'api_key'                  => env('AI_PROXY_API_KEY', ''),
        'require_user_virtual_key' => (bool) env('AI_PROXY_REQUIRE_USER_VIRTUAL_KEY', false),
        'connect_timeout'          => (int) env('AI_PROXY_CONNECT_TIMEOUT', 10),
        'stream_timeout'           => (int) env('AI_PROXY_STREAM_TIMEOUT', 300),
        'ollama_max_concurrency'   => (int) env('AI_OLLAMA_MAX_CONCURRENCY', 2),
    ],

    'sandbox' => [
        'enabled'  => (bool) env('SANDBOX_ENABLED', false),
        'base_url' => env('SANDBOX_BASE_URL', 'http://sandbox:9090'),
        'token'    => env('SANDBOX_TOKEN', ''),
        'timeout'  => (int) env('SANDBOX_TIMEOUT', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Búsqueda web para respuestas actualizadas (chat y motor de agentes)
    |--------------------------------------------------------------------------
    |
    | Por defecto apunta al servicio interno SearXNG desplegado en ollama-litellm
    | sobre `ia_gateway_net`, con respaldo configurable (duckduckgo) y soporte
    | opcional para LiteLLM `/search`, Tavily o Brave Search.
    |
    */

    'busqueda_web' => [
        'enabled'           => (bool) env('WEB_SEARCH_ENABLED', true),
        'provider'          => env('WEB_SEARCH_PROVIDER', 'searxng'),
        'fallback_provider' => env('WEB_SEARCH_FALLBACK_PROVIDER', 'duckduckgo'),
        'searxng_url'       => env('WEB_SEARCH_SEARXNG_URL', 'http://searxng:8080'),
        'litellm_tool'      => env('WEB_SEARCH_LITELLM_TOOL', 'litellm-searxng'),
        'tavily_api_key'    => env('WEB_SEARCH_TAVILY_API_KEY', ''),
        'brave_api_key'     => env('WEB_SEARCH_BRAVE_API_KEY', ''),
        'timeout'           => (int) env('WEB_SEARCH_TIMEOUT', 10),
        'max_results'       => (int) env('WEB_SEARCH_MAX_RESULTS', 5),
        'max_snippet_chars' => (int) env('WEB_SEARCH_MAX_SNIPPET_CHARS', 400),
    ],

];
