<?php

/**
 * Gate deployment helpers behind a server-only secret, POST, and a small
 * per-IP rate limit. This file belongs outside the web document root.
 */
function muy_authorize_deployment(string $projectPath): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed');
    }

    $autoload = $projectPath.'/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }
    if (class_exists(\Dotenv\Dotenv::class)) {
        \Dotenv\Dotenv::createImmutable($projectPath)->safeLoad();
    }

    $secretValue = $_ENV['MUY_DEPLOY_SECRET'] ?? $_SERVER['MUY_DEPLOY_SECRET'] ?? getenv('MUY_DEPLOY_SECRET');
    $secret = is_string($secretValue) ? $secretValue : '';
    if (strlen($secret) < 32) {
        http_response_code(503);
        exit('Deployment is disabled: configure a unique MUY_DEPLOY_SECRET (32+ characters) on the server.');
    }

    $clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $rateFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'muy-deploy-'.hash('sha256', $clientIp).'.lock';
    $handle = @fopen($rateFile, 'c+');
    if ($handle === false || ! flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        http_response_code(503);
        exit('Deployment temporarily unavailable');
    }

    $lastRequest = (int) trim((string) stream_get_contents($handle));
    if ($lastRequest > 0 && time() - $lastRequest < 60) {
        flock($handle, LOCK_UN);
        fclose($handle);
        http_response_code(429);
        exit('Too many deployment attempts. Try again in one minute.');
    }

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, (string) time());
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    $authorization = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (! preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) || ! hash_equals($secret, trim($matches[1]))) {
        http_response_code(403);
        exit('Forbidden');
    }
}
