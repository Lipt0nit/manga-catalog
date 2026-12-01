<?php
session_start();

if (!isset($_SESSION['user_id']) || (int)$_SESSION['is_admin'] !== 1) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

function fetchApiJson($url) {
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => "Accept: application/json\r\nUser-Agent: MangaLibProject/2.0\r\n"
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ];

    $response = @file_get_contents($url, false, stream_context_create($options));
    if ($response === false) {
        return false;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : false;
}

function chooseBestTitle(array $attributes) {
    if (!empty($attributes['title']['en'])) {
        return $attributes['title']['en'];
    }
    if (!empty($attributes['title']['ru'])) {
        return $attributes['title']['ru'];
    }
    if (!empty($attributes['altTitles']) && is_array($attributes['altTitles'])) {
        foreach ($attributes['altTitles'] as $altTitle) {
            if (!empty($altTitle['en'])) {
                return $altTitle['en'];
            }
            if (!empty($altTitle['ru'])) {
                return $altTitle['ru'];
            }
        }
    }
    if (!empty($attributes['title']) && is_array($attributes['title'])) {
        $first = reset($attributes['title']);
        if (!empty($first)) {
            return $first;
        }
    }
    return 'Untitled';
}

function chooseDescription(array $attributes) {
    if (!empty($attributes['description']['en'])) {
        return $attributes['description']['en'];
    }
    if (!empty($attributes['description']['ru'])) {
        return $attributes['description']['ru'];
    }
    return '';
}

function chooseCoverUrl(array $manga) {
    if (empty($manga['id']) || empty($manga['relationships']) || !is_array($manga['relationships'])) {
        return '';
    }

    foreach ($manga['relationships'] as $relationship) {
        if (!empty($relationship['type']) && $relationship['type'] === 'cover_art' && !empty($relationship['attributes']['fileName'])) {
            return 'https://uploads.mangadex.org/covers/' . $manga['id'] . '/' . $relationship['attributes']['fileName'] . '.256.jpg';
        }
    }

    return '';
}

