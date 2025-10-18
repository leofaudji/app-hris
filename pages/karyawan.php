<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-people-fill"></i> Manajemen Karyawan</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#karyawanModal" data-action="add">
            <i class="bi bi-plus-circle-fill"></i> Tambah Karyawan
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="search-karyawan" placeholder="Cari NIK atau Nama...">
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama Lengkap</th>
                        <th>Divisi / Jabatan</th>
                        <th>Tanggal Bergabung</th>
                        <th class="text-end">Gaji Pokok</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="karyawan-table-body">
                    <!-- Data akan dimuat oleh JavaScript -->
                </tbody>
            </table>
        </div>
        <nav>
            <ul class="pagination justify-content-center" id="karyawan-pagination">
                <!-- Pagination akan dimuat oleh JavaScript -->
            </ul>
        </nav>
    </div>
</div>

<!-- Modal untuk Tambah/Edit Karyawan -->
<div class="modal fade" id="karyawanModal" tabindex="-1" aria-labelledby="karyawanModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="karyawanModalLabel">Tambah Karyawan Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="karyawan-form">
            <input type="hidden" name="id" id="karyawan-id">
            <input type="hidden" name="action" id="karyawan-action" value="add">
            
            <div class="mb-3">
                <label for="employee_id_number" class="form-label">Nomor Induk Karyawan (NIK)</label>
                <input type="text" class="form-control" id="employee_id_number" name="employee_id_number" required>
            </div>
            <div class="mb-3">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
            </div>
            <div class="mb-3">
                <label for="division_id" class="form-label">Divisi</label>
                <select class="form-select" id="division_id" name="division_id">
                    <option value="">-- Pilih Divisi --</option>
                    <!-- Opsi dimuat oleh JavaScript -->
                </select>
            </div>
            <div class="mb-3">
                <label for="position_id" class="form-label">Jabatan</label>
                <select class="form-select" id="position_id" name="position_id">
                    <option value="">-- Pilih Jabatan --</option>
                    <!-- Opsi dimuat oleh JavaScript -->
                </select>
            </div>
            <div class="mb-3">
                <label for="tanggal_bergabung" class="form-label">Tanggal Bergabung</label>
                <input type="date" class="form-control" id="tanggal_bergabung" name="tanggal_bergabung" required>
            </div>
            <div class="mb-3">
                <label for="gaji_pokok" class="form-label">Gaji Pokok</label>
                <input type="number" class="form-control" id="gaji_pokok" name="gaji_pokok" required step="any">
            </div>
            <div class="mb-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status" required>
                    <option value="Aktif">Aktif</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                </select>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary" id="save-karyawan-btn">Simpan</button>
      </div>
    </div>
  </div>
</div>

<?php
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/footer.php';
}
?>