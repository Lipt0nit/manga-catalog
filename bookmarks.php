<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_bookmark'])) {
    $manga_id = isset($_POST['manga_id']) ? (int)$_POST['manga_id'] : 0;

    if ($manga_id > 0) {
        $stmt = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = :user_id AND manga_id = :manga_id');
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':manga_id' => $manga_id,
        ]);
    }

    header('Location: bookmarks.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT m.id, m.title, m.description, m.image_url, b.created_at
    FROM bookmarks b
    INNER JOIN manga m ON m.id = b.manga_id
    WHERE b.user_id = :user_id
    ORDER BY b.created_at DESC, m.id DESC
');
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$bookmarks = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <h2 class="mb-0">Reading List</h2>
    <a href="index.php" class="btn btn-outline-light">Back to catalog</a>
</div>

<?php if (empty($bookmarks)): ?>
    <div class="alert alert-info">Your reading list is empty.</div>
<?php else: ?>
    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
        <?php foreach ($bookmarks as $item): ?>
            <div class="col">
                <div class="manga-card shadow">
                    <a href="manga.php?id=<?= (int)$item['id'] ?>" class="text-decoration-none text-reset">
                        <!-- Use the local cover proxy instead of loading directly from MangaDex. -->
                        <img src="cover.php?id=<?= (int)$item['id'] ?>" alt="cover" onerror="this.src='https://via.placeholder.com/200x300?text=No+Image'">
                        <div class="p-2">
                            <div class="card-title"><?= htmlspecialchars($item['title']) ?></div>
                        </div>
                    </a>
                    <div class="px-2 pb-2">
                        <form method="post">
                            <input type="hidden" name="manga_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" name="remove_bookmark" value="1" class="btn btn-sm btn-outline-warning w-100">Remove</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
