# Cómo usar la librería PHP de Nextcloud

Esta librería usa **WebDAV** de Nextcloud para:

- Listar carpetas.
- Listar archivos.
- Descargar un archivo a tu servidor local.
- Copiar una carpeta completa de forma recursiva.

## 1) Requisitos

- PHP 8.0+
- Extensión `curl`
- Extensión `dom`

Verificación rápida:

```bash
php -m | grep -E 'curl|dom'
```

## 2) Variables de entorno (obligatorias)

Por seguridad, **no hay credenciales hardcodeadas**.

```bash
export NEXTCLOUD_URL="https://tu-nextcloud"
export NEXTCLOUD_USER="tu_usuario"
export NEXTCLOUD_PASS="tu_password"
```

## 3) Uso básico

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/NextcloudClient.php';

$nextcloudUrl = getenv('NEXTCLOUD_URL') ?: '';
$user = getenv('NEXTCLOUD_USER') ?: '';
$pass = getenv('NEXTCLOUD_PASS') ?: '';

$client = new NextcloudClient($nextcloudUrl, $user, $pass);

$folders = $client->listFolders('/');
$files = $client->listFiles('/');

$client->downloadFile('/Documentos/mi-archivo.pdf', __DIR__ . '/descargas/mi-archivo.pdf');
$client->downloadFolder('/test/', __DIR__ . '/descargas/test');
```

## 4) Ejecutar ejemplo

```bash
NEXTCLOUD_URL="https://tu-nextcloud" \
NEXTCLOUD_USER="tu_usuario" \
NEXTCLOUD_PASS="tu_password" \
php ejemplo_uso.php
```

Windows PowerShell:

```powershell
$env:NEXTCLOUD_URL="https://tu-nextcloud"
$env:NEXTCLOUD_USER="tu_usuario"
$env:NEXTCLOUD_PASS="tu_password"
php .\ejemplo_uso.php
```

## 5) URL WebDAV en navegador

Podés probar (cambiando `tu_usuario`):

```text
https://tu-nextcloud/remote.php/dav/files/tu_usuario/
```

## 6) Ejemplo para copiar `/test/`

```php
$client->downloadFolder('/test/', __DIR__ . '/descargas/test');
```

## 7) Recomendaciones

- No subas credenciales a Git.
- Usá variables de entorno o un gestor de secretos.
- Validá conexión primero con `listFolders('/')`.
