<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_user_loggedin()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

function handle_error($message) {
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        $bulan = (int)($_GET['bulan'] ?? date('m'));
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $periode = "$tahun-$bulan-01";

        $stmt = $conn->prepare("
            SELECT p.*, e.nama_lengkap, e.employee_id_number 
            FROM payrolls p
            JOIN employees e ON p.employee_id = e.id
            WHERE p.user_id = ? AND p.periode = ?
            ORDER BY e.nama_lengkap
        ");
        $stmt->bind_param("is", $user_id, $periode);
        $stmt->execute();
        $payrolls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $payrolls]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'generate':
            $bulan = (int)($_POST['bulan'] ?? date('m'));
            $tahun = (int)($_POST['tahun'] ?? date('Y'));
            $periode = "$tahun-$bulan-01";

            // Ambil semua karyawan aktif yang belum ada data payrollnya di periode ini
            $stmt_karyawan = $conn->prepare("
                SELECT id, gaji_pokok FROM employees 
                WHERE user_id = ? AND status = 'Aktif' AND id NOT IN (
                    SELECT employee_id FROM payrolls WHERE user_id = ? AND periode = ?
                )
            ");
            $stmt_karyawan->bind_param("iis", $user_id, $user_id, $periode);
            $stmt_karyawan->execute();
            $karyawan_to_generate = $stmt_karyawan->get_result()->fetch_all(MYSQLI_ASSOC);

            if (empty($karyawan_to_generate)) {
                handle_error('Semua gaji karyawan aktif untuk periode ini sudah dibuat.');
            }

            $conn->begin_transaction();
            try {
                $stmt_insert = $conn->prepare("
                    INSERT INTO payrolls (user_id, employee_id, periode, gaji_pokok, tunjangan, potongan, gaji_bersih, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $tunjangan = 0.00;
                $potongan = 0.00;
                $created_by = $_SESSION['user_id'];
                $generated_count = 0;

                foreach ($karyawan_to_generate as $k) {
                    $gaji_pokok = $k['gaji_pokok'];
                    $gaji_bersih = $gaji_pokok + $tunjangan - $potongan;
                    $stmt_insert->bind_param(
                        "iisddddi",
                        $user_id,
                        $k['id'],
                        $periode,
                        $gaji_pokok,
                        $tunjangan,
                        $potongan,
                        $gaji_bersih,
                        $created_by
                    );
                    $stmt_insert->execute();
                    $generated_count++;
                }

                $conn->commit();
                log_activity($_SESSION['username'], 'Generate Gaji', "Membuat data gaji untuk {$generated_count} karyawan periode {$bulan}/{$tahun}");
                echo json_encode(['status' => 'success', 'message' => "Berhasil membuat data gaji untuk {$generated_count} karyawan."]);

            } catch (Exception $e) {
                $conn->rollback();
                handle_error('Gagal membuat data gaji: ' . $e->getMessage());
            }
            break;

        case 'process_payment':
            $payroll_ids = $_POST['payroll_ids'] ?? [];
            $tanggal_pembayaran = $_POST['tanggal_pembayaran'] ?? null;
            $kas_account_id = (int)($_POST['kas_account_id'] ?? 0);

            if (empty($payroll_ids) || empty($tanggal_pembayaran) || $kas_account_id === 0) {
                handle_error('Data tidak lengkap. Harap pilih karyawan, tanggal pembayaran, dan akun kas.');
            }

            // Ambil akun beban gaji dari settings
            $beban_gaji_account_id = get_setting('payroll_expense_account_id');
            if (!$beban_gaji_account_id) {
                handle_error('Akun Beban Gaji belum diatur di Pengaturan. Silakan hubungi Admin.');
            }

            $conn->begin_transaction();
            try {
                $total_pembayaran = 0;
                $keterangan_jurnal = "Pembayaran Gaji Karyawan periode " . date('F Y', strtotime($payroll_ids[0]['periode'] ?? 'now'));

                // 1. Update status payroll
                $stmt_update = $conn->prepare("UPDATE payrolls SET status_pembayaran = 'Sudah Dibayar', tanggal_pembayaran = ? WHERE id = ? AND user_id = ? AND status_pembayaran = 'Belum Dibayar'");
                
                // 2. Ambil total gaji untuk jurnal
                $ids_placeholder = implode(',', array_fill(0, count($payroll_ids), '?'));
                $stmt_sum = $conn->prepare("SELECT SUM(gaji_bersih) as total FROM payrolls WHERE id IN ($ids_placeholder) AND user_id = ?");
                $types = str_repeat('i', count($payroll_ids)) . 'i';
                $params = array_merge($payroll_ids, [$user_id]);
                $stmt_sum->bind_param($types, ...$params);
                $stmt_sum->execute();
                $total_pembayaran = $stmt_sum->get_result()->fetch_assoc()['total'];

                // 3. Update status
                foreach ($payroll_ids as $pid) {
                    $stmt_update->bind_param("sii", $tanggal_pembayaran, $pid, $user_id);
                    $stmt_update->execute();
                }

                // 4. Buat Jurnal Entry
                $stmt_jurnal = $conn->prepare("INSERT INTO jurnal_entries (user_id, tanggal, keterangan, created_by) VALUES (?, ?, ?, ?)");
                $stmt_jurnal->bind_param("issi", $user_id, $tanggal_pembayaran, $keterangan_jurnal, $_SESSION['user_id']);
                $stmt_jurnal->execute();
                $jurnal_entry_id = $conn->insert_id;

                // 5. Buat entri di General Ledger
                // Debit: Beban Gaji
                $stmt_gl_debit = $conn->prepare("INSERT INTO general_ledger (user_id, tanggal, keterangan, account_id, debit, ref_id, ref_type) VALUES (?, ?, ?, ?, ?, ?, 'jurnal')");
                $stmt_gl_debit->bind_param("issidi", $user_id, $tanggal_pembayaran, $keterangan_jurnal, $beban_gaji_account_id, $total_pembayaran, $jurnal_entry_id);
                $stmt_gl_debit->execute();

                // Kredit: Kas/Bank
                $stmt_gl_kredit = $conn->prepare("INSERT INTO general_ledger (user_id, tanggal, keterangan, account_id, kredit, ref_id, ref_type) VALUES (?, ?, ?, ?, ?, ?, 'jurnal')");
                $stmt_gl_kredit->bind_param("issidi", $user_id, $tanggal_pembayaran, $keterangan_jurnal, $kas_account_id, $total_pembayaran, $jurnal_entry_id);
                $stmt_gl_kredit->execute();

                $conn->commit();
                log_activity($_SESSION['username'], 'Proses Gaji', "Memproses pembayaran gaji untuk " . count($payroll_ids) . " karyawan sejumlah " . number_format($total_pembayaran));
                echo json_encode(['status' => 'success', 'message' => 'Pembayaran gaji berhasil diproses.']);

            } catch (Exception $e) {
                $conn->rollback();
                handle_error('Gagal memproses pembayaran: ' . $e->getMessage());
            }
            break;

        default:
            handle_error('Aksi tidak valid.');
            break;
    }
}
?>