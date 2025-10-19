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
        $action = $_GET['action'] ?? 'list';

        if ($action === 'get_single') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $conn->prepare("SELECT * FROM salary_components WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if (!$data) throw new Exception("Komponen Gaji tidak ditemukan.");
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default: list
        $result = $conn->query("SELECT * FROM salary_components WHERE user_id = $user_id ORDER BY jenis, nama_komponen ASC");
        echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $nama_komponen = trim($_POST['nama_komponen'] ?? '');
        $jenis = trim($_POST['jenis'] ?? '');
        $is_taxable = isset($_POST['is_taxable']) ? 1 : 0;
        $tipe_pembayaran = trim($_POST['tipe_pembayaran'] ?? 'Bulanan');

        if (empty($nama_komponen) || !in_array($jenis, ['Tunjangan', 'Potongan']) || !in_array($tipe_pembayaran, ['Bulanan', 'Harian'])) {
            throw new Exception("Data tidak lengkap atau tidak valid.");
        }

        // Check for duplicates
        $stmt_check = $conn->prepare("SELECT id FROM salary_components WHERE nama_komponen = ? AND user_id = ? AND id != ?");
        $stmt_check->bind_param('sii', $nama_komponen, $user_id, $id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            throw new Exception("Nama komponen gaji sudah ada.");
        }
        $stmt_check->close();

        switch ($action) {
            case 'add':
                $stmt = $conn->prepare("INSERT INTO salary_components (user_id, nama_komponen, jenis, is_taxable, tipe_pembayaran, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('issisi', $user_id, $nama_komponen, $jenis, $is_taxable, $tipe_pembayaran, $logged_in_user_id);
                $message = 'Komponen gaji berhasil ditambahkan.';
                $log_action = 'Tambah Komponen Gaji';
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                $stmt = $conn->prepare("UPDATE salary_components SET nama_komponen = ?, jenis = ?, is_taxable = ?, tipe_pembayaran = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssisiii', $nama_komponen, $jenis, $is_taxable, $tipe_pembayaran, $logged_in_user_id, $id, $user_id);
                $message = 'Komponen gaji berhasil diperbarui.';
                $log_action = 'Update Komponen Gaji';
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                // Optional: Check if the component is being used in salary_configurations
                $stmt_check_usage = $conn->prepare("SELECT COUNT(*) as total FROM salary_configuration_details WHERE component_id = ?");
                $stmt_check_usage->bind_param('i', $id);
                $stmt_check_usage->execute();
                if ($stmt_check_usage->get_result()->fetch_assoc()['total'] > 0) {
                    throw new Exception("Tidak dapat menghapus, komponen ini sedang digunakan dalam Konfigurasi Gaji.");
                }
                $stmt_check_usage->close();

                $stmt = $conn->prepare("DELETE FROM salary_components WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                $message = 'Komponen gaji berhasil dihapus.';
                $log_action = 'Hapus Komponen Gaji';
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }

        if (!$stmt->execute()) {
            throw new Exception("Operasi database gagal: " . $stmt->error);
        }
        $stmt->close();

        if ($action !== 'delete') {
            log_activity($_SESSION['username'], $log_action, "Komponen Gaji '{$nama_komponen}'");
        } else {
            log_activity($_SESSION['username'], $log_action, "Komponen Gaji ID {$id}");
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>