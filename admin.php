<?php
session_start();

if (!isset($_SESSION['user_id']) || (int)$_SESSION['is_admin'] !== 1) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $selected_ids = isset($_POST['selected_ids']) && is_array($_POST['selected_ids']) ? array_map('intval', $_POST['selected_ids']) : [];
    $selected_ids = array_values(array_filter($selected_ids, function ($value) {
        return $value > 0;
    }));

    if (!empty($selected_ids)) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM manga WHERE id IN ($placeholders)");
        $stmt->execute($selected_ids);
        $message = count($selected_ids) . ' manga item(s) deleted from the catalog.';
    } else {
        $message = 'No manga selected for deletion.';
    }

    header('Location: admin.php?msg=' . urlencode($message));
    exit;
}

if (isset($_GET['delete_all']) && $_GET['delete_all'] === '1') {
    $pdo->exec('DELETE FROM manga');
    $pdo->exec('ALTER TABLE manga AUTO_INCREMENT = 1');
    header('Location: admin.php?msg=' . urlencode('The entire catalog has been cleared.'));
    exit;
}

$stmt = $pdo->query('SELECT id, title, description, image_url FROM manga ORDER BY id DESC');
$manga_list = $stmt->fetchAll();

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Panel — MangaLib</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: #1a1a2e; color: #eee; }
        .navbar { background: #0f3460 !important; }
        .card { background: #16213e; border-color: #0f3460; }
        table { color: #eee; }
        .table-dark td, .table-dark th { border-color: #0f3460; }
        img.thumb { width: 60px; height: 80px; object-fit: cover; border-radius: 4px; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <span class="navbar-brand">🔧 Admin Panel</span>
        <div>
            <span class="text-light me-3">Hello, <?= htmlspecialchars($_SESSION['login']) ?>!</span>
            <a href="index.php" class="btn btn-sm btn-outline-light me-2">Go to site</a>
            <a href="logout.php" class="btn btn-sm btn-danger">Log out</a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <?php if ($msg): ?>
        <div class="alert alert-info"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card text-light border-secondary mb-4 shadow">
        <div class="card-body">
            <form action="parser.php" method="post" class="d-flex align-items-center gap-3 flex-wrap">
                <input type="hidden" name="action" value="search">

                <input type="text" name="search_query" class="form-control bg-dark text-light border-secondary" style="max-width: 340px;" placeholder="Search manga by title">
                <button type="submit" class="btn btn-success px-4 fw-bold">Search and review results</button>

                <a href="admin.php?delete_all=1"
                   class="btn btn-danger px-4 fw-bold ms-auto"
                   onclick="return confirm('This will remove the entire catalog. Continue?');">
                    Clear catalog
                </a>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Delete selected catalog items</div>
        <div class="card-body">
            <form method="post" action="admin.php">
                <input type="hidden" name="bulk_delete" value="1">

                <?php if (empty($manga_list)): ?>
                    <p class="text-muted mb-0">The catalog is empty.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" id="select-all">
                                    </th>
                                    <th>ID</th>
                                    <th>Cover</th>
                                    <th>Title</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($manga_list as $manga): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="row-select" name="selected_ids[]" value="<?= (int)$manga['id'] ?>">
                                    </td>
                                    <td><?= (int)$manga['id'] ?></td>
                                    <td>
                                        <?php if (!empty($manga['image_url'])): ?>
                                            <!-- Use the local cover proxy instead of loading directly from MangaDex. -->
                                            <img src="cover.php?id=<?= (int)$manga['id'] ?>"
                                                 class="thumb"
                                                 alt="cover"
                                                 onerror="this.src='https://via.placeholder.com/60x80?text=N/A'">
                                        <?php else: ?>
                                            <span class="text-muted">none</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($manga['title']) ?></td>
                                    <td>
                                        <?php
                                        $description = isset($manga['description']) ? $manga['description'] : '';
                                        echo htmlspecialchars(mb_substr($description, 0, 100, 'UTF-8'));
                                        echo mb_strlen($description, 'UTF-8') > 100 ? '...' : '';
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-danger fw-bold" onclick="return confirm('Delete the selected manga items?');">
                            Delete selected
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.row-select').forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        });
    }
});
</script>

</body>
</html>
