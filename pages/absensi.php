<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-calendar-check"></i> Absensi Karyawan</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-primary" id="save-attendance-btn">
            <i class="bi bi-save-fill"></i> Simpan Absensi
        </button>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="attendance-month-filter" class="form-label">Bulan</label>
                <select id="attendance-month-filter" class="form-select"></select>
            </div>
            <div class="col-md-3">
                <label for="attendance-year-filter" class="form-label">Tahun</label>
                <select id="attendance-year-filter" class="form-select"></select>
            </div>
            <div class="col-md-3">
                <label for="attendance-branch-filter" class="form-label">Cabang</label>
                <select id="attendance-branch-filter" class="form-select"></select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-secondary w-100" id="filter-attendance-btn"><i class="bi bi-filter"></i> Tampilkan</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div id="attendance-grid-container" class="table-responsive">
            <div class="text-center p-5">
                <p class="text-muted">Pilih periode dan cabang untuk menampilkan data absensi.</p>
            </div>
        </div>
    </div>
</div>

<?php
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/footer.php';
}
?>