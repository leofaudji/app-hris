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
            $stmt = $conn->prepare("SELECT * FROM attendance_statuses WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if (!$data) throw new Exception("Status Absensi tidak ditemukan.");
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default: list
        $result = $conn->query("SELECT * FROM attendance_statuses WHERE user_id = $user_id ORDER BY status_name ASC");
        echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $status_name = trim($_POST['status_name'] ?? '');
        $status_code = trim($_POST['status_code'] ?? '');
        $color = trim($_POST['color'] ?? '#868e96');
        $is_present = isset($_POST['is_present']) ? 1 : 0;

        if (empty($status_name) || empty($status_code)) {
            throw new Exception("Nama Status dan Kode wajib diisi.");
        }

        // Check for duplicates
        $stmt_check = $conn->prepare("SELECT id FROM attendance_statuses WHERE status_code = ? AND user_id = ? AND id != ?");
        $stmt_check->bind_param('sii', $status_code, $user_id, $id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            throw new Exception("Kode status sudah digunakan.");
        }
        $stmt_check->close();

        switch ($action) {
            case 'add':
                $stmt = $conn->prepare("INSERT INTO attendance_statuses (user_id, status_name, status_code, color, is_present, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('isssii', $user_id, $status_name, $status_code, $color, $is_present, $logged_in_user_id);
                $message = 'Status absensi berhasil ditambahkan.';
                $log_action = 'Tambah Status Absensi';
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                $stmt = $conn->prepare("UPDATE attendance_statuses SET status_name = ?, status_code = ?, color = ?, is_present = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('sssiisi', $status_name, $status_code, $color, $is_present, $logged_in_user_id, $id, $user_id);
                $message = 'Status absensi berhasil diperbarui.';
                $log_action = 'Update Status Absensi';
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                // TODO: Cek apakah status masih digunakan di tabel attendances
                $stmt = $conn->prepare("DELETE FROM attendance_statuses WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                $message = 'Status absensi berhasil dihapus.';
                $log_action = 'Hapus Status Absensi';
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }

        if (!$stmt->execute()) {
            throw new Exception("Operasi database gagal: " . $stmt->error);
        }
        $stmt->close();

        if ($action !== 'delete') {
            log_activity($_SESSION['username'], $log_action, "Status '{$status_name}'");
        } else {
            log_activity($_SESSION['username'], $log_action, "Status Absensi ID {$id}");
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>