<?php

use Illuminate\Support\Str;

return [

    // Controlador de sesiones
    'driver' => env('SESSION_DRIVER', 'file'),

    // Duración de la sesión en minutos
    'lifetime' => env('SESSION_LIFETIME', 120),

    'expire_on_close' => false,

    // Encriptación del contenido de la sesión
    'encrypt' => false,

    // Directorio de almacenamiento
    'files' => storage_path('framework/sessions'),

    // Conexión a la base de datos
    'connection' => env('SESSION_CONNECTION', null),

    // Tabla de sesiones
    'table' => 'sessions',

    'store' => env('SESSION_STORE', null),

    // Limpieza automática de sesiones vencidas
    'lottery' => [2, 100],

    // Nombre de la cookie
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'sistenvio'), '_').'_session'
    ),

    // Ruta de la cookie
    'path' => env('SESSION_PATH', '/'),

    // Dominio de la cookie
    'domain' => env('SESSION_DOMAIN', null),

    // Seguridad HTTPS
    'secure' => env('SESSION_SECURE_COOKIE', false),

    'http_only' => true,

    'same_site' => 'lax',

];
