<?php
/**
 * Header Include
 * Provides HTML head, CSS styling links, and flash notifications
 */
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/../config/database.php';
}

$pageTitle = $pageTitle ?? 'MyNotebook - Personal Workspace';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- App Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon Emoji -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220%22%3E<text y=%2226%22 font-size=%2224%22>📓</text></svg>">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar Navigation -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>

        <!-- Main Content Area -->
        <main class="main-wrapper">
            <!-- Topbar Header -->
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="btn-icon mobile-menu-toggle" id="sidebarToggle" title="Toggle Sidebar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <nav class="breadcrumb">
                        <a href="index.php" class="breadcrumb-item"> MyNotebook</a>
                        <?php if (isset($breadcrumbSub)): ?>
                            <span class="breadcrumb-separator">/</span>
                            <span class="breadcrumb-item current"><?= e($breadcrumbSub) ?></span>
                        <?php endif; ?>
                    </nav>
                </div>

                <div class="topbar-right">
                    <a href="note.php?action=new" class="btn btn-primary btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Catatan Baru</span>
                    </a>
                </div>
            </header>

            <!-- Flash Notification Banner -->
            <?php if ($flash): ?>
                <div class="flash-alert flash-<?= e($flash['type']) ?>" id="flashToast">
                    <div class="flash-content">
                        <?php if ($flash['type'] === 'success'): ?>
                            <span class="flash-icon">✓</span>
                        <?php elseif ($flash['type'] === 'error'): ?>
                            <span class="flash-icon">✕</span>
                        <?php else: ?>
                            <span class="flash-icon">ℹ</span>
                        <?php endif; ?>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                    <button type="button" class="flash-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>

            <div class="content-container">
