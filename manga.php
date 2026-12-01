<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

if (empty($_GET['id'])) {
    die("Manga not found.");
}

$manga_id = (int)$_GET['id'];

$stmt = $pdo->prepare('SELECT * FROM manga WHERE id = :id');
$stmt->execute([':id' => $manga_id]);
$manga = $stmt->fetch();

if (!$manga) {
    die("Manga is not available in the database.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bookmark_action'])) {
    $stmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = :user_id AND manga_id = :manga_id');
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':manga_id' => $manga_id,
    ]);

    if ($stmt->fetch()) {
        $stmt = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = :user_id AND manga_id = :manga_id');
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':manga_id' => $manga_id,
        ]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO bookmarks (user_id, manga_id) VALUES (:user_id, :manga_id)');
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':manga_id' => $manga_id,
        ]);
    }

    header('Location: manga.php?id=' . $manga_id);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = :user_id AND manga_id = :manga_id');
$stmt->execute([
    ':user_id' => $_SESSION['user_id'],
    ':manga_id' => $manga_id,
]);
$is_bookmarked = (bool)$stmt->fetch();

$selected_lang = isset($_GET['lang']) ? $_GET['lang'] : 'all';

$limit = 500;
$offset = 0;
$total_chapters_on_server = 0;
$raw_chapters = [];

$opts = [
    'http' => ['method' => 'GET', 'header' => "User-Agent: MangaLibProject/2.0\r\n"],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false]
];
$context = stream_context_create($opts);

do {
    $api_url = 'https://api.mangadex.org/manga/' . $manga['mangadex_id'] . '/feed?limit=' . $limit . '&offset=' . $offset . '&order[chapter]=desc';

    if ($selected_lang !== 'all') {
        $api_lang = ($selected_lang === 'ua') ? 'uk' : $selected_lang;
        $api_url .= '&translatedLanguage[]=' . urlencode($api_lang);
    }

    $response = @file_get_contents($api_url, false, $context);
    if ($response === false) {
        break;
    }

    $json = json_decode($response, true);
    if (!isset($json['data']) || empty($json['data'])) {
        break;
    }

    $raw_chapters = array_merge($raw_chapters, $json['data']);
    $total_chapters_on_server = isset($json['total']) ? $json['total'] : 0;
    $offset += $limit;

    if ($offset < $total_chapters_on_server) {
        usleep(200000);
    }
} while ($offset < $total_chapters_on_server);

$unique_chapters = [];
foreach ($raw_chapters as $chapter) {
    $ch_num = isset($chapter['attributes']['chapter']) ? $chapter['attributes']['chapter'] : 'none';
    $ch_lang = isset($chapter['attributes']['translatedLanguage']) ? $chapter['attributes']['translatedLanguage'] : 'none';
    $key = $ch_num . '_' . $ch_lang;

    if (!isset($unique_chapters[$key])) {
        $unique_chapters[$key] = $chapter;
    }
}

$chapters = array_values($unique_chapters);

$playlist = [];
foreach ($chapters as $ch) {
    $playlist[] = $ch['id'];
}
$_SESSION['playlist'] = $playlist;

$raw_desc = !empty($manga['description']) ? $manga['description'] : 'No description available.';
$safe_desc = htmlspecialchars($raw_desc);
$formatted_desc = preg_replace(
    '/\[([^\]]+)\]\((https?:\/\/[^\)]+)\)/',
    '<a href="$2" target="_blank" class="text-danger text-decoration-none fw-bold">$1</a>',
    $safe_desc
);

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <a href="index.php" class="btn btn-sm btn-outline-light">← Back to catalog</a>

        <form method="post" class="m-0">
            <input type="hidden" name="bookmark_action" value="toggle">
            <button type="submit" class="btn btn-sm <?= $is_bookmarked ? 'btn-warning text-dark' : 'btn-outline-warning' ?>">
                <?= $is_bookmarked ? 'Remove from reading list' : 'Add to reading list' ?>
            </button>
        </form>
    </div>

    <div class="row mb-5">
        <div class="col-md-3 text-center mb-3 mb-md-0">
            <?php if (!empty($manga['image_url'])): ?>
                <!-- Load the cover through the local proxy to avoid direct MangaDex image blocks. -->
                <img src="cover.php?id=<?= $manga_id ?>"
                     class="img-fluid rounded shadow"
                     style="max-height: 350px;"
                     alt="Cover"
                     onerror="this.hidden = true; document.getElementById('cover-load-error').hidden = false;">
                <div id="cover-load-error" class="alert alert-secondary mt-2" hidden>
                    Cover could not be loaded through the local proxy.
                    <a href="<?= htmlspecialchars($manga['image_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Open original on MangaDex.</a>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary">No cover image is available.</div>
            <?php endif; ?>
        </div>
        <div class="col-md-9 text-light">
            <h2><?= htmlspecialchars($manga['title']) ?></h2>
            <hr style="background-color: #0f3460;">
            <h5>Description</h5>
            <p class="text-light" style="white-space: pre-wrap; opacity: 0.9;"><?= $formatted_desc ?></p>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="text-light m-0">Chapter list (unique: <?= count($chapters) ?>)</h4>

        <div class="btn-group" role="group">
            <a href="manga.php?id=<?= $manga_id ?>&lang=ru" class="btn btn-sm <?= $selected_lang === 'ru' ? 'btn-danger' : 'btn-outline-light' ?>">RU</a>
            <a href="manga.php?id=<?= $manga_id ?>&lang=ua" class="btn btn-sm <?= $selected_lang === 'ua' ? 'btn-danger' : 'btn-outline-light' ?>">UA</a>
            <a href="manga.php?id=<?= $manga_id ?>&lang=en" class="btn btn-sm <?= $selected_lang === 'en' ? 'btn-danger' : 'btn-outline-light' ?>">EN</a>
            <a href="manga.php?id=<?= $manga_id ?>&lang=all" class="btn btn-sm <?= $selected_lang === 'all' ? 'btn-danger' : 'btn-outline-light' ?>">All</a>
        </div>
    </div>

    <?php if (empty($chapters)): ?>
        <div class="alert alert-warning">No chapters were found for the selected language.</div>
    <?php else: ?>
        <div class="list-group shadow" style="max-height: 500px; overflow-y: auto;">
            <?php foreach ($chapters as $chapter):
                $ch_num = isset($chapter['attributes']['chapter']) ? $chapter['attributes']['chapter'] : '?';
                $ch_title = !empty($chapter['attributes']['title']) ? $chapter['attributes']['title'] : '';
                $ch_lang = isset($chapter['attributes']['translatedLanguage']) ? strtoupper($chapter['attributes']['translatedLanguage']) : '??';
                if ($ch_lang === 'UK') {
                    $ch_lang = 'UA';
                }
            ?>
                <a href="reader.php?id=<?= htmlspecialchars($chapter['id']) ?>" class="list-group-item list-group-item-action list-group-item-dark d-flex justify-content-between align-items-center" style="background: #16213e; border-color: #0f3460; color: #eee;">
                    <div>
                        <span class="badge bg-secondary me-2" style="font-size: 0.7rem; vertical-align: middle;"><?= htmlspecialchars($ch_lang) ?></span>
                        <strong>Chapter <?= htmlspecialchars($ch_num) ?></strong>
                        <?php if ($ch_title): ?>
                            <span class="text-muted ms-2">— <?= htmlspecialchars($ch_title) ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="badge bg-danger rounded-pill">Read</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
