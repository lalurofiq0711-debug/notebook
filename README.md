# 📓 MyNotebook - Personal Digital Notebook (Notion-Inspired)

Aplikasi web catatan digital pribadi yang minimalis, modern, dan elegan ala **Notion**, dibangun secara murni menggunakan **PHP Native** dan **MySQL PDO Prepared Statements**.

---

## 🌟 Fitur Utama
1. **Notion-Inspired UI/UX**:
   - Palet warna hangat & bersih (dominasi `#ffffff`, `#fbfbfa`, `#37352f`).
   - Sidebar navigasi collapsible dengan hitungan catatan real-time per kategori.
   - Tipografi yang nyaman dibaca dengan Google Fonts Inter & JetBrains Mono.
   - Kartu metrik ringkasan (Total Catatan, Favorit, Kategori, Lampiran).
2. **CRUD Notes Lengkap**:
   - **Create**: Tulis catatan baru dengan judul borderless dan formatting toolbar.
   - **Read**: Tinjau catatan dalam grid dashboard atau halaman baca/edit.
   - **Update**: Edit judul, kategori, konten, dan status favorit kapan saja.
   - **Delete**: Hapus catatan dengan modal dialog konfirmasi (otomatis menghapus semua lampiran berkas fisik terkait).
3. **Kategori Dinamis**:
   - 5 Kategori bawaan: *Personal*, *College*, *Ideas*, *Projects*, dan *Important*.
   - Filter cepat berdasarkan kategori melalui sidebar atau pill button di dashboard.
   - Relasi Foreign Key `ON DELETE SET NULL`.
4. **File Attachment System**:
   - Mendukung format: `PDF`, `JPG`, `JPEG`, `PNG`, dan `DOCX` (Maks. 10 MB).
   - Validasi ganda: Ekstensi dan real MIME Type (`finfo`).
   - Penamaan berkas acak kriptografis (`bin2hex(random_bytes(16))`) untuk mencegah overwrite & direct-execution exploit.
   - Download aman via script handler (mencegah directory traversal).
   - Hapus lampiran secara terpisah.
5. **Pencarian Cepat**:
   - Cari catatan secara instan berdasarkan judul maupun isi teks.
6. **Keamanan Standar Tinggi**:
   - **SQL Injection Prevention**: 100% PDO Prepared Statements.
   - **XSS Prevention**: Sanitasi output menyeluruh (`htmlspecialchars`).
   - **CSRF Protection**: Token validasi sesi pada setiap request POST/perubahan data.
   - **Upload Hardening**: `.htaccess` di folder `uploads/` yang memblokir eksekusi script PHP.

---

## 📁 Struktur Direktori
```text
mynotebook/
├── actions/
│   ├── create_note.php        # Handler tambah catatan baru
│   ├── delete_file.php        # Handler hapus file lampiran
│   ├── delete_note.php        # Handler hapus catatan & unlinks file
│   ├── download_file.php      # Handler unduh file aman via header HTTP
│   ├── toggle_favorite.php    # Handler switch status favorit (dukung AJAX)
│   ├── update_note.php        # Handler perbarui catatan
│   └── upload_file.php        # Handler unggah berkas & validasi MIME
├── assets/
│   ├── css/
│   │   └── style.css          # Desain Notion minimalis & responsif
│   └── js/
│       └── app.js             # Interaktivitas UI, drag-and-drop & auto-resize
├── config/
│   └── database.php           # Koneksi PDO, helper keamanan (CSRF, XSS, flash)
├── includes/
│   ├── header.php             # HTML head, topbar & flash toast
│   └── sidebar.php            # Navigasi kiri Notion, kategori & recent notes
├── uploads/                   # Folder penyimpanan berkas terunggah
│   ├── .htaccess              # Proteksi eksekusi PHP pada upload folder
│   └── index.html             # Mencegah directory listing
├── database.sql               # Skema tabel & seed data awal
├── index.php                  # Halaman utama (Dashboard, Search & Notes Grid)
├── note.php                   # Halaman Editor/View Catatan & Lampiran
└── README.md                  # Dokumentasi proyek
```

---

## 🚀 Panduan Instalasi Lokal

### A. Menggunakan Laragon (Sangat Direkomendasikan)
1. Salin folder `mynotebook` ke direktori root web Laragon:
   `C:\laragon\www\mynotebook\`
2. Jalankan Laragon dan klik **Start All** (Apache & MySQL).
3. Buka HeidiSQL atau phpMyAdmin dari menu Laragon.
4. Buat database baru bernama `mynotebook_db` (atau langsung import file `database.sql`).
5. Buka browser dan akses:
   `http://localhost/mynotebook/` atau `http://mynotebook.test`

### B. Menggunakan XAMPP
1. Salin folder `mynotebook` ke direktori `C:\xampp\htdocs\mynotebook\`.
2. Buka **XAMPP Control Panel** dan klik **Start** pada Apache dan MySQL.
3. Buka browser ke `http://localhost/phpmyadmin/`.
4. Klik tab **Import**, pilih file `database.sql`, lalu klik **Import / Go**.
5. Buka aplikasi di browser:
   `http://localhost/mynotebook/`

---

## 🔒 Konfigurasi Database (Jika Diperlukan)
File konfigurasi berada di `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'mynotebook_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosong secara default untuk Laragon & XAMPP
```
Jika MySQL Anda menggunakan password, sesuaikan nilai `DB_PASS`.
