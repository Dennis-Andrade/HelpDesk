<?php
declare(strict_types=1);

namespace App\Support\Storage;

use RuntimeException;

final class S3Storage implements StorageInterface
{
    private string $bucket;
    private string $endpoint;
    private string $accessKey;
    private string $secretKey;
    private string $region;
    private bool $usePathStyle;

    public function __construct(
        string $bucket,
        string $endpoint,
        string $accessKey,
        string $secretKey,
        string $region = 'us-east-1',
        bool $usePathStyle = true
    ) {
        $this->bucket = $bucket;
        $this->endpoint = rtrim($endpoint, '/');
        $this->accessKey = $accessKey;
        $this->secretKey = $secretKey;
        $this->region = $region;
        $this->usePathStyle = $usePathStyle;
    }

    public function store(string $sourcePath, string $directory, string $filename): string
    {
        if (!file_exists($sourcePath)) {
            throw new RuntimeException('Archivo origen no existe');
        }

        $key = trim($directory, '/') . '/' . $filename;
        $content = file_get_contents($sourcePath);
        if ($content === false) {
            throw new RuntimeException('No se pudo leer el archivo origen');
        }

        $contentType = $this->detectMime($sourcePath);
        $this->putObject($key, $content, $contentType);

        return $key;
    }

    public function retrieve(string $path): ?string
    {
        try {
            return $this->getObject($path);
        } catch (RuntimeException $e) {
            return null;
        }
    }

    public function delete(string $path): bool
    {
        try {
            $this->deleteObject($path);
            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    public function exists(string $path): bool
    {
        try {
            $this->headObject($path);
            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    public function url(string $path): string
    {
        $key = ltrim($path, '/');
        if ($this->usePathStyle) {
            return $this->endpoint . '/' . $this->bucket . '/' . $key;
        }
        return str_replace($this->endpoint, $this->bucket . '.' . $this->endpoint, $this->endpoint) . '/' . $key;
    }

    public function size(string $path): int
    {
        try {
            $response = $this->headObject($path);
            if (isset($response['headers']['Content-Length'])) {
                return (int)$response['headers']['Content-Length'];
            }
            return 0;
        } catch (RuntimeException $e) {
            return 0;
        }
    }

    private function putObject(string $key, string $content, string $contentType): void
    {
        $url = $this->buildUrl($key);
        $date = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        $headers = [
            'Content-Type' => $contentType,
            'Content-Length' => (string)strlen($content),
            'x-amz-date' => $date,
            'x-amz-content-sha256' => hash('sha256', $content),
        ];

        $signature = $this->signRequest('PUT', $key, $headers, $content, $dateStamp, $date);
        $headers['Authorization'] = $signature;

        $this->sendRequest('PUT', $url, $headers, $content);
    }

    private function getObject(string $key): string
    {
        $url = $this->buildUrl($key);
        $date = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        $headers = [
            'x-amz-date' => $date,
            'x-amz-content-sha256' => hash('sha256', ''),
        ];

        $signature = $this->signRequest('GET', $key, $headers, '', $dateStamp, $date);
        $headers['Authorization'] = $signature;

        return $this->sendRequest('GET', $url, $headers, '');
    }

    private function deleteObject(string $key): void
    {
        $url = $this->buildUrl($key);
        $date = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        $headers = [
            'x-amz-date' => $date,
            'x-amz-content-sha256' => hash('sha256', ''),
        ];

        $signature = $this->signRequest('DELETE', $key, $headers, '', $dateStamp, $date);
        $headers['Authorization'] = $signature;

        $this->sendRequest('DELETE', $url, $headers, '');
    }

    private function headObject(string $key): array
    {
        $url = $this->buildUrl($key);
        $date = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        $headers = [
            'x-amz-date' => $date,
            'x-amz-content-sha256' => hash('sha256', ''),
        ];

        $signature = $this->signRequest('HEAD', $key, $headers, '', $dateStamp, $date);
        $headers['Authorization'] = $signature;

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL');
        }

        $headerLines = [];
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'HEAD');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->buildHeaderArray($headers));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($curl, $header) use (&$headerLines) {
            $headerLines[] = $header;
            return strlen($header);
        });

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new RuntimeException('Objeto no encontrado en S3');
        }

        $parsedHeaders = [];
        foreach ($headerLines as $line) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $parsedHeaders[trim($parts[0])] = trim($parts[1]);
            }
        }

        return ['headers' => $parsedHeaders];
    }

    private function buildUrl(string $key): string
    {
        $key = ltrim($key, '/');
        if ($this->usePathStyle) {
            return $this->endpoint . '/' . $this->bucket . '/' . $key;
        }
        return str_replace($this->endpoint, $this->bucket . '.' . $this->endpoint, $this->endpoint) . '/' . $key;
    }

    private function signRequest(
        string $method,
        string $key,
        array $headers,
        string $payload,
        string $dateStamp,
        string $date
    ): string {
        $canonicalUri = '/' . $this->bucket . '/' . ltrim($key, '/');
        $canonicalQuerystring = '';
        $canonicalHeaders = '';
        $signedHeaders = '';

        ksort($headers);
        $headerNames = [];
        foreach ($headers as $name => $value) {
            $lowerName = strtolower($name);
            $headerNames[] = $lowerName;
            $canonicalHeaders .= $lowerName . ':' . trim($value) . "\n";
        }
        $signedHeaders = implode(';', $headerNames);

        $payloadHash = hash('sha256', $payload);
        $canonicalRequest = $method . "\n"
            . $canonicalUri . "\n"
            . $canonicalQuerystring . "\n"
            . $canonicalHeaders . "\n"
            . $signedHeaders . "\n"
            . $payloadHash;

        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = $dateStamp . '/' . $this->region . '/s3/aws4_request';
        $stringToSign = $algorithm . "\n"
            . $date . "\n"
            . $credentialScope . "\n"
            . hash('sha256', $canonicalRequest);

        $signingKey = $this->getSignatureKey($dateStamp);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        return $algorithm . ' Credential=' . $this->accessKey . '/' . $credentialScope
            . ', SignedHeaders=' . $signedHeaders . ', Signature=' . $signature;
    }

    private function getSignatureKey(string $dateStamp): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $this->secretKey, true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    private function buildHeaderArray(array $headers): array
    {
        $result = [];
        foreach ($headers as $name => $value) {
            $result[] = $name . ': ' . $value;
        }
        return $result;
    }

    private function sendRequest(string $method, string $url, array $headers, string $body): string
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL');
        }

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->buildHeaderArray($headers));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        if ($body !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || ($httpCode < 200 || $httpCode >= 300)) {
            throw new RuntimeException('Error en solicitud S3: HTTP ' . $httpCode);
        }

        return is_string($response) ? $response : '';
    }

    private function detectMime(string $path): string
    {
        if (!function_exists('finfo_open')) {
            return 'application/octet-stream';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return 'application/octet-stream';
        }

        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        return $mime !== false ? $mime : 'application/octet-stream';
    }
}