function normalizeIdList($input) {
    if (!is_array($input)) {
        return [];
    }

    $ids = [];
    foreach ($input as $id) {
        $id = trim((string)$id);
        if ($id !== '') {
            $ids[] = $id;
        }
    }
    return array_values(array_unique($ids));
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'search') {
    $search_query = isset($_POST['search_query']) ? trim($_POST['search_query']) : '';

    $url = 'https://api.mangadex.org/manga?limit=20&includes[]=cover_art';
    if ($search_query !== '') {
        $url .= '&title=' . urlencode($search_query) . '&order[relevance]=desc';
    } else {
        $url .= '&order[followedCount]=desc';
    }

    $json = fetchApiJson($url);
    if ($json === false) {
        header('Location: admin.php?msg=' . urlencode('Failed to contact MangaDex.'));
        exit;
    }

    $candidates = !empty($json['data']) && is_array($json['data']) ? $json['data'] : [];
    $_SESSION['parser_candidates'] = $candidates;
    $message = $search_query !== ''
        ? 'Search results for: ' . $search_query
        : 'Top popular manga results';

    $stored_count = count($candidates);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Select manga to import — MangaLib</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
        <style>
            body { background: #1a1a2e; color: #eee; }
            .card { background: #16213e; border: 1px solid #0f3460; }
            .candidate-card {
                height: 100%;
                overflow: hidden;
            }
            .candidate-cover-wrap {
                background: #0c1120;
                border-bottom: 1px solid #0f3460;
                width: 100%;
                overflow: hidden;
            }
            .candidate-cover {
                width: 100%;
                height: auto;
                display: block;
            }
            .candidate-cover.placeholder {
                min-height: 320px;
                color: #8d99ae;
                font-size: 0.95rem;
                font-weight: 600;
                letter-spacing: 0.02em;
                text-transform: uppercase;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .candidate-card .card-body {
                color: #eee;
            }
            .candidate-title {
                display: block;
                font-size: 1rem;
                font-weight: 700;
                line-height: 1.35;
                white-space: normal;
                word-break: break-word;
                margin-bottom: .5rem;
                color: #ffffff !important;
            }
            .candidate-text { font-size: 0.9rem; color: #d7d7d7; }
            .candidate-meta { font-size: 0.78rem; color: #aab2c0; }
        </style>
    </head>
    <body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h1 class="h3 mb-1">Select manga to import</h1>
                <div class="text-muted"><?= htmlspecialchars($message) ?> · <?= (int)$stored_count ?> result(s)</div>
            </div>
            <div class="d-flex gap-2">
                <a href="admin.php" class="btn btn-outline-light">Back to admin</a>
            </div>
        </div>

        <?php if (empty($candidates)): ?>
            <div class="alert alert-warning">No manga matched that query.</div>
        <?php else: ?>
            <form action="parser.php" method="post">
                <input type="hidden" name="action" value="import_selected">

                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                    <?php foreach ($candidates as $candidate):
                        $candidate_id = isset($candidate['id']) ? $candidate['id'] : '';
                        $attributes = isset($candidate['attributes']) && is_array($candidate['attributes']) ? $candidate['attributes'] : [];
                        $title = chooseBestTitle($attributes);
                        $description = chooseDescription($attributes);
                        $cover = chooseCoverUrl($candidate);
                    ?>
                    <div class="col">
                        <div class="card candidate-card h-100 shadow">
                            <div class="candidate-cover-wrap">
                                <?php if ($cover): ?>
                                    <!-- Proxy import-preview covers through the local server. -->
                                    <img src="<?= htmlspecialchars('cover.php?url=' . rawurlencode($cover), ENT_QUOTES, 'UTF-8') ?>" class="candidate-cover" alt="<?= htmlspecialchars($title) ?>" onerror="this.replaceWith(Object.assign(document.createElement('div'), { className: 'candidate-cover placeholder d-flex align-items-center justify-content-center w-100 h-100', textContent: 'No image' }));">
                                <?php else: ?>
                                    <div class="candidate-cover placeholder d-flex align-items-center justify-content-center w-100 h-100">No image</div>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="selected_ids[]" value="<?= htmlspecialchars($candidate_id) ?>" id="manga-<?= htmlspecialchars($candidate_id) ?>">
                                    <label class="form-check-label candidate-title" for="manga-<?= htmlspecialchars($candidate_id) ?>">
                                        <?= htmlspecialchars($title) ?>
                                    </label>
                                </div>
                                <p class="candidate-text flex-grow-1 mb-3">
                                    <?= htmlspecialchars(mb_substr($description !== '' ? $description : 'No description available.', 0, 240, 'UTF-8')) ?>
                                    <?= mb_strlen($description, 'UTF-8') > 240 ? '...' : '' ?>
                                </p>
                                <small class="candidate-meta">MangaDex ID: <?= htmlspecialchars($candidate_id) ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="select-all">
                        <label class="form-check-label" for="select-all">Select all</label>
                    </div>
                    <button type="submit" class="btn btn-success fw-bold px-4">Import selected</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('select-all');
            if (!selectAll) return;
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('input[name="selected_ids[]"]').forEach(cb => {
                    cb.checked = selectAll.checked;
                });
            });
        });
    </script>
    </body>
    </html>
    <?php
    exit;
}

if ($action === 'import_selected') {
    $selected_ids = normalizeIdList(isset($_POST['selected_ids']) ? $_POST['selected_ids'] : []);
    $candidates = isset($_SESSION['parser_candidates']) && is_array($_SESSION['parser_candidates']) ? $_SESSION['parser_candidates'] : [];

    $candidateMap = [];
    foreach ($candidates as $candidate) {
        if (!empty($candidate['id'])) {
            $candidateMap[$candidate['id']] = $candidate;
        }
    }

    $added = 0;
    $skipped = 0;

    foreach ($selected_ids as $candidate_id) {
        if (!isset($candidateMap[$candidate_id])) {
            $skipped++;
            continue;
        }

        $candidate = $candidateMap[$candidate_id];
        $attributes = isset($candidate['attributes']) && is_array($candidate['attributes']) ? $candidate['attributes'] : [];
        $title = chooseBestTitle($attributes);
        $description = chooseDescription($attributes);
        $cover = chooseCoverUrl($candidate);

        $stmt = $pdo->prepare('INSERT IGNORE INTO manga (mangadex_id, title, description, image_url) VALUES (:mangadex_id, :title, :description, :image_url)');
        $stmt->execute([
            ':mangadex_id' => $candidate_id,
            ':title' => $title,
            ':description' => $description,
            ':image_url' => $cover,
        ]);

        if ($stmt->rowCount() > 0) {
            $added++;
        } else {
            $skipped++;
        }
    }

    unset($_SESSION['parser_candidates']);

    $message = 'Import completed. Added: ' . $added . '. Skipped: ' . $skipped . '.';
    header('Location: admin.php?msg=' . urlencode($message));
    exit;
}

header('Location: admin.php');
exit;
