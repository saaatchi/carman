<?php
if (!defined('DATABASE_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../config/functions.php';
requireLogin();

$tenant = getCurrentTenant();
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= $tenant['primary_color'] ?>">
    <title><?= $tenant['name'] ?> - همراه هوشمند خودروی شما</title>
    <link rel="icon" type="image/svg+xml" href="assets/icons/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary-color: <?= $tenant['primary_color'] ?>;
            --secondary-color: <?= $tenant['secondary_color'] ?>;
        }
    </style>
</head>
<body>
    <!-- پس‌زمینه انیمیشنی سراسری -->
    <canvas id="global-particles-canvas"></canvas>
    
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">
                <img src="assets/icons/logo.svg" alt="<?= $tenant['name'] ?>">
            </a>
            <button class="nav-toggle" id="nav-toggle">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="nav-menu" id="nav-menu">
                <a href="index.php">داشبورد</a>
                <a href="vehicle-add.php">افزودن خودرو</a>
                <a href="reports.php">گزارشات</a>
                <a href="about.php">درباره کارمن</a>
                <a href="settings.php">تنظیمات</a>
                <a href="api/logout.php" class="btn-logout">خروج</a>
            </div>
        </div>
    </nav>

    <main class="main-content">