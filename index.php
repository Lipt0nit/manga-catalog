<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'new';
$genre = isset($_GET['genre']) ? $_GET['genre'] : 'all';

$sql = "SELECT id, title, description, image_url FROM manga WHERE 1=1";
$params = [];

if ($genre !== 'all') {
    $sql .= " AND description LIKE :genre";
    $params[':genre'] = "%$genre%";
}

if ($sort === 'popularity') {
    $sql .= " ORDER BY id ASC";
} else {
    $sql .= " ORDER BY id DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$manga_list = $stmt->fetchAll();

$bookmarked_ids = [];
$stmt = $pdo->prepare('SELECT manga_id FROM bookmarks WHERE user_id = :user_id');
$stmt->execute([':user_id' => $_SESSION['user_id']]);
foreach ($stmt->fetchAll() as $row) {
    $bookmarked_ids[] = (int)$row['manga_id'];
}

require_once 'includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h2 class="mb-0">Manga catalog</h2>
        <a href="bookmarks.php" class="btn btn-outline-light">Open reading list</a>
    </div>

    <div class="d-flex gap-3 mb-4 flex-wrap bg-dark p-3 rounded border border-secondary">
        <div class="btn-group">
            <a href="?sort=new&genre=<?= htmlspecialchars($genre) ?>" class="btn btn-sm btn-outline-light">Newest</a>
            <a href="?sort=popularity&genre=<?= htmlspecialchars($genre) ?>" class="btn btn-sm btn-outline-light">Popular</a>
        </div>
    </div>

    <?php if (empty($manga_list)): ?>
        <div class="alert alert-info">Nothing found.</div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
            <?php foreach ($manga_list as $manga): ?>
            <div class="col">
                <a href="manga.php?id=<?= (int)$manga['id'] ?>" class="text-decoration-none text-reset">
                    <div class="manga-card shadow">
                        <!-- Use the local cover proxy instead of loading directly from MangaDex. -->
                        <img src="cover.php?id=<?= (int)$manga['id'] ?>" alt="cover" onerror="this.src='https://via.placeholder.com/200x300?text=No+Image'">
                        <div class="p-2">
                            <div class="card-title d-flex align-items-center justify-content-between gap-2">
                                <span class="manga-title"><?= htmlspecialchars($manga['title']) ?></span>
                                <?php if (in_array((int)$manga['id'], $bookmarked_ids, true)): ?>
                                    <span class="badge bg-warning text-dark">Reading</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
