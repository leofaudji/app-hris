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
            $stmt = $conn->prepare("SELECT * FROM salary_grades WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if (!$data) throw new Exception("Golongan Gaji tidak ditemukan.");
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default: list
        $result = $conn->query("SELECT * FROM salary_grades WHERE user_id = $user_id ORDER BY nama_golongan ASC");
        echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $nama_golongan = trim($_POST['nama_golongan'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (empty($nama_golongan)) {
            throw new Exception("Nama golongan wajib diisi.");
        }

        // Check for duplicates
        $stmt_check = $conn->prepare("SELECT id FROM salary_grades WHERE nama_golongan = ? AND user_id = ? AND id != ?");
        $stmt_check->bind_param('sii', $nama_golongan, $user_id, $id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            throw new Exception("Nama golongan gaji sudah ada.");
        }
        $stmt_check->close();

        switch ($action) {
            case 'add':
                $stmt = $conn->prepare("INSERT INTO salary_grades (user_id, nama_golongan, deskripsi, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('issi', $user_id, $nama_golongan, $deskripsi, $logged_in_user_id);
                $message = 'Golongan gaji berhasil ditambahkan.';
                $log_action = 'Tambah Golongan Gaji';
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                $stmt = $conn->prepare("UPDATE salary_grades SET nama_golongan = ?, deskripsi = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssiii', $nama_golongan, $deskripsi, $logged_in_user_id, $id, $user_id);
                $message = 'Golongan gaji berhasil diperbarui.';
                $log_action = 'Update Golongan Gaji';
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                // Optional: Check if the grade is being used in salary_configurations
                $stmt_check_usage = $conn->prepare("SELECT COUNT(*) as total FROM salary_configurations WHERE salary_grade_id = ?");
                $stmt_check_usage->bind_param('i', $id);
                $stmt_check_usage->execute();
                if ($stmt_check_usage->get_result()->fetch_assoc()['total'] > 0) {
                    throw new Exception("Tidak dapat menghapus, golongan gaji ini sedang digunakan dalam Konfigurasi Gaji.");
                }
                $stmt_check_usage->close();

                $stmt = $conn->prepare("DELETE FROM salary_grades WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                $message = 'Golongan gaji berhasil dihapus.';
                $log_action = 'Hapus Golongan Gaji';
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }

        if (!$stmt->execute()) {
            throw new Exception("Operasi database gagal: " . $stmt->error);
        }
        $stmt->close();

        if ($action !== 'delete') {
            log_activity($_SESSION['username'], $log_action, "Golongan Gaji '{$nama_golongan}'");
        } else {
            log_activity($_SESSION['username'], $log_action, "Golongan Gaji ID {$id}");
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>