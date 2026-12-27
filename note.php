<?php
/**
 * MyNotebook - Note Editor & Detail Page (Notion-Inspired)
 * Handles Create, View, Edit, and File Attachments
 */
require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? 'edit';
$noteId = !empty($_GET['id']) ? (int)$_GET['id'] : null;

// Categories for dropdown selector
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$note = null;
$attachments = [];

if ($action === 'new' || !$noteId) {
    // New Note Mode
    $pageTitle = 'Catatan Baru - MyNotebook';
    $breadcrumbSub = 'Catatan Baru';
    $isNew = true;
    
    // Default preset if category_id query param passed
    $defaultCategoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null;
    $note = [
        'id'          => null,
        'category_id' => $defaultCategoryId,
        'title'       => '',
        'content'     => '',
        'is_favorite' => 0,
        'created_at'  => null,
        'updated_at'  => null
    ];
} else {
    // Edit / View Existing Note Mode
    $isNew = false;
    try {
        $stmt = $pdo->prepare("
            SELECT n.*, c.name as category_name 
            FROM notes n 
            LEFT JOIN categories c ON n.category_id = c.id 
            WHERE n.id = ?
        ");
        $stmt->execute([$noteId]);
        $note = $stmt->fetch();

        if (!$note) {
            set_flash('error', 'Catatan yang Anda cari tidak ditemukan atau telah dihapus.');
            redirect('index.php');
        }

        // Fetch attachments
        $attStmt = $pdo->prepare("SELECT * FROM attachments WHERE note_id = ? ORDER BY uploaded_at DESC");
        $attStmt->execute([$noteId]);
        $attachments = $attStmt->fetchAll();

        $pageTitle = ($note['title'] ?: 'Tanpa Judul') . ' - MyNotebook';
        $breadcrumbSub = $note['title'] ?: 'Tanpa Judul';

    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Include Header & Sidebar
include_once __DIR__ . '/includes/header.php';
?>

<div class="editor-wrapper">
    <!-- Top Action Toolbar -->
    <div class="editor-toolbar">
        <a href="index.php" class="btn btn-secondary btn-sm" title="Kembali ke Dashboard">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Kembali</span>
        </a>

        <div class="toolbar-right">
            <?php if (!$isNew): ?>
                <!-- Toggle Favorite Button -->
                <form action="actions/toggle_favorite.php" method="POST" class="d-inline">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$note['id'] ?>">
                    <button type="submit" class="btn-icon-labeled <?= $note['is_favorite'] ? 'favorited' : '' ?>" title="Tandai Favorit">
                        <span class="icon"><?= $note['is_favorite'] ? '⭐' : '☆' ?></span>
                        <span><?= $note['is_favorite'] ? 'Favorit' : 'Jadikan Favorit' ?></span>
                    </button>
                </form>

                <!-- Delete Note Button -->
                <button type="button" class="btn btn-danger-outline btn-sm" onclick="confirmDelete(<?= (int)$note['id'] ?>, '<?= addslashes(e($note['title'])) ?>')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>Hapus</span>
                </button>
            <?php endif; ?>

            <button type="submit" form="noteForm" class="btn btn-primary btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                <span><?= $isNew ? 'Simpan Catatan' : 'Simpan Perubahan' ?></span>
            </button>
        </div>
    </div>

    <!-- Main Note Form -->
    <form action="actions/<?= $isNew ? 'create_note.php' : 'update_note.php' ?>" method="POST" id="noteForm" class="note-form">
        <?= csrf_input() ?>
        <?php if (!$isNew): ?>
            <input type="hidden" name="id" value="<?= (int)$note['id'] ?>">
        <?php endif; ?>

        <!-- Note Header Properties (Notion Page Properties Style) -->
        <div class="note-properties">
            <!-- Category Property -->
            <div class="property-row">
                <div class="property-label">
                    <span class="prop-icon">🏷️</span>
                    <span>Kategori</span>
                </div>
                <div class="property-value">
                    <select name="category_id" id="categorySelect" class="property-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= ((int)$note['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Date Metadata (if existing) -->
            <?php if (!$isNew): ?>
                <div class="property-row">
                    <div class="property-label">
                        <span class="prop-icon">🕒</span>
                        <span>Diperbarui</span>
                    </div>
                    <div class="property-value property-text-muted">
                        <?= format_date($note['updated_at']) ?> (Dibuat: <?= format_date($note['created_at']) ?>)
                    </div>
                </div>

                <div class="property-row">
                    <div class="property-label">
                        <span class="prop-icon">📎</span>
                        <span>Lampiran</span>
                    </div>
                    <div class="property-value">
                        <a href="#attachments" class="property-link">
                            <?= count($attachments) ?> file terlampir
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="divider"></div>

        <!-- Note Title (Borderless Large Notion Page Header) -->
        <div class="note-title-container">
            <textarea name="title" 
                      id="noteTitle" 
                      class="input-note-title" 
                      placeholder="Tanpa Judul" 
                      rows="1" 
                      required><?= e($note['title']) ?></textarea>
        </div>

        <!-- Formatting Helper Toolbar -->
        <div class="editor-quick-toolbar">
            <button type="button" class="btn-tool" onclick="insertFormat('**', '**')" title="Tebal (Bold)"><strong>B</strong></button>
            <button type="button" class="btn-tool" onclick="insertFormat('*', '*')" title="Miring (Italic)"><em>I</em></button>
            <button type="button" class="btn-tool" onclick="insertFormat('### ', '')" title="Heading 3">H3</button>
            <button type="button" class="btn-tool" onclick="insertFormat('- [ ] ', '')" title="To-Do Checklist">☑</button>
            <button type="button" class="btn-tool" onclick="insertFormat('- ', '')" title="Bullet List">• List</button>
            <button type="button" class="btn-tool" onclick="insertFormat('```\n', '\n```')" title="Code Block">&lt;/&gt;</button>
            <button type="button" class="btn-tool" onclick="insertFormat('> ', '')" title="Quote Block">❝</button>
        </div>

        <!-- Note Content Body (Auto-growing Textarea) -->
        <div class="note-body-container">
            <textarea name="content" 
                      id="noteContent" 
                      class="input-note-content" 
                      placeholder="Tulis apa saja di sini... Anda bisa menggunakan format teks, checklist tugas, kode, atau catatan pribadi."
                      rows="14"><?= e($note['content']) ?></textarea>
        </div>
    </form>

    <!-- Attachments Section (Only shown when note is saved) -->
    <section class="attachments-section" id="attachments">
        <div class="section-header">
            <div class="section-header-title">
                <span class="section-icon">📎</span>
                <h3>Lampiran Berkas (Attachments)</h3>
                <span class="badge badge-count"><?= count($attachments) ?></span>
            </div>
            <p class="section-desc">Unggah file pendukung untuk catatan ini (Maksimal 10 MB per file. Format: PDF, JPG, JPEG, PNG, DOCX).</p>
        </div>

        <?php if ($isNew): ?>
            <!-- Notice for unsaved note -->
            <div class="attachment-notice">
                <p>💡 <em>Simpan catatan terlebih dahulu untuk dapat mengunggah file lampiran.</em></p>
            </div>
        <?php else: ?>
            <!-- File Upload Box -->
            <div class="upload-box">
                <form action="actions/upload_file.php" method="POST" enctype="multipart/form-data" class="upload-form" id="uploadForm">
                    <?= csrf_input() ?>
                    <input type="hidden" name="note_id" value="<?= (int)$note['id'] ?>">

                    <div class="dropzone" id="dropzone">
                        <svg class="dropzone-icon" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <div class="dropzone-text">
                            <span class="dropzone-title">Tarik & lepas file ke sini, atau <label for="fileInput" class="browse-link">pilih file</label></span>
                            <span class="dropzone-hints">PDF, Word (.docx), atau Gambar (.jpg, .jpeg, .png) hingga 10MB</span>
                        </div>
                        <input type="file" name="attachment" id="fileInput" class="file-input-hidden" accept=".pdf,.jpg,.jpeg,.png,.docx" required>
                    </div>

                    <div class="upload-selected-info" id="selectedFileInfo" style="display:none;">
                        <span id="selectedFileName"></span>
                        <button type="submit" class="btn btn-primary btn-sm">Unggah Sekarang</button>
                    </div>
                </form>
            </div>

            <!-- Attachments List -->
            <?php if (!empty($attachments)): ?>
                <div class="attachments-grid">
                    <?php foreach ($attachments as $att): 
                        $ext = strtolower(pathinfo($att['original_name'], PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['jpg', 'jpeg', 'png']);
                        $isPdf = ($ext === 'pdf');
                        $isDoc = ($ext === 'docx');
                    ?>
                        <div class="attachment-card">
                            <div class="attachment-preview">
                                <?php if ($isImage && file_exists(BASE_PATH . '/' . $att['file_path'])): ?>
                                    <img src="<?= e($att['file_path']) ?>" alt="<?= e($att['original_name']) ?>" class="image-thumbnail">
                                <?php elseif ($isPdf): ?>
                                    <div class="file-icon-badge file-pdf">PDF</div>
                                <?php elseif ($isDoc): ?>
                                    <div class="file-icon-badge file-doc">DOCX</div>
                                <?php else: ?>
                                    <div class="file-icon-badge file-gen">FILE</div>
                                <?php endif; ?>
                            </div>

                            <div class="attachment-info">
                                <span class="attachment-name" title="<?= e($att['original_name']) ?>">
                                    <?= e($att['original_name']) ?>
                                </span>
                                <div class="attachment-meta">
                                    <span><?= format_bytes((int)$att['file_size']) ?></span>
                                    <span>•</span>
                                    <span><?= format_date($att['uploaded_at']) ?></span>
                                </div>
                            </div>

                            <div class="attachment-actions">
                                <!-- Download Button -->
                                <a href="actions/download_file.php?id=<?= (int)$att['id'] ?>" class="btn-action-icon" title="Unduh Berkas">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                </a>

                                <!-- Delete Attachment Form -->
                                <form action="actions/delete_file.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus berkas <?= addslashes(e($att['original_name'])) ?>?');">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="attachment_id" value="<?= (int)$att['id'] ?>">
                                    <input type="hidden" name="note_id" value="<?= (int)$note['id'] ?>">
                                    <button type="submit" class="btn-action-icon btn-action-delete" title="Hapus Berkas">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-attachments">
                    <p>Belum ada file yang dilampirkan pada catatan ini.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<!-- Modal Dialog: Konfirmasi Hapus Catatan -->
<div class="modal" id="deleteModal" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Konfirmasi Penghapusan</h3>
                <button type="button" class="btn-close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus catatan <strong id="deleteNoteTitle"></strong>?</p>
                <p class="modal-warning">⚠️ Catatan ini beserta semua file lampirannya akan dihapus secara permanen dari server.</p>
            </div>
            <div class="modal-footer">
                <form action="actions/delete_note.php" method="POST" id="deleteForm">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" id="deleteNoteId" value="">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Permanen</button>
                </form>
            </div>
        </div>
    </div>
</div>

            </div> <!-- .content-container -->
        </main> <!-- .main-wrapper -->
    </div> <!-- .app-layout -->

    <!-- Scripts -->
    <script src="assets/js/app.js"></script>
</body>
</html>
