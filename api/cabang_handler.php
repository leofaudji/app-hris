<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Hanya admin yang bisa mengelola cabang
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
    exit;
}

$conn = Database::getInstance()->getConnection();
$user_id = 1; // Data cabang dimiliki oleh tenant utama
$logged_in_user_id = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'get_single') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $conn->prepare("SELECT * FROM branches WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if (!$data) throw new Exception("Cabang tidak ditemukan.");
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default: list
        $result = $conn->query("SELECT * FROM branches WHERE user_id = $user_id ORDER BY nama_cabang ASC");
        echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $nama_cabang = trim($_POST['nama_cabang'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (empty($nama_cabang)) {
            throw new Exception("Nama cabang wajib diisi.");
        }

        // Check for duplicates
        $stmt_check = $conn->prepare("SELECT id FROM branches WHERE nama_cabang = ? AND user_id = ? AND id != ?");
        $stmt_check->bind_param('sii', $nama_cabang, $user_id, $id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            throw new Exception("Nama cabang sudah ada.");
        }
        $stmt_check->close();

        switch ($action) {
            case 'add':
                $stmt = $conn->prepare("INSERT INTO branches (user_id, nama_cabang, alamat, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('issi', $user_id, $nama_cabang, $alamat, $logged_in_user_id);
                $message = 'Cabang berhasil ditambahkan.';
                $log_action = 'Tambah Cabang';
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                $stmt = $conn->prepare("UPDATE branches SET nama_cabang = ?, alamat = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssiii', $nama_cabang, $alamat, $logged_in_user_id, $id, $user_id);
                $message = 'Cabang berhasil diperbarui.';
                $log_action = 'Update Cabang';
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                // TODO: Cek apakah cabang masih digunakan oleh karyawan/user
                $stmt = $conn->prepare("DELETE FROM branches WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                $message = 'Cabang berhasil dihapus.';
                $log_action = 'Hapus Cabang';
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }

        if (!$stmt->execute()) {
            throw new Exception("Operasi database gagal: " . $stmt->error);
        }
        $stmt->close();

        if ($action !== 'delete') {
            log_activity($_SESSION['username'], $log_action, "Cabang '{$nama_cabang}'");
        } else {
            log_activity($_SESSION['username'], $log_action, "Cabang ID {$id}");
        }

        echo json_encode(['status' => 'success', 'message' => $message]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>