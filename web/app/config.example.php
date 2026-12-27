<?php
// Plantilla de config.php. La rellena install.php; también puedes copiarla y hacerlo a mano.
return [
    // Dirección pública, sin barra final. Vale una subcarpeta: https://ejemplo.com/blogroll
    'base_url' => 'https://ejemplo.com',

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'blogroll',
        'user' => '',
        'password' => '',
        // Comienzo del nombre de las tablas, para compartir la base de datos con otras aplicaciones.
        'prefix' => 'blogroll_',
    ],

    // Google Cloud Console > APIs y servicios > Credenciales > ID de cliente de OAuth (aplicación web).
    // URI de redirección autorizado: <base_url>/auth/callback
    'google' => [
        'client_id' => '',
        'client_secret' => '',
    ],

    // Extra opcional: pedir etiquetas a una IA cuando no haya ninguna que sugerir. Sin api_key no se usa.
    // Sirve cualquier servicio compatible con la API «Responses» de OpenAI.
    'ai' => [
        'api_key' => '',
        'url' => 'https://api.openai.com/v1/responses',
        'model' => 'gpt-6-astra',
        // Nombre del proveedor, tal como saldrá en la página de privacidad.
        'provider' => 'OpenAI',
    ],

    // Datos que muestra la página de privacidad.
    'legal' => [
        'controller' => '', // Persona o empresa responsable de los datos
        'email' => '', // Correo para consultas y peticiones sobre datos
        'hosting' => '', // Nombre de tu empresa de hosting
        'updated' => '27 de diciembre de 2026',
    ],

    // Zona horaria con la que se muestran las fechas.
    'timezone' => 'Europe/Madrid',
];
