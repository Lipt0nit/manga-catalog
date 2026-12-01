<?php
// Proxy MangaDex covers through the server to avoid browser-side verification blocks.
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit;
}

if (isset($_GET['url'])) {
    $image_url = (string)$_GET['url'];
    $manga_id = 0;
} else {
    if (!isset($_GET['id']) || filter_var($_GET['id'], FILTER_VALIDATE_INT) === false) {
        http_response_code(400);
        exit;
    }

    $manga_id = (int)$_GET['id'];
    require_once 'db.php';

    $stmt = $pdo->prepare('SELECT image_url FROM manga WHERE id = :id');
    $stmt->execute([':id' => $manga_id]);
    $image_url = $stmt->fetchColumn();

    if (!$image_url) {
        http_response_code(404);
        exit;
    }
}

$image = parse_url($image_url);
if (
    !is_array($image)
    || !isset($image['scheme'], $image['host'], $image['path'])
    || isset($image['query'])
    || isset($image['fragment'])
    || $image['scheme'] !== 'https'
    || $image['host'] !== 'uploads.mangadex.org'
    || (isset($image['port']) && $image['port'] !== 443)
    || isset($image['user'])
    || isset($image['pass'])
    || !preg_match('~^/covers/[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}/[a-z0-9._-]+$~iD', $image['path'])
) {
    error_log('Rejected invalid MangaDex cover URL for manga ID ' . $manga_id);
    http_response_code(502);
    exit;
}

$body = '';
$max_bytes = 10 * 1024 * 1024;
$curl = curl_init($image_url);
curl_setopt_array($curl, [
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_USERAGENT => 'MangaLibProject/2.0',
    CURLOPT_HTTPHEADER => ['Accept: image/*'],
    CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use (&$body, $max_bytes) {
        if (strlen($body) + strlen($chunk) > $max_bytes) {
            return 0;
        }
        $body .= $chunk;
        return strlen($chunk);
    },
]);

$success = curl_exec($curl);
$status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$curl_error = curl_error($curl);
curl_close($curl);

if ($success === false || $status !== 200) {
    error_log('MangaDex cover request failed for manga ID ' . $manga_id . ': ' . $curl_error . ' (HTTP ' . $status . ')');
    http_response_code(502);
    exit;
}

$image_info = getimagesizefromstring($body);
$allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
if ($image_info === false || !in_array($image_info[2], $allowed_types, true)) {
    error_log('MangaDex returned an invalid cover image for manga ID ' . $manga_id);
    http_response_code(502);
    exit;
}

header('Content-Type: ' . $image_info['mime']);
header('Cache-Control: private, max-age=3600');
header('Content-Length: ' . strlen($body));
echo $body;
