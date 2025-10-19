<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-check-square-fill"></i> Status Absensi</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#statusAbsensiModal" data-action="add">
            <i class="bi bi-plus-circle"></i> Tambah Status
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Status</th>
                        <th>Kode</th>
                        <th>Dihitung Hadir?</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="status-absensi-table-body">
                    <!-- Data akan dimuat oleh JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="statusAbsensiModal" tabindex="-1" aria-labelledby="statusAbsensiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusAbsensiModalLabel">Tambah Status Absensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="status-absensi-form">
                    <input type="hidden" name="id" id="status-absensi-id">
                    <input type="hidden" name="action" id="status-absensi-action" value="add">
                    <div class="mb-3"><label for="status_name" class="form-label">Nama Status</label><input type="text" class="form-control" id="status_name" name="status_name" required></div>
                    <div class="mb-3"><label for="status_code" class="form-label">Kode (Singkat, maks 10 karakter)</label><input type="text" class="form-control" id="status_code" name="status_code" required maxlength="10"></div>
                    <div class="mb-3"><label for="color" class="form-label">Warna</label><input type="color" class="form-control form-control-color" id="color" name="color" value="#868e96" title="Pilih warna"></div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="is_present" name="is_present">
                        <label class="form-check-label" for="is_present">Status ini dihitung sebagai hari kerja (kehadiran)</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="save-status-absensi-btn">Simpan</button>
            </div>
        </div>
    </div>
</div>

<?php if (!$is_spa_request) { require_once PROJECT_ROOT . '/views/footer.php'; } ?>