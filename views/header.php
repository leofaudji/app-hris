<?php
// Ambil pengaturan aplikasi dari database untuk digunakan di seluruh UI
$app_settings = [];
$settings_conn = Database::getInstance()->getConnection();
$settings_result = $settings_conn->query("SELECT setting_key, setting_value FROM settings");
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $app_settings[$row['setting_key']] = $row['setting_value'];
    }
}
$app_name = htmlspecialchars($app_settings['app_name'] ?? 'Aplikasi RT');
$notification_interval = (int)($app_settings['notification_interval'] ?? 15000);
$log_cleanup_days = (int)($app_settings['log_cleanup_interval_days'] ?? 180);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $app_name ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <script>
        const userRole = '<?= $_SESSION['role'] ?? 'warga' ?>';
        const username = '<?= $_SESSION['username'] ?? '' ?>';
        const basePath = '<?= BASE_PATH ?>';
        const notificationInterval = <?= $notification_interval ?>;
        const logCleanupDays = <?= $log_cleanup_days ?>;
    </script>
</head>
<body class="">
<div id="spa-loading-bar"></div>
<script>
    // Apply theme and sidebar state from localStorage
    (function() {
        const theme = localStorage.getItem('theme') || 'light';
        if (theme === 'dark') {
            document.body.classList.add('dark-mode');
        }

        // On small screens, the sidebar should always start collapsed.
        // On large screens, respect the user's last choice from localStorage.
        const isSmallScreen = window.innerWidth <= 992;
        const storedState = localStorage.getItem('sidebar-collapsed');

        if (isSmallScreen || storedState === 'true' || storedState === null) {
            document.body.classList.add('sidebar-collapsed');
        }
    })();
</script>
<div class="sidebar-container">
    <!-- Main Sidebar (Icons Only) -->
    <div class="sidebar-main">
        <a class="navbar-brand" href="<?= base_url('/dashboard') ?>" title="<?= $app_name ?>">
            <?php
            $logo_path = $app_settings['app_logo'] ?? null;
            $logo_url = $logo_path ? base_url($logo_path) : base_url('assets/img/logo.png');
            ?>
            <img src="<?= $logo_url ?>" alt="Logo" height="30" class="rounded">
        </a>
        <ul class="sidebar-nav-main">
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('/dashboard') ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard"><i class="bi bi-speedometer2"></i></a>
            </li>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-keuangan" data-bs-toggle="tooltip" data-bs-placement="right" title="Keuangan"><i class="bi bi-wallet2"></i></a>
            </li>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-akuntansi" data-bs-toggle="tooltip" data-bs-placement="right" title="Akuntansi"><i class="bi bi-journal-album"></i></a>
            </li>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-hris" data-bs-toggle="tooltip" data-bs-placement="right" title="HRIS"><i class="bi bi-people"></i></a>
            </li>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-payroll" data-bs-toggle="tooltip" data-bs-placement="right" title="Payroll"><i class="bi bi-cash-coin"></i></a>
            </li>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-laporan" data-bs-toggle="tooltip" data-bs-placement="right" title="Laporan"><i class="bi bi-graph-up"></i></a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link main-menu-toggle" href="#" data-menu-target="menu-admin" data-bs-toggle="tooltip" data-bs-placement="right" title="Administrasi"><i class="bi bi-shield-lock"></i></a>
            </li>
            <?php endif; ?>
        </ul>
        <ul class="sidebar-nav-main nav-bottom">
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('/buku-panduan') ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Buku Panduan"><i class="bi bi-question-circle-fill"></i></a>
            </li>
        </ul>
    </div>

    <!-- Secondary Sidebar (Submenus) -->
    <div class="sidebar-secondary">
        <div class="sidebar-secondary-header">
            <h5 id="sidebar-secondary-title">Menu</h5>
        </div>
        <div class="sidebar-secondary-content">
            <!-- Keuangan Pane -->
            <div id="menu-keuangan" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/transaksi') ?>"><i class="bi bi-arrow-down-up"></i> Transaksi</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/rekonsiliasi-bank') ?>"><i class="bi bi-bank2"></i> Rekonsiliasi Bank</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/aset-tetap') ?>"><i class="bi bi-building"></i> Aset Tetap</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/konsinyasi') ?>"><i class="bi bi-box-seam"></i> Konsinyasi</a></li>
                </ul>
            </div>
            <!-- Akuntansi Pane -->
            <div id="menu-akuntansi" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/entri-jurnal') ?>"><i class="bi bi-journal-plus"></i> Entri Jurnal</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/daftar-jurnal') ?>"><i class="bi bi-list-ol"></i> Daftar Jurnal</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/buku-besar') ?>"><i class="bi bi-book"></i> Buku Besar</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/coa') ?>"><i class="bi bi-journal-bookmark-fill"></i> Bagan Akun (COA)</a></li>
                </ul>
            </div>
            <!-- HRIS Pane -->
            <div id="menu-hris" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/divisi') ?>"><i class="bi bi-diagram-3-fill"></i> Divisi</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/jabatan') ?>"><i class="bi bi-person-badge-fill"></i> Jabatan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/karyawan') ?>"><i class="bi bi-people-fill"></i> Karyawan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/absensi') ?>"><i class="bi bi-calendar-check"></i> Absensi</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/status-absensi') ?>"><i class="bi bi-check-square-fill"></i> Status Absensi</a></li>
                </ul>
            </div>
            <!-- Payroll Pane -->
            <div id="menu-payroll" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="sidebar-header">Pengaturan</li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/periode-gaji') ?>"><i class="bi bi-calendar-range-fill"></i> Periode Gaji</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/golongan-gaji') ?>"><i class="bi bi-tags-fill"></i> Golongan Gaji</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/komponen-gaji') ?>"><i class="bi bi-puzzle-fill"></i> Komponen Gaji</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/konfigurasi-gaji') ?>"><i class="bi bi-gear-wide-connected"></i> Konfigurasi Gaji</a></li>
                    <li class="sidebar-header">Proses</li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/penggajian') ?>"><i class="bi bi-cash-stack"></i> Penggajian</a></li>
                </ul>
            </div>
            <!-- Laporan Pane -->
            <div id="menu-laporan" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/laporan') ?>"><i class="bi bi-file-earmark-text-fill"></i> Laporan Keuangan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/neraca-saldo') ?>"><i class="bi bi-funnel-fill"></i> Neraca Saldo</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/laporan-laba-ditahan') ?>"><i class="bi bi-graph-up"></i> Perubahan Laba</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/laporan-harian') ?>"><i class="bi bi-calendar-day-fill"></i> Laporan Harian</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/laporan-pertumbuhan-laba') ?>"><i class="bi bi-graph-up-arrow"></i> Pertumbuhan Laba</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/analisis-rasio') ?>"><i class="bi bi-pie-chart-fill"></i> Analisis Rasio</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/anggaran') ?>"><i class="bi bi-bullseye"></i> Anggaran</a></li>
                </ul>
            </div>
            <!-- Admin Pane -->
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div id="menu-admin" class="sidebar-secondary-pane">
                <ul class="sidebar-nav">
                    <li class="sidebar-header">Master Data</li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/cabang') ?>"><i class="bi bi-shop"></i> Cabang</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/saldo-awal-neraca') ?>"><i class="bi bi-journal-check"></i> Saldo Awal Neraca</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/saldo-awal-lr') ?>"><i class="bi bi-graph-up-arrow"></i> Saldo Awal L/R</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/transaksi-berulang') ?>"><i class="bi bi-arrow-repeat"></i> Transaksi Berulang</a></li>
                    <li class="sidebar-header">Sistem</li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/users') ?>"><i class="bi bi-people-fill"></i> Pengguna</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/activity-log') ?>"><i class="bi bi-list-check"></i> Log Aktivitas</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/tutup-buku') ?>"><i class="bi bi-archive-fill"></i> Tutup Buku</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('/settings') ?>"><i class="bi bi-gear-fill"></i> Pengaturan Aplikasi</a></li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="sidebar-overlay"></div>

<div class="content-wrapper">
    <nav class="top-navbar d-flex justify-content-between align-items-center">
        <!-- Left side: Sidebar Toggle -->
        <div>
            <button class="btn" id="sidebar-toggle-btn" title="Toggle sidebar">
                <i class="bi bi-list fs-4"></i>
            </button>
        </div>

        <!-- Right side: Clock, Search, Notifications, Profile -->
        <div class="d-flex align-items-center" style="gap: 0.1rem;">
            
        <!-- Branch Selector for Admin -->
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle branch-selector" href="#" id="branchSelectorDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih Cabang">
                    <i class="bi bi-geo-alt-fill fs-5"></i>
                </a> 
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="branchSelectorDropdown" id="branch-selector-list">
                    <!-- Branch list will be populated by JS -->
                </ul>
            </div>
            <?php endif; ?>
            

            <!-- Tombol Menu Utama -->
            <div class="nav-item dropdown ms-1">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-grid-3x3-gap-fill fs-4"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-macos" aria-labelledby="navbarDropdown">
                    <!-- Grup Menu Keuangan & Akuntansi -->
                    <li class="dropdown-submenu">
                        <a class="dropdown-item dropdown-toggle" href="#"><i class="bi bi-wallet2 me-2"></i>Keuangan & Akuntansi</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= base_url('/transaksi') ?>"><i class="bi bi-arrow-down-up me-2"></i>Transaksi</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/entri-jurnal') ?>"><i class="bi bi-journal-plus me-2"></i>Entri Jurnal</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/daftar-jurnal') ?>"><i class="bi bi-list-ol me-2"></i>Daftar Jurnal</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/buku-besar') ?>"><i class="bi bi-book me-2"></i>Buku Besar</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= base_url('/rekonsiliasi-bank') ?>"><i class="bi bi-bank2 me-2"></i>Rekonsiliasi Bank</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/aset-tetap') ?>"><i class="bi bi-building me-2"></i>Aset Tetap</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= base_url('/laporan') ?>"><i class="bi bi-file-earmark-text-fill me-2"></i>Laporan Keuangan</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/anggaran') ?>"><i class="bi bi-bullseye me-2"></i>Anggaran</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/analisis-rasio') ?>"><i class="bi bi-pie-chart-fill me-2"></i>Analisis Rasio</a></li>
                        </ul>
                    </li>
                    <!-- Grup Menu HRIS & Payroll -->
                    <li class="dropdown-submenu">
                        <a class="dropdown-item dropdown-toggle" href="#"><i class="bi bi-people-fill me-2"></i>HRIS & Payroll</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= base_url('/divisi') ?>"><i class="bi bi-diagram-3-fill me-2"></i>Divisi</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/jabatan') ?>"><i class="bi bi-person-badge-fill me-2"></i>Jabatan</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/karyawan') ?>"><i class="bi bi-people-fill me-2"></i>Karyawan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= base_url('/periode-gaji') ?>"><i class="bi bi-calendar-range-fill me-2"></i>Periode Gaji</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/golongan-gaji') ?>"><i class="bi bi-tags-fill me-2"></i>Golongan Gaji</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/komponen-gaji') ?>"><i class="bi bi-puzzle-fill me-2"></i>Komponen Gaji</a></li>
                            <li><a class="dropdown-item" href="<?= base_url('/konfigurasi-gaji') ?>"><i class="bi bi-gear-wide-connected me-2"></i>Konfigurasi Gaji</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= base_url('/penggajian') ?>"><i class="bi bi-cash-stack me-2"></i>Proses Penggajian</a></li>
                        </ul>
                    </li>
                    <!-- Grup Menu Pengaturan Pengguna -->
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item d-flex align-items-center" href="#" id="theme-switcher"><i class="bi bi-moon-stars-fill me-2"></i><span id="theme-switcher-text">Mode Gelap</span></a></li>
                    <li><div class="dropdown-item d-flex align-items-center justify-content-between">
                            <label for="theme-color-picker" class="d-flex align-items-center"><i class="bi bi-palette-fill me-2"></i>Warna Tema</label>
                            <input type="color" id="theme-color-picker" class="form-control form-control-color" value="#007aff" title="Pilih warna tema Anda">
                        </div>
                    </li>
                    <li><a class="dropdown-item" href="<?= base_url('/my-profile/change-password') ?>"><i class="bi bi-key-fill me-2"></i>Ganti Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= base_url('/logout') ?>" data-spa-ignore><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="main-content">

<!-- Global Search Modal -->
<div class="modal fade" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="globalSearchModalLabel"><i class="bi bi-search"></i> Pencarian Global</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="input-group mb-3">
            <input type="text" class="form-control form-control-lg" id="global-search-input" placeholder="Ketik disini apa yang dicari..." autocomplete="off">
            <span class="input-group-text" id="global-search-spinner" style="display: none;"><div class="spinner-border spinner-border-sm"></div></span>
        </div>
        <div id="global-search-results">
            <p class="text-muted text-center">Masukkan kata kunci untuk memulai pencarian.</p>
        </div>
      </div>
    </div>
  </div>
</div>