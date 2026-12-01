<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_GET['id'])) {
    die("Chapter not selected.");
}

$chapter_id = $_GET['id'];

$next_id = '';
$prev_id = '';

if (isset($_SESSION['playlist']) && is_array($_SESSION['playlist'])) {
    $playlist = $_SESSION['playlist'];
    $current_index = array_search($chapter_id, $playlist, true);

    if ($current_index !== false) {
        if (isset($playlist[$current_index - 1])) {
            $next_id = $playlist[$current_index - 1];
        }
        if (isset($playlist[$current_index + 1])) {
            $prev_id = $playlist[$current_index + 1];
        }
    }
}

$url = 'https://api.mangadex.org/at-home/server/' . $chapter_id;
$opts = [
    'http' => ['method' => 'GET', 'header' => "User-Agent: MangaLibProject/2.0\r\n"],
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
];
$context = stream_context_create($opts);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    die("<div style='color: white; background: #1a1a2e; text-align: center; padding: 50px; font-family: sans-serif;'>"
      . "<h3>Failed to load chapter pages</h3>"
      . "<p>The MangaDex server did not respond. Please try again later.</p>"
      . "<br><a href='javascript:history.back()' style='color: #e94560;'>Go back</a></div>");
}

$json = json_decode($response, true);
$base_url = $json['baseUrl'];
$hash = $json['chapter']['hash'];
$pages = $json['chapter']['data'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Read chapter — MangaLib</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #121212; color: #eee; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .reader-container { max-width: 800px; margin: 0 auto; padding-bottom: 30px; }
        .manga-page { display: block; width: 100%; max-width: 100%; height: auto; margin: 15px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.5); }
        .reader-nav { background: #16213e; border-bottom: 1px solid #0f3460; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 10px rgba(0,0,0,0.4); }
        .bottom-nav { background: #16213e; border-top: 1px solid #0f3460; padding: 20px 0; margin-top: 30px; }
    </style>
</head>
<body>

<div class="reader-nav py-2 mb-3">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="javascript:history.back()" class="btn btn-sm btn-outline-light">← Back</a>

        <div class="d-flex gap-2">
            <?php if ($prev_id): ?>
                <a href="reader.php?id=<?= htmlspecialchars($prev_id) ?>" class="btn btn-sm btn-secondary">Previous chapter</a>
            <?php endif; ?>

            <?php if ($next_id): ?>
                <a href="reader.php?id=<?= htmlspecialchars($next_id) ?>" class="btn btn-sm btn-danger">Next chapter →</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="reader-container">
    <div class="text-center">
        <?php
        foreach ($pages as $index => $page) {
            $final_page_url = $base_url . '/data/' . $hash . '/' . $page;
            echo "<img src='" . htmlspecialchars($final_page_url) . "' class='manga-page' alt='Page " . ($index + 1) . "' onerror='this.style.display=\"none\";'>";
        }
        ?>
    </div>
</div>

<div class="bottom-nav text-center">
    <div class="container">
        <h5 class="mb-3 text-light">End of chapter</h5>
        <div class="d-flex justify-content-center gap-3">
            <?php if ($prev_id): ?>
                <a href="reader.php?id=<?= htmlspecialchars($prev_id) ?>" class="btn btn-outline-light px-4">← Previous</a>
            <?php endif; ?>

            <?php if ($next_id): ?>
                <a href="reader.php?id=<?= htmlspecialchars($next_id) ?>" class="btn btn-danger px-4 fw-bold">Next chapter →</a>
            <?php else: ?>
                <button class="btn btn-secondary px-4 fw-bold" disabled>This is the last chapter</button>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
