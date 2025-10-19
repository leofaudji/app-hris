<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-gear-wide-connected"></i> Konfigurasi Gaji</h1>
</div>
<ul class="nav nav-tabs" id="config-tab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="grade-config-tab" data-bs-toggle="tab" data-bs-target="#grade-config-pane" type="button" role="tab" aria-controls="grade-config-pane" aria-selected="true">Berdasarkan Golongan</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="employee-config-tab" data-bs-toggle="tab" data-bs-target="#employee-config-pane" type="button" role="tab" aria-controls="employee-config-pane" aria-selected="false">Berdasarkan Karyawan</button>
    </li>
</ul>
<div class="tab-content" id="config-tab-content">
    <!-- Tab: Konfigurasi Berdasarkan Golongan -->
    <div class="tab-pane fade show active" id="grade-config-pane" role="tabpanel" aria-labelledby="grade-config-tab" tabindex="0">
        <div class="row mt-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Pilih Golongan Gaji</h5></div>
                    <div id="salary-grade-list" class="list-group list-group-flush">
                        <div class="text-center p-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Komponen untuk: <span id="selected-grade-name" class="text-primary">Pilih Golongan</span></h5>
                        <button class="btn btn-primary" id="save-grade-configuration-btn" disabled><i class="bi bi-save-fill"></i> Simpan Konfigurasi</button>
                    </div>
                    <div class="card-body">
                        <form id="salary-grade-configuration-form">
                            <input type="hidden" name="salary_grade_id" id="config-salary-grade-id">
                            <div id="grade-components-container"><p class="text-muted text-center mt-5">Pilih golongan gaji di sebelah kiri untuk memulai.</p></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Tab: Konfigurasi Berdasarkan Karyawan -->
    <div class="tab-pane fade" id="employee-config-pane" role="tabpanel" aria-labelledby="employee-config-tab" tabindex="0">
        <div class="row mt-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Pilih Karyawan</h5></div>
                    <div class="p-2">
                        <input type="text" id="employee-search-input" class="form-control" placeholder="Cari nama karyawan...">
                    </div>
                    <div id="employee-list" class="list-group list-group-flush" style="max-height: 60vh; overflow-y: auto;">
                        <div class="text-center p-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Komponen untuk: <span id="selected-employee-name" class="text-primary">Pilih Karyawan</span></h5>
                        <button class="btn btn-primary" id="save-employee-configuration-btn" disabled><i class="bi bi-save-fill"></i> Simpan Konfigurasi</button>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info small" role="alert">
                            <i class="bi bi-info-circle-fill"></i> Halaman ini untuk mengatur <strong>penyesuaian gaji</strong> per karyawan. Komponen yang diatur di sini akan <strong>menimpa atau menambah</strong> komponen standar dari golongan gajinya.
                        </div>
                        <form id="salary-employee-configuration-form">
                            <input type="hidden" name="employee_id" id="config-employee-id">
                            <div id="employee-components-container"><p class="text-muted text-center mt-5">Pilih karyawan di sebelah kiri untuk memulai.</p></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<template id="component-group-template">
    <div class="component-group mb-4">
        <h6 class="group-title"></h6>
        <div class="group-items"></div>
    </div>
</template>

<template id="component-item-template">
    <div class="form-check form-switch mb-2">
        <input class="form-check-input component-checkbox" type="checkbox" role="switch">
        <label class="form-check-label"></label>
        <div class="input-group input-group-sm mt-1 component-amount-container" style="display: none;">
            <span class="input-group-text">Rp</span>
            <input type="number" class="form-control component-amount" placeholder="Jumlah Nominal">
        </div>
    </div>
</template>


<?php if (!$is_spa_request) { require_once PROJECT_ROOT . '/views/footer.php'; } ?>