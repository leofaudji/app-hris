<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-puzzle-fill"></i> Komponen Gaji</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#komponenGajiModal" data-action="add">
            <i class="bi bi-plus-circle"></i> Tambah Komponen
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Komponen</th>
                        <th>Jenis</th>
                        <th>Tipe Pembayaran</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="komponen-gaji-table-body">
                    <!-- Data akan dimuat oleh JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="komponenGajiModal" tabindex="-1" aria-labelledby="komponenGajiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="komponenGajiModalLabel">Tambah Komponen Gaji</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="komponen-gaji-form">
                    <input type="hidden" name="id" id="komponen-gaji-id">
                    <input type="hidden" name="action" id="komponen-gaji-action" value="add">
                    <div class="mb-3">
                        <label for="nama_komponen" class="form-label">Nama Komponen</label>
                        <input type="text" class="form-control" id="nama_komponen" name="nama_komponen" required>
                    </div>
                    <div class="mb-3">
                        <label for="jenis" class="form-label">Jenis Komponen</label>
                        <select class="form-select" id="jenis" name="jenis" required>
                            <option value="Tunjangan">Tunjangan (Menambah Gaji)</option>
                            <option value="Potongan">Potongan (Mengurangi Gaji)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="tipe_pembayaran" class="form-label">Tipe Pembayaran</label>
                        <select class="form-select" id="tipe_pembayaran" name="tipe_pembayaran" required>
                            <option value="Bulanan" selected>Bulanan (Fixed per bulan)</option>
                            <option value="Harian">Harian (Dikalikan jumlah hari kerja)</option>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="is_taxable" name="is_taxable">
                        <label class="form-check-label" for="is_taxable">Komponen ini mempengaruhi perhitungan PPh 21</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="save-komponen-gaji-btn">Simpan</button>
            </div>
        </div>
    </div>
</div>

<?php if (!$is_spa_request) { require_once PROJECT_ROOT . '/views/footer.php'; } ?>