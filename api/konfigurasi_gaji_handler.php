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
$logged_in_user_id = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'get_all_data') {
            // Ambil semua golongan gaji
            $grades_result = $conn->query("SELECT id, nama_golongan FROM salary_grades WHERE user_id = $user_id ORDER BY nama_golongan");
            $grades = $grades_result->fetch_all(MYSQLI_ASSOC);

            // Ambil semua komponen gaji
            $components_result = $conn->query("SELECT id, nama_komponen, jenis FROM salary_components WHERE user_id = $user_id ORDER BY jenis, nama_komponen");
            $components = $components_result->fetch_all(MYSQLI_ASSOC);

            // Ambil semua karyawan aktif
            $employees_result = $conn->query("SELECT id, nama_lengkap, employee_id_number FROM employees WHERE user_id = $user_id AND status = 'Aktif' ORDER BY nama_lengkap");
            $employees = $employees_result->fetch_all(MYSQLI_ASSOC);

            echo json_encode(['status' => 'success', 'data' => ['grades' => $grades, 'components' => $components, 'employees' => $employees]]);
            exit;
        }

        if ($action === 'get_configuration') {
            $grade_id = (int)($_GET['grade_id'] ?? 0);
            if ($grade_id <= 0) throw new Exception("ID Golongan Gaji tidak valid.");

            $stmt = $conn->prepare("
                SELECT scd.component_id, scd.jumlah 
                FROM salary_configuration_details scd
                JOIN salary_configurations sc ON scd.configuration_id = sc.id
                WHERE sc.salary_grade_id = ?
            ");
            $stmt->bind_param('i', $grade_id);
            $stmt->execute();
            $config_details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            // Format menjadi [component_id => jumlah]
            $formatted_config = [];
            foreach ($config_details as $detail) {
                $formatted_config[$detail['component_id']] = $detail['jumlah'];
            }

            echo json_encode(['status' => 'success', 'data' => $formatted_config]);
            exit;
        }
        if ($action === 'get_employee_configuration') {
            $employee_id = (int)($_GET['employee_id'] ?? 0);
            if ($employee_id <= 0) throw new Exception("ID Karyawan tidak valid.");

            // Ambil konfigurasi dari golongan karyawan sebagai dasar
            $stmt_grade = $conn->prepare("
                SELECT scd.component_id, scd.jumlah 
                FROM salary_configuration_details scd
                JOIN salary_configurations sc ON scd.configuration_id = sc.id
                JOIN employees e ON sc.salary_grade_id = e.salary_grade_id
                WHERE e.id = ?
            ");
            $stmt_grade->bind_param('i', $employee_id);
            $stmt_grade->execute();
            $grade_config_details = $stmt_grade->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_grade->close();

            // Ambil override dari karyawan
            $stmt_override = $conn->prepare("SELECT component_id, jumlah FROM employee_salary_overrides WHERE employee_id = ?");
            $stmt_override->bind_param('i', $employee_id);
            $stmt_override->execute();
            $override_details = $stmt_override->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_override->close();

            echo json_encode(['status' => 'success', 'data' => ['grade_config' => $grade_config_details, 'overrides' => $override_details]]);
            exit;
        }

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $grade_id = (int)($_POST['salary_grade_id'] ?? null);
        $employee_id = (int)($_POST['employee_id'] ?? null);
        $components = $_POST['components'] ?? [];

        if ($grade_id) { // Menyimpan konfigurasi per golongan
            $conn->begin_transaction();

            // 1. Cari atau buat header konfigurasi untuk golongan ini
            $stmt_header = $conn->prepare("SELECT id FROM salary_configurations WHERE salary_grade_id = ?");
            $stmt_header->bind_param('i', $grade_id);
            $stmt_header->execute();
            $config = $stmt_header->get_result()->fetch_assoc();
            $stmt_header->close();

            if ($config) {
                $config_id = $config['id'];
                // Hapus detail lama
                $conn->query("DELETE FROM salary_configuration_details WHERE configuration_id = $config_id");
            } else {
                // Buat header baru
                $conn->query("INSERT INTO salary_configurations (user_id, salary_grade_id, created_by) VALUES ($user_id, $grade_id, $logged_in_user_id)");
                $config_id = $conn->insert_id;
            }

            // 2. Masukkan detail baru
            if (!empty($components)) {
                $stmt_detail = $conn->prepare("INSERT INTO salary_configuration_details (configuration_id, component_id, jumlah) VALUES (?, ?, ?)");
                foreach ($components as $component_id => $jumlah) {
                    $stmt_detail->bind_param('iid', $config_id, $component_id, $jumlah);
                    $stmt_detail->execute();
                }
                $stmt_detail->close();
            }

            $conn->commit();
            log_activity($_SESSION['username'], 'Update Konfigurasi Gaji', "Konfigurasi untuk Golongan Gaji ID {$grade_id} diperbarui.");
            echo json_encode(['status' => 'success', 'message' => 'Konfigurasi gaji berhasil disimpan.']);

        } elseif ($employee_id) { // Menyimpan konfigurasi per karyawan
            $conn->begin_transaction();

            // 1. Hapus semua override lama untuk karyawan ini
            $stmt_delete = $conn->prepare("DELETE FROM employee_salary_overrides WHERE employee_id = ?");
            $stmt_delete->bind_param('i', $employee_id);
            $stmt_delete->execute();
            $stmt_delete->close();

            // 2. Masukkan override baru
            if (!empty($components)) {
                $stmt_insert = $conn->prepare("INSERT INTO employee_salary_overrides (employee_id, component_id, jumlah, created_by) VALUES (?, ?, ?, ?)");
                foreach ($components as $component_id => $jumlah) {
                    $stmt_insert->bind_param('iidi', $employee_id, $component_id, $jumlah, $logged_in_user_id);
                    $stmt_insert->execute();
                }
                $stmt_insert->close();
            }

            $conn->commit();
            log_activity($_SESSION['username'], 'Update Gaji Karyawan', "Penyesuaian gaji untuk Karyawan ID {$employee_id} disimpan.");
            echo json_encode(['status' => 'success', 'message' => 'Penyesuaian gaji karyawan berhasil disimpan.']);
        } else {
            throw new Exception("Target konfigurasi (Golongan atau Karyawan) tidak ditemukan.");
        }
    }
} catch (Exception $e) {
    if (isset($conn) && $conn->in_transaction) $conn->rollback();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>