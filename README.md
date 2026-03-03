# Cómo usar la librería PHP de Nextcloud

Esta librería usa **WebDAV** de Nextcloud para:

- Listar carpetas.
- Listar archivos.
- Descargar un archivo a tu servidor local.

## 1) Requisitos

- PHP 8.0+
- Extensión `curl`
- Extensión `dom`

Podés verificarlo con:

```bash
php -m | grep -E 'curl|dom'
```

## 2) Archivos

- `NextcloudClient.php` → clase reutilizable.
- `ejemplo_uso.php` → ejemplo ejecutable.

## 3) Uso básico (copiar/pegar)

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/NextcloudClient.php';

$nextcloudUrl = 'https://storage.telinforonline.com.ar';
$user = 'Snissero';
$pass = 'Magdalena12345.';

$client = new NextcloudClient($nextcloudUrl, $user, $pass);

try {
    // Listar carpetas en raíz
    $carpetas = $client->listFolders('/');
    print_r($carpetas);

    // Listar archivos en raíz
    $archivos = $client->listFiles('/');
    print_r($archivos);

    // Descargar archivo remoto -> local
    // Ajustá la ruta remota al archivo real que tengas en Nextcloud
    $client->downloadFile('/Documentos/mi-archivo.pdf', __DIR__ . '/descargas/mi-archivo.pdf');

    echo "OK\n";
} catch (Throwable $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
```

## 4) Ejecutar el ejemplo incluido

### Linux / macOS

```bash
export NEXTCLOUD_URL="https://storage.telinforonline.com.ar"
export NEXTCLOUD_USER="Snissero"
export NEXTCLOUD_PASS="Magdalena12345."
php ejemplo_uso.php
```

### Windows (PowerShell)

```powershell
$env:NEXTCLOUD_URL="https://storage.telinforonline.com.ar"
$env:NEXTCLOUD_USER="Snissero"
$env:NEXTCLOUD_PASS="Magdalena12345."
php .\ejemplo_uso.php
```

> Si no seteás variables de entorno, `ejemplo_uso.php` usa esos valores por defecto.

## 5) Formato de respuesta

### `listFolders('/')`
Devuelve un array como:

```php
[
  [
    'name' => 'Documentos',
    'path' => '/Documentos/',
    'lastModified' => 'Tue, 12 Mar 2024 10:30:00 GMT'
  ],
  // ...
]
```

### `listFiles('/')`
Devuelve un array como:

```php
[
  [
    'name' => 'reporte.pdf',
    'path' => '/reporte.pdf',
    'size' => 284019,
    'lastModified' => 'Tue, 12 Mar 2024 10:35:00 GMT',
    'mimeType' => 'application/pdf'
  ],
  // ...
]
```

## 6) Recomendaciones

- En producción, **no hardcodees credenciales**; usá variables de entorno.
- Probá primero con `listFolders('/')` para validar conexión.
- Si falla con credenciales correctas, verificá que el usuario tenga permisos sobre la carpeta/archivo.


## 7) Probar desde el explorador (rápido)

Sí: podés probar conectividad WebDAV desde el navegador escribiendo una URL como esta:

```text
https://storage.telinforonline.com.ar/remote.php/dav/files/Snissero/
```

Si querés abrir una carpeta concreta:

```text
https://storage.telinforonline.com.ar/remote.php/dav/files/Snissero/Documentos/
```

> Importante:
> - El usuario en la URL debe ir URL-encoded si tiene espacios o símbolos.
> - Algunos navegadores no muestran bien WebDAV (XML crudo o descarga), pero sirve para validar que responde.
> - Si querés validar mejor, usá `curl`:

```bash
curl -u "Snissero:Magdalena12345." -X PROPFIND   -H "Depth: 1"   -H "Content-Type: application/xml"   --data '<?xml version="1.0"?><d:propfind xmlns:d="DAV:"><d:prop><d:displayname/></d:prop></d:propfind>'   "https://storage.telinforonline.com.ar/remote.php/dav/files/Snissero/"
```

## 8) ¿Funciona en un server local?

Sí, **funciona en un servidor local** (XAMPP, WAMP, Laragon, Docker, etc.) siempre que ese servidor local tenga salida a internet y PHP con `curl` + `dom`.

Ejemplo de prueba rápida desde tu servidor local:

```bash
php ejemplo_uso.php
```

Si querés forzar credenciales por entorno:

```bash
NEXTCLOUD_URL="https://storage.telinforonline.com.ar" \
NEXTCLOUD_USER="Snissero" \
NEXTCLOUD_PASS="Magdalena12345." \
php ejemplo_uso.php
```

Si en local falla conexión, suele ser por firewall/proxy corporativo o bloqueo SSL del entorno.


## 9) Ejemplo para copiar la carpeta `/test/`

Si querés copiar la carpeta remota `/test/` completa (subcarpetas + archivos) a tu servidor local:

```php
require_once __DIR__ . '/NextcloudClient.php';

$client = new NextcloudClient(
    'https://storage.telinforonline.com.ar',
    'Snissero',
    'Magdalena12345.'
);

$client->downloadFolder('/test/', __DIR__ . '/descargas/test');
```

Eso te crea en local la carpeta `descargas/test` con todo el contenido remoto de `/test/`.
