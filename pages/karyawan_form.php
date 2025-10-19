<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}

$employee_id = $params['id'] ?? null;
$form_action = $employee_id ? 'update' : 'add';
$page_title = $employee_id ? 'Edit Karyawan' : 'Tambah Karyawan';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-person-plus-fill"></i> <?= $page_title ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="<?= base_url('/karyawan') ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali ke Daftar
        </a>
    </div>
</div>

<form id="karyawan-form" class="needs-validation" novalidate>
    <input type="hidden" name="id" id="karyawan-id" value="<?= htmlspecialchars($employee_id ?? '') ?>">
    <input type="hidden" name="action" id="karyawan-action" value="<?= $form_action ?>">

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" id="karyawan-tab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pribadi-tab" data-bs-toggle="tab" data-bs-target="#pribadi-pane" type="button" role="tab">Data Pribadi</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="posisi-tab" data-bs-toggle="tab" data-bs-target="#posisi-pane" type="button" role="tab">Posisi & Gaji</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pajak-tab" data-bs-toggle="tab" data-bs-target="#pajak-pane" type="button" role="tab">Pajak</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="karyawan-tab-content">
                <!-- Tab Data Pribadi -->
                <div class="tab-pane fade show active" id="pribadi-pane" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id_number" class="form-label">Nomor Induk Karyawan (NIK)</label>
                            <input type="text" class="form-control" id="employee_id_number" name="employee_id_number" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_bergabung" class="form-label">Tanggal Bergabung</label>
                            <input type="date" class="form-control" id="tanggal_bergabung" name="tanggal_bergabung" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status Karyawan</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <!-- Tab Posisi & Gaji -->
                <div class="tab-pane fade" id="posisi-pane" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="branch_id" class="form-label">Cabang</label>
                            <select class="form-select" id="branch_id" name="branch_id" required></select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="division_id" class="form-label">Divisi</label>
                            <select class="form-select" id="division_id" name="division_id"></select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="position_id" class="form-label">Jabatan</label>
                            <select class="form-select" id="position_id" name="position_id"></select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="salary_grade_id" class="form-label">Golongan Gaji</label>
                            <select class="form-select" id="salary_grade_id" name="salary_grade_id"></select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="gaji_pokok" class="form-label">Gaji Pokok</label>
                            <input type="number" class="form-control" id="gaji_pokok" name="gaji_pokok" required step="any">
                        </div>
                    </div>
                </div>
                <!-- Tab Pajak -->
                <div class="tab-pane fade" id="pajak-pane" role="tabpanel">
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ptkp_status" class="form-label">Status Pajak (PTKP)</label>
                            <select class="form-select" id="ptkp_status" name="ptkp_status" required></select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary" id="save-karyawan-btn">
                <i class="bi bi-save-fill"></i> Simpan Data Karyawan
            </button>
        </div>
    </div>
</form>

<?php
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/footer.php';
}
?>