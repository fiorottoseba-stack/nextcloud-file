<?php

declare(strict_types=1);

/**
 * Cliente simple para Nextcloud vía WebDAV.
 *
 * Funcionalidades:
 * - Listar carpetas.
 * - Listar archivos.
 * - Descargar archivos localmente.
 */
class NextcloudClient
{
    private string $baseUrl;
    private string $user;
    private string $password;
    private string $davBase;

    public function __construct(string $baseUrl, string $user, string $password)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->user = $user;
        $this->password = $password;

        $encodedUser = rawurlencode($this->user);
        $this->davBase = $this->baseUrl . "/remote.php/dav/files/{$encodedUser}";
    }

    /**
     * Lista carpetas en una ruta remota (ej: '/' o '/Documentos').
     *
     * @return array<int, array{name:string,path:string,lastModified:?string}>
     */
    public function listFolders(string $remotePath = '/'): array
    {
        return $this->listByType($remotePath, 'folder');
    }

    /**
     * Lista archivos en una ruta remota.
     *
     * @return array<int, array{name:string,path:string,size:?int,lastModified:?string,mimeType:?string}>
     */
    public function listFiles(string $remotePath = '/'): array
    {
        return $this->listByType($remotePath, 'file');
    }

    /**
     * Descarga un archivo de Nextcloud al disco local.
     */
    public function downloadFile(string $remoteFilePath, string $localDestination): void
    {
        $url = $this->buildRemoteUrl($remoteFilePath);

        $dir = dirname($localDestination);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear directorio destino: {$dir}");
        }

        $fileHandle = fopen($localDestination, 'wb');
        if ($fileHandle === false) {
            throw new RuntimeException("No se pudo abrir archivo destino: {$localDestination}");
        }

        $ch = curl_init($url);
        if ($ch === false) {
            fclose($fileHandle);
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_USERPWD => "{$this->user}:{$this->password}",
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_FILE => $fileHandle,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $ok = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);
        fclose($fileHandle);

        if ($ok === false || $httpCode >= 400) {
            @unlink($localDestination);
            $msg = $error !== '' ? $error : "HTTP {$httpCode}";
            throw new RuntimeException("Error al descargar archivo: {$msg}");
        }
    }



    /**
     * Descarga una carpeta completa de Nextcloud al disco local (recursivo).
     */
    public function downloadFolder(string $remoteFolderPath, string $localDestinationDir): void
    {
        $remoteFolderPath = $this->normalizeFolderPath($remoteFolderPath);
        $localDestinationDir = rtrim($localDestinationDir, DIRECTORY_SEPARATOR);

        if (!is_dir($localDestinationDir) && !mkdir($localDestinationDir, 0777, true) && !is_dir($localDestinationDir)) {
            throw new RuntimeException("No se pudo crear directorio local: {$localDestinationDir}");
        }

        $foldersToVisit = [$remoteFolderPath];

        while ($foldersToVisit !== []) {
            $currentRemoteFolder = array_pop($foldersToVisit);
            if (!is_string($currentRemoteFolder)) {
                continue;
            }

            foreach ($this->listFolders($currentRemoteFolder) as $folder) {
                $childRemotePath = $this->normalizeFolderPath((string) $folder['path']);
                $relativeFolderPath = ltrim(substr($childRemotePath, strlen($remoteFolderPath)), '/');
                $childLocalPath = $localDestinationDir
                    . ($relativeFolderPath === '' ? '' : DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFolderPath));

                if (!is_dir($childLocalPath) && !mkdir($childLocalPath, 0777, true) && !is_dir($childLocalPath)) {
                    throw new RuntimeException("No se pudo crear carpeta local: {$childLocalPath}");
                }

                $foldersToVisit[] = $childRemotePath;
            }

            foreach ($this->listFiles($currentRemoteFolder) as $file) {
                $remoteFilePath = (string) $file['path'];
                $relativeFilePath = ltrim(substr($remoteFilePath, strlen($remoteFolderPath)), '/');
                $localFilePath = $localDestinationDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFilePath);

                $this->downloadFile($remoteFilePath, $localFilePath);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listByType(string $remotePath, string $type): array
    {
        $url = $this->buildRemoteUrl($remotePath);
        $xml = $this->propfind($url, 1);

        $doc = new DOMDocument();
        $loaded = @$doc->loadXML($xml);
        if (!$loaded) {
            throw new RuntimeException('Respuesta XML inválida desde Nextcloud.');
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('d', 'DAV:');

        $responses = $xpath->query('//d:response');
        if ($responses === false) {
            throw new RuntimeException('No se pudo procesar la respuesta WebDAV.');
        }

        $items = [];
        foreach ($responses as $i => $response) {
            if ($i === 0) {
                // El primer elemento es la carpeta consultada.
                continue;
            }

            $hrefNode = $xpath->query('./d:href', $response)?->item(0);
            $displayNameNode = $xpath->query('.//d:displayname', $response)?->item(0);
            $resourceTypeNode = $xpath->query('.//d:resourcetype', $response)?->item(0);
            $lastModNode = $xpath->query('.//d:getlastmodified', $response)?->item(0);
            $sizeNode = $xpath->query('.//d:getcontentlength', $response)?->item(0);
            $mimeNode = $xpath->query('.//d:getcontenttype', $response)?->item(0);

            if ($hrefNode === null || $displayNameNode === null || $resourceTypeNode === null) {
                continue;
            }

            $href = urldecode($hrefNode->textContent);
            $isFolder = $xpath->query('./d:collection', $resourceTypeNode)?->length > 0;

            if ($type === 'folder' && !$isFolder) {
                continue;
            }
            if ($type === 'file' && $isFolder) {
                continue;
            }

            $relativePath = $this->toRelativePath($href);

            if ($type === 'folder') {
                $items[] = [
                    'name' => $displayNameNode->textContent,
                    'path' => $relativePath,
                    'lastModified' => $lastModNode?->textContent,
                ];
            } else {
                $size = null;
                if ($sizeNode !== null && is_numeric(trim($sizeNode->textContent))) {
                    $size = (int) trim($sizeNode->textContent);
                }

                $items[] = [
                    'name' => $displayNameNode->textContent,
                    'path' => $relativePath,
                    'size' => $size,
                    'lastModified' => $lastModNode?->textContent,
                    'mimeType' => $mimeNode?->textContent,
                ];
            }
        }

        return $items;
    }

    private function propfind(string $url, int $depth = 1): string
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        $body = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<d:propfind xmlns:d="DAV:">
  <d:prop>
    <d:displayname/>
    <d:resourcetype/>
    <d:getlastmodified/>
    <d:getcontentlength/>
    <d:getcontenttype/>
  </d:prop>
</d:propfind>
XML;

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PROPFIND',
            CURLOPT_USERPWD => "{$this->user}:{$this->password}",
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_HTTPHEADER => [
                'Depth: ' . $depth,
                'Content-Type: application/xml; charset=utf-8',
            ],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            $msg = $error !== '' ? $error : "HTTP {$httpCode}";
            throw new RuntimeException("Error en PROPFIND: {$msg}");
        }

        return $response;
    }



    private function normalizeFolderPath(string $remoteFolderPath): string
    {
        $normalized = '/' . trim($remoteFolderPath, '/');
        if ($normalized === '/') {
            return '/';
        }

        return $normalized . '/';
    }

    private function buildRemoteUrl(string $remotePath): string
    {
        $parts = array_filter(explode('/', trim($remotePath, '/')), static fn(string $p): bool => $p !== '');
        $encodedPath = implode('/', array_map('rawurlencode', $parts));

        return $encodedPath === '' ? $this->davBase . '/' : $this->davBase . '/' . $encodedPath;
    }

    private function toRelativePath(string $href): string
    {
        $prefix = parse_url($this->davBase, PHP_URL_PATH);
        if (!is_string($prefix)) {
            return '/';
        }

        if (str_starts_with($href, $prefix)) {
            $relative = substr($href, strlen($prefix));
            return '/' . ltrim($relative, '/');
        }

        return $href;
    }
}
