<?php

declare(strict_types=1);

require_once __DIR__ . '/NextcloudClient.php';

$nextcloudUrl = getenv('NEXTCLOUD_URL') ?: '';
$user = getenv('NEXTCLOUD_USER') ?: '';
$pass = getenv('NEXTCLOUD_PASS') ?: '';

if ($nextcloudUrl === '' || $user === '' || $pass === '') {
    fwrite(STDERR, "Faltan variables de entorno obligatorias:\n");
    fwrite(STDERR, "- NEXTCLOUD_URL\n- NEXTCLOUD_USER\n- NEXTCLOUD_PASS\n");
    fwrite(STDERR, "\nEjemplo:\n");
    fwrite(STDERR, "NEXTCLOUD_URL=\"https://tu-nextcloud\" NEXTCLOUD_USER=\"tu_usuario\" NEXTCLOUD_PASS=\"tu_password\" php ejemplo_uso.php\n");
    exit(1);
}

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
