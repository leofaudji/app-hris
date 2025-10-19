<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn = Database::getInstance()->getConnection();
$user_id = 1; // Shared data

function handle_error($message) {
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

/**
 * Menghitung PPh 21 berdasarkan penghasilan bruto sebulan dan status PTKP.
 * @param float $penghasilan_bruto_sebulan Penghasilan bruto dalam sebulan.
 * @param string $ptkp_status Status PTKP (e.g., 'TK/0', 'K/1').
 * @return float Jumlah PPh 21 yang harus dibayar dalam sebulan.
 */
function calculate_pph21($penghasilan_bruto_sebulan, $ptkp_status) {
    // Tarif PTKP per tahun (sesuai PMK No. 101/PMK.010/2016)
    $ptkp_rates = [
        'TK/0' => 54000000, 'TK/1' => 58500000, 'TK/2' => 63000000, 'TK/3' => 67500000,
        'K/0'  => 58500000, 'K/1'  => 63000000, 'K/2'  => 67500000, 'K/3'  => 72000000,
    ];

    // 1. Hitung Biaya Jabatan
    $biaya_jabatan_sebulan = $penghasilan_bruto_sebulan * 0.05;
    if ($biaya_jabatan_sebulan > 500000) {
        $biaya_jabatan_sebulan = 500000;
    }
    $biaya_jabatan_setahun = $biaya_jabatan_sebulan * 12;
    if ($biaya_jabatan_setahun > 6000000) {
        $biaya_jabatan_setahun = 6000000;
    }

    // 2. Hitung Penghasilan Neto Setahun
    $penghasilan_bruto_setahun = $penghasilan_bruto_sebulan * 12;
    $penghasilan_neto_setahun = $penghasilan_bruto_setahun - $biaya_jabatan_setahun;

    // 3. Hitung Penghasilan Kena Pajak (PKP)
    $ptkp = $ptkp_rates[$ptkp_status] ?? 54000000; // Default TK/0
    $pkp = $penghasilan_neto_setahun - $ptkp;

    if ($pkp <= 0) {
        return 0.0; // Tidak ada pajak jika PKP negatif atau nol
    }

    // Pembulatan ke bawah ribuan
    $pkp = floor($pkp / 1000) * 1000;

    // 4. Hitung PPh 21 Terutang Setahun (Tarif Progresif UU HPP)
    $pph21_setahun = 0;
    if ($pkp > 5000000000) { $pph21_setahun += ($pkp - 5000000000) * 0.35; $pkp = 5000000000; }
    if ($pkp > 500000000)  { $pph21_setahun += ($pkp - 500000000)  * 0.30; $pkp = 500000000; }
    if ($pkp > 250000000)  { $pph21_setahun += ($pkp - 250000000)  * 0.25; $pkp = 250000000; }
    if ($pkp > 60000000)   { $pph21_setahun += ($pkp - 60000000)   * 0.15; $pkp = 60000000; }
    if ($pkp > 0)          { $pph21_setahun += $pkp * 0.05; }

    // 5. Hitung PPh 21 Sebulan
    $pph21_sebulan = $pph21_setahun / 12;

    return $pph21_sebulan;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'get_open_periods') {
        $result = $conn->query("SELECT id, nama_periode FROM payroll_periods WHERE user_id = $user_id AND status = 'Open' ORDER BY tanggal_mulai DESC");
        $periods = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $periods]);
        exit;
    }

    if ($action === 'list') { // Default action
        $period_id = (int)($_GET['period_id'] ?? 0);
        $branch_id_filter = (int)($_GET['branch_id'] ?? 0);

        if ($period_id === 0) {
            echo json_encode(['status' => 'success', 'data' => []]); // Return empty if no period selected
            exit;
        }

        $where_clauses = ['p.user_id = ?', 'p.period_id = ?'];
        $params = ['ii', $user_id, $period_id];

        if ($branch_id_filter > 0) {
            $where_clauses[] = 'e.branch_id = ?';
            $params[0] .= 'i';
            $params[] = $branch_id_filter;
        }

        $stmt = $conn->prepare("
            SELECT p.*, e.nama_lengkap, e.employee_id_number 
            FROM payrolls p
            JOIN employees e ON p.employee_id = e.id
            WHERE " . implode(' AND ', $where_clauses) . "
            ORDER BY e.nama_lengkap
        ");
        $stmt->bind_param($params[0], ...array_slice($params, 1));
        $stmt->execute();
        $payrolls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $payrolls]);
    }

    if ($action === 'get_payroll_details') {
        $payroll_id = (int)($_GET['id'] ?? 0);
        if ($payroll_id === 0) handle_error('ID Payroll tidak valid.');

        // Get Header Info
        $stmt_header = $conn->prepare("
            SELECT p.*, e.nama_lengkap, e.employee_id_number, pp.nama_periode
            FROM payrolls p
            JOIN employees e ON p.employee_id = e.id
            JOIN payroll_periods pp ON p.period_id = pp.id
            WHERE p.id = ? AND p.user_id = ?
        ");
        $stmt_header->bind_param('ii', $payroll_id, $user_id);
        $stmt_header->execute();
        $header = $stmt_header->get_result()->fetch_assoc();

        // Get Details
        $stmt_details = $conn->prepare("SELECT * FROM payroll_details WHERE payroll_id = ? ORDER BY jenis, nama_komponen");
        $stmt_details->bind_param('i', $payroll_id);
        $stmt_details->execute();
        $details = $stmt_details->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['status' => 'success', 'data' => ['header' => $header, 'details' => $details]]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'generate':
            $period_id = (int)($_POST['period_id'] ?? 0);
            $branch_id_filter = (int)($_POST['branch_id'] ?? 0);

            if ($period_id === 0) {
                handle_error('Periode Gaji belum dipilih.');
            }

            $where_karyawan = "e.user_id = ? AND e.status = 'Aktif' AND e.id NOT IN (SELECT employee_id FROM payrolls WHERE user_id = ? AND period_id = ?)";
            $params_karyawan = ['iii', $user_id, $user_id, $period_id];

            if ($branch_id_filter > 0) {
                $where_karyawan .= " AND e.branch_id = ?";
                $params_karyawan[0] .= 'i';
                $params_karyawan[] = $branch_id_filter;
            }

            // Ambil semua karyawan aktif yang belum ada data payrollnya di periode ini
            $stmt_karyawan = $conn->prepare("
                SELECT e.id, e.gaji_pokok, e.ptkp_status, sg.id as salary_grade_id
                FROM employees e 
                LEFT JOIN salary_grades sg ON e.salary_grade_id = sg.id AND e.user_id = sg.user_id
                WHERE $where_karyawan
            ");
            $stmt_karyawan->bind_param($params_karyawan[0], ...array_slice($params_karyawan, 1));
            $stmt_karyawan->execute();
            $karyawan_to_generate = $stmt_karyawan->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_karyawan->close();

            if (empty($karyawan_to_generate)) {
                handle_error('Semua gaji karyawan aktif untuk periode ini sudah dibuat.');
            }

            $conn->begin_transaction();
            try {
                $stmt_insert = $conn->prepare("
                    INSERT INTO payrolls (user_id, employee_id, period_id, gaji_pokok, tunjangan, potongan, gaji_bersih, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt_insert_detail = $conn->prepare("
                    INSERT INTO payroll_details (payroll_id, component_id, nama_komponen, jenis, jumlah)
                    VALUES (?, ?, ?, ?, ?)
                ");


                // Pre-fetch all salary configurations by grade
                $grade_configs_result = $conn->query("
                    SELECT sc.salary_grade_id, scd.component_id, scd.jumlah, scomp.jenis, scomp.is_taxable, scomp.tipe_pembayaran
                    FROM salary_configuration_details scd
                    JOIN salary_configurations sc ON scd.configuration_id = sc.id
                    JOIN salary_components scomp ON scd.component_id = scomp.id
                ");
                $all_grade_configs = [];
                while ($row = $grade_configs_result->fetch_assoc()) {
                    $all_grade_configs[$row['salary_grade_id']][$row['component_id']] = ['id' => $row['component_id'], 'nama' => '', 'jumlah' => $row['jumlah'], 'jenis' => $row['jenis'], 'is_taxable' => $row['is_taxable'], 'tipe' => $row['tipe_pembayaran']];
                }

                // Pre-fetch all employee overrides
                $override_configs_result = $conn->query("
                    SELECT eso.employee_id, eso.component_id, eso.jumlah, sc.jenis, sc.is_taxable, sc.tipe_pembayaran
                    FROM employee_salary_overrides eso
                    JOIN salary_components sc ON eso.component_id = sc.id
                ");
                $all_overrides = [];
                while ($row = $override_configs_result->fetch_assoc()) {
                    $all_overrides[$row['employee_id']][$row['component_id']] = ['id' => $row['component_id'], 'nama' => $row['nama_komponen'], 'jumlah' => $row['jumlah'], 'jenis' => $row['jenis'], 'is_taxable' => $row['is_taxable'], 'tipe' => $row['tipe_pembayaran']];
                }

                $created_by = $_SESSION['user_id']; // Gunakan ID user yang login
                $generated_count = 0;

                foreach ($karyawan_to_generate as $k) {
                    $employee_id = $k['id'];
                    $gaji_pokok = $k['gaji_pokok'];
                    $final_components = [];

                    // Pre-fetch component names
                    $all_components_result = $conn->query("SELECT id, nama_komponen FROM salary_components");
                    $component_names = [];
                    while($row = $all_components_result->fetch_assoc()) {
                        $component_names[$row['id']] = $row['nama_komponen'];
                    }


                    // 1. Apply grade configuration
                    if ($k['salary_grade_id'] && isset($all_grade_configs[$k['salary_grade_id']])) {
                        $final_components = $all_grade_configs[$k['salary_grade_id']];
                    }

                    // 2. Apply employee overrides (merge and overwrite)
                    if (isset($all_overrides[$employee_id])) {
                        $final_components = array_merge($final_components, $all_overrides[$employee_id]);
                    }

                    // 3. Hitung total tunjangan, potongan, dan penghasilan bruto untuk PPh 21
                    $tunjangan = 0.0;
                    $potongan = 0.0;
                    $penghasilan_bruto_pph21 = $gaji_pokok;

                    // Hitung hari kerja aktual dari tabel absensi
                    $stmt_days = $conn->prepare("
                        SELECT COUNT(a.id) as total 
                        FROM attendances a
                        JOIN attendance_statuses s ON a.status = s.status_code AND s.user_id = ?
                        WHERE a.employee_id = ? 
                        AND s.is_present = 1
                        AND a.tanggal BETWEEN (SELECT tanggal_mulai FROM payroll_periods WHERE id = ?) AND (SELECT tanggal_akhir FROM payroll_periods WHERE id = ?)
                    ");
                    $stmt_days->bind_param('iiii', $user_id, $employee_id, $period_id, $period_id);
                    $stmt_days->execute();
                    $result_days = $stmt_days->get_result()->fetch_assoc();
                    $hari_kerja_sebulan = (int)($result_days['total'] ?? 0);
                    $stmt_days->close();

                    foreach ($final_components as $comp_id => $comp) {
                        $jumlah_komponen = (float)$comp['jumlah'];
                        if ($comp['tipe'] === 'Harian') {
                            $jumlah_komponen *= $hari_kerja_sebulan;
                        }

                        if ($comp['jenis'] === 'Tunjangan') {
                            $tunjangan += $jumlah_komponen;
                            if ($comp['is_taxable']) {
                                $penghasilan_bruto_pph21 += $jumlah_komponen;
                            }
                        } else {
                            $potongan += $jumlah_komponen;
                        }
                        // Simpan detail untuk dimasukkan ke DB nanti
                        $payroll_details_to_insert[] = [
                            'component_id' => $comp_id, 'nama_komponen' => $component_names[$comp_id] ?? 'N/A', 'jenis' => $comp['jenis'], 'jumlah' => $jumlah_komponen
                        ];
                    }

                    // 4. Hitung PPh 21
                    $pph21_sebulan = calculate_pph21($penghasilan_bruto_pph21, $k['ptkp_status']);
                    $potongan += $pph21_sebulan; // Tambahkan PPh 21 ke total potongan

                    // 5. Hitung Gaji Bersih
                    $gaji_bersih = $gaji_pokok + $tunjangan - $potongan;
                    $stmt_insert->bind_param("iiisdddi", $user_id, $employee_id, $period_id, $gaji_pokok, $tunjangan, $potongan, $gaji_bersih, $created_by);
                    $stmt_insert->execute();
                    $payroll_id = $stmt_insert->insert_id;

                    // 6. Insert payroll details
                    foreach ($payroll_details_to_insert as $detail) {
                        $stmt_insert_detail->bind_param('isssd', $payroll_id, $detail['component_id'], $detail['nama_komponen'], $detail['jenis'], $detail['jumlah']);
                        $stmt_insert_detail->execute();
                    }
                    // Insert PPh 21 as a detail if it's more than 0
                    if ($pph21_sebulan > 0) {
                        $pph21_comp_id = null; // PPh 21 is a calculated component, no ID
                        $pph21_nama_komponen = 'Pajak Penghasilan (PPh 21)';
                        $pph21_jenis = 'Pajak';
                        $stmt_insert_detail->bind_param('isssd', $payroll_id, $pph21_comp_id, $pph21_nama_komponen, $pph21_jenis, $pph21_sebulan);
                        $stmt_insert_detail->execute();
                    }

                    $generated_count++;
                }
                $stmt_insert->close();

                $conn->commit();
                $period_name = $conn->query("SELECT nama_periode FROM payroll_periods WHERE id = $period_id")->fetch_assoc()['nama_periode'];
                log_activity($_SESSION['username'], 'Generate Gaji', "Membuat data gaji untuk {$generated_count} karyawan periode '{$period_name}'");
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

            // Ambil nama periode untuk keterangan jurnal
            $stmt_period = $conn->prepare("SELECT pp.nama_periode FROM payrolls p JOIN payroll_periods pp ON p.period_id = pp.id WHERE p.id = ?");
            $stmt_period->bind_param("i", $payroll_ids[0]);
            $stmt_period->execute();
            $period_name = $stmt_period->get_result()->fetch_assoc()['nama_periode'] ?? 'periode ini';
            $stmt_period->close();

            $conn->begin_transaction();
            try {
                $total_pembayaran = 0;
                $keterangan_jurnal = "Pembayaran Gaji Karyawan periode {$period_name}";

                // 1. Update status payroll
                $stmt_update = $conn->prepare("UPDATE payrolls SET status_pembayaran = 'Sudah Dibayar', tanggal_pembayaran = ?, updated_by = ? WHERE id = ? AND user_id = ? AND status_pembayaran = 'Belum Dibayar'");
                
                // 2. Ambil total gaji untuk jurnal
                $ids_placeholder = implode(',', array_fill(0, count($payroll_ids), '?'));
                $stmt_sum = $conn->prepare("SELECT SUM(gaji_bersih) as total FROM payrolls WHERE id IN ($ids_placeholder) AND user_id = ?");
                $types = str_repeat('i', count($payroll_ids)) . 'i';
                $params = array_merge($payroll_ids, [$user_id]);
                $stmt_sum->bind_param($types, ...$params);
                $stmt_sum->execute();
                $total_pembayaran = $stmt_sum->get_result()->fetch_assoc()['total'];

                // 3. Update status dan simpan ID jurnal
                $logged_in_user_id = $_SESSION['user_id'];
                foreach ($payroll_ids as $pid) {
                    $stmt_update->bind_param("siii", $tanggal_pembayaran, $logged_in_user_id, $pid, $user_id);
                    $stmt_update->execute();
                }
                $stmt_update->close();

                // 4. Buat Jurnal Entry
                $stmt_jurnal = $conn->prepare("INSERT INTO jurnal_entries (user_id, tanggal, keterangan, created_by) VALUES (?, ?, ?, ?)");
                $stmt_jurnal->bind_param("issi", $user_id, $tanggal_pembayaran, $keterangan_jurnal, $_SESSION['user_id']);
                $stmt_jurnal->execute();
                $jurnal_entry_id = $conn->insert_id;

                // 5. Buat detail jurnal
                $stmt_detail = $conn->prepare("INSERT INTO jurnal_details (jurnal_entry_id, account_id, debit, kredit) VALUES (?, ?, ?, ?)");
                // Debit: Beban Gaji
                $debit_val = $total_pembayaran; $kredit_val = 0.00;
                $stmt_detail->bind_param("iidd", $jurnal_entry_id, $beban_gaji_account_id, $debit_val, $kredit_val);
                $stmt_detail->execute();
                // Kredit: Kas/Bank
                $debit_val = 0.00; $kredit_val = $total_pembayaran;
                $stmt_detail->bind_param("iidd", $jurnal_entry_id, $kas_account_id, $debit_val, $kredit_val);
                $stmt_detail->execute();
                $stmt_detail->close();

                // 6. Update ID jurnal di payrolls
                $stmt_update_jurnal_id = $conn->prepare("UPDATE payrolls SET jurnal_entry_id = ? WHERE id IN ($ids_placeholder)");
                $types_update = 'i' . str_repeat('i', count($payroll_ids));
                $params_update = array_merge([$jurnal_entry_id], $payroll_ids);
                $stmt_update_jurnal_id->bind_param($types_update, ...$params_update);
                $stmt_update_jurnal_id->execute();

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