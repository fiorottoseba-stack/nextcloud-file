<?php

declare(strict_types=1);

require_once __DIR__ . '/NextcloudClient.php';

$nextcloudUrl = getenv('NEXTCLOUD_URL') ?: 'https://storage.telinforonline.com.ar';
$user = getenv('NEXTCLOUD_USER') ?: 'Snissero';
$pass = getenv('NEXTCLOUD_PASS') ?: 'Magdalena12345.';

$client = new NextcloudClient($nextcloudUrl, $user, $pass);

try {
    echo "Conectando a: {$nextcloudUrl}\n";
    echo "Usuario: {$user}\n\n";

    echo "=== Carpetas en / ===\n";
    $folders = $client->listFolders('/');
    foreach ($folders as $folder) {
        echo "- {$folder['name']} ({$folder['path']})\n";
    }

    echo "\n=== Archivos en / ===\n";
    $files = $client->listFiles('/');
    foreach ($files as $file) {
        $size = $file['size'] ?? 0;
        echo "- {$file['name']} ({$file['path']}) - {$size} bytes\n";
    }

    // Descargar un archivo puntual:
    // $client->downloadFile('/Documentos/mi-archivo.pdf', __DIR__ . '/descargas/mi-archivo.pdf');

    // Copiar una carpeta completa /test/ a local (recursivo):
    // $client->downloadFolder('/test/', __DIR__ . '/descargas/test');

} catch (Throwable $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
