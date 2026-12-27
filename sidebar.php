<?php
/**
 * Sidebar Navigation Include (Notion-Style)
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}

// Fetch categories with dynamic note count
try {
    $catStmt = $pdo->query("
        SELECT c.id, c.name, COUNT(n.id) as notes_count 
        FROM categories c 
        LEFT JOIN notes n ON c.id = n.category_id 
        GROUP BY c.id, c.name 
        ORDER BY c.id ASC
    ");
    $sidebarCategories = $catStmt->fetchAll();
} catch (PDOException $e) {
    $sidebarCategories = [];
}

// Fetch recent 6 notes for quick access
try {
    $recStmt = $pdo->query("
        SELECT id, title, is_favorite 
        FROM notes 
        ORDER BY updated_at DESC 
        LIMIT 6
    ");
    $sidebarRecentNotes = $recStmt->fetchAll();
} catch (PDOException $e) {
    $sidebarRecentNotes = [];
}

// Active link helper
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentCatId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$currentFilter = $_GET['filter'] ?? null;
$currentNoteId = isset($_GET['id']) ? (int)$_GET['id'] : null;
?>
<aside class="sidebar" id="sidebar">
    <!-- Workspace Brand Header -->
    <div class="sidebar-header">
        <div class="workspace-badge">
            <span class="workspace-icon"></span>
            <div class="workspace-info">
                <span class="workspace-title">MyNotebook</span>
                <span class="workspace-sub">Personal Workspace</span>
            </div>
        </div>
    </div>

    <!-- Quick Action Button -->
    <div class="sidebar-action">
        <a href="note.php?action=new" class="btn-new-note">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Catatan Baru</span>
        </a>
    </div>

    <!-- Search Box in Sidebar -->
    <div class="sidebar-search">
        <form action="index.php" method="GET" class="search-form-sidebar">
            <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" name="q" placeholder="Cari catatan..." value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" autocomplete="off">
            <?php if (!empty($_GET['q'])): ?>
                <a href="index.php" class="search-clear" title="Hapus pencarian">&times;</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Main Navigation Menu -->
    <nav class="sidebar-nav">
        <div class="nav-section-title">NAVIGASI</div>
        <ul class="nav-list">
            <li>
                <a href="index.php" class="nav-item <?= ($currentScript === 'index.php' && !$currentCatId && !$currentFilter && empty($_GET['q'])) ? 'active' : '' ?>">
                    <span class="nav-icon"></span>
                    <span class="nav-label">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="index.php?filter=favorites" class="nav-item <?= ($currentFilter === 'favorites') ? 'active' : '' ?>">
                    <span class="nav-icon"></span>
                    <span class="nav-label">Favorit</span>
                </a>
            </li>
            <li>
                <a href="index.php?view=all" class="nav-item <?= ($currentScript === 'index.php' && isset($_GET['view']) && $_GET['view'] === 'all') ? 'active' : '' ?>">
                    <span class="nav-icon"></span>
                    <span class="nav-label">Semua Catatan</span>
                </a>
            </li>
        </ul>

        <!-- Categories Section -->
        <div class="nav-section-title">KATEGORI</div>
        <ul class="nav-list categories-list">
            <?php foreach ($sidebarCategories as $cat): 
                $isActive = ($currentCatId === (int)$cat['id']);
                $badgeStyle = get_category_badge_style($cat['name']);
            ?>
                <li>
                    <a href="index.php?category_id=<?= (int)$cat['id'] ?>" class="nav-item <?= $isActive ? 'active' : '' ?>">
                        <span class="category-bullet" style="background-color: <?= $badgeStyle['color'] ?>;"></span>
                        <span class="nav-label"><?= e($cat['name']) ?></span>
                        <span class="nav-count"><?= (int)$cat['notes_count'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <!-- Recent Notes Section -->
        <?php if (!empty($sidebarRecentNotes)): ?>
            <div class="nav-section-title">CATATAN TERAKHIR</div>
            <ul class="nav-list recent-list">
                <?php foreach ($sidebarRecentNotes as $rec): 
                    $isNoteActive = ($currentScript === 'note.php' && $currentNoteId === (int)$rec['id']);
                ?>
                    <li>
                        <a href="note.php?id=<?= (int)$rec['id'] ?>" class="nav-item <?= $isNoteActive ? 'active' : '' ?>" title="<?= e($rec['title']) ?>">
                            <span class="nav-icon"><?= $rec['is_favorite'] ? '' : '' ?></span>
                            <span class="nav-label truncate"><?= e($rec['title']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <span class="app-version">MyNotebook v1.0 • Notion Edition</span>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
