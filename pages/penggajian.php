<?php
$is_spa_request = isset($_SERVER['HTTP_X_SPA_REQUEST']) && $_SERVER['HTTP_X_SPA_REQUEST'] === 'true';
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/header.php';
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-cash-stack"></i> Penggajian Karyawan</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-success me-2" id="generate-payroll-btn">
            <i class="bi bi-gear-fill"></i> Generate Gaji Periode Ini
        </button>
        <button type="button" class="btn btn-primary" id="process-payment-btn" disabled>
            <i class="bi bi-send-check-fill"></i> Proses Pembayaran Terpilih
        </button>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="payroll-period-filter" class="form-label">Pilih Periode Gaji</label>
                <select id="payroll-period-filter" class="form-select">
                    <!-- Opsi periode akan dimuat oleh JavaScript -->
                </select>
            </div>
            <div class="col-md-3">
                <label for="payroll-branch-filter" class="form-label">Cabang</label>
                <select id="payroll-branch-filter" class="form-select">
                    <!-- Opsi cabang akan dimuat oleh JavaScript -->
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-secondary w-100" id="filter-payroll-btn"><i class="bi bi-filter"></i> Tampilkan</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><input class="form-check-input" type="checkbox" id="check-all-payroll"></th>
                        <th>NIK</th>
                        <th>Nama Karyawan</th>
                        <th class="text-end">Gaji Pokok</th>
                        <th class="text-end">Tunjangan</th>
                        <th class="text-end">Potongan</th>
                        <th class="text-end">Gaji Bersih</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="payroll-table-body">
                    <!-- Data akan dimuat oleh JavaScript -->
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="6" class="text-end">Total Gaji Bersih:</th>
                        <th id="total-gaji-bersih" class="text-end">Rp 0</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Modal untuk Proses Pembayaran -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="paymentModalLabel">Proses Pembayaran Gaji</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Anda akan memproses pembayaran untuk <strong id="selected-count">0</strong> karyawan terpilih.</p>
        <form id="payment-form">
            <div class="mb-3">
                <label for="tanggal_pembayaran" class="form-label">Tanggal Pembayaran</label>
                <input type="date" class="form-control" id="tanggal_pembayaran" name="tanggal_pembayaran" required>
            </div>
            <div class="mb-3">
                <label for="kas_account_id" class="form-label">Dibayar dari Akun Kas/Bank</label>
                <select class="form-select" id="kas_account_id" name="kas_account_id" required>
                    <!-- Opsi akun kas akan dimuat di sini -->
                </select>
            </div>
            <div class="form-text">
                Aksi ini akan menandai gaji sebagai "Sudah Dibayar" dan membuat entri jurnal pengeluaran secara otomatis.
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="confirm-payment-btn">Konfirmasi & Proses</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Detail Gaji -->
<div class="modal fade" id="payrollDetailModal" tabindex="-1" aria-labelledby="payrollDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="payrollDetailModalLabel">Rincian Gaji Karyawan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="payroll-detail-header" class="mb-3">
            <!-- Header info will be loaded here -->
        </div>
        <div id="payroll-detail-body">
            <!-- Component details will be loaded here -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
if (!$is_spa_request) {
    require_once PROJECT_ROOT . '/views/footer.php';
}
?>