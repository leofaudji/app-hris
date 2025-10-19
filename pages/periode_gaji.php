<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-calendar-range-fill"></i> Periode Gaji</h1>
</div>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Daftar Periode Gaji</h5>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#periodeGajiModal" data-action="add">
            <i class="bi bi-plus-circle"></i> Tambah Periode
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Periode</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Akhir</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="periode-gaji-table-body">
                    <!-- Data akan dimuat oleh JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="periodeGajiModal" tabindex="-1" aria-labelledby="periodeGajiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="periodeGajiModalLabel">Tambah Periode Gaji</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="periode-gaji-form">
                    <input type="hidden" name="id" id="periode-gaji-id">
                    <input type="hidden" name="action" id="periode-gaji-action" value="add">
                    <div class="mb-3">
                        <label for="nama_periode" class="form-label">Nama Periode</label>
                        <input type="text" class="form-control" id="nama_periode" name="nama_periode" required placeholder="Contoh: Januari 2024">
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" required>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="tanggal_akhir" name="tanggal_akhir" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="save-periode-gaji-btn">Simpan</button>
            </div>
        </div>
    </div>
</div>
<?php if (!$is_spa_request) { require_once PROJECT_ROOT . '/views/footer.php'; } ?>