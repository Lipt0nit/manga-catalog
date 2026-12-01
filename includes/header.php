<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MangaLib</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark mb-4">
    <div class="container">
        <a href="index.php" class="navbar-brand fw-bold text-decoration-none">📚 MangaLib</a>

        <div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="bookmarks.php" class="btn btn-sm btn-outline-light me-2">Reading List</a>
                <span class="text-light me-3">👤 <?= htmlspecialchars($_SESSION['login']) ?></span>

                <?php if (!empty($_SESSION['is_admin'])): ?>
                    <a href="admin.php" class="btn btn-sm btn-warning me-2">Admin Panel</a>
                <?php endif; ?>

                <a href="logout.php" class="btn btn-sm btn-danger">Log out</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-sm btn-outline-light">Sign in</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mb-5">
