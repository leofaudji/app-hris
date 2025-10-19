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
            $stmt = $conn->prepare("SELECT * FROM payroll_periods WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if (!$data) throw new Exception("Periode Gaji tidak ditemukan.");
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default: list
        $result = $conn->query("SELECT * FROM payroll_periods WHERE user_id = $user_id ORDER BY tanggal_mulai DESC");
        echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);

        switch ($action) {
            case 'add':
            case 'update':
                $nama_periode = trim($_POST['nama_periode'] ?? '');
                $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
                $tanggal_akhir = $_POST['tanggal_akhir'] ?? '';

                if (empty($nama_periode) || empty($tanggal_mulai) || empty($tanggal_akhir)) {
                    throw new Exception("Semua field wajib diisi.");
                }

                // Check for duplicates
                $stmt_check = $conn->prepare("SELECT id FROM payroll_periods WHERE nama_periode = ? AND user_id = ? AND id != ?");
                $stmt_check->bind_param('sii', $nama_periode, $user_id, $id);
                $stmt_check->execute();
                if ($stmt_check->get_result()->num_rows > 0) {
                    throw new Exception("Nama periode sudah ada.");
                }
                $stmt_check->close();

                if ($action === 'add') {
                    $stmt = $conn->prepare("INSERT INTO payroll_periods (user_id, nama_periode, tanggal_mulai, tanggal_akhir, created_by) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param('isssi', $user_id, $nama_periode, $tanggal_mulai, $tanggal_akhir, $logged_in_user_id);
                    $message = 'Periode gaji berhasil ditambahkan.';
                    $log_action = 'Tambah Periode Gaji';
                } else {
                    $stmt = $conn->prepare("UPDATE payroll_periods SET nama_periode = ?, tanggal_mulai = ?, tanggal_akhir = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                    $stmt->bind_param('sssiii', $nama_periode, $tanggal_mulai, $tanggal_akhir, $logged_in_user_id, $id, $user_id);
                    $message = 'Periode gaji berhasil diperbarui.';
                    $log_action = 'Update Periode Gaji';
                }
                log_activity($_SESSION['username'], $log_action, "Periode '{$nama_periode}'");
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                // Optional: Check if the period is being used in payrolls
                // $stmt_check_usage = $conn->prepare("SELECT COUNT(*) as total FROM payrolls WHERE period_id = ?");
                // $stmt_check_usage->bind_param('i', $id); ...

                $stmt = $conn->prepare("DELETE FROM payroll_periods WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                $message = 'Periode gaji berhasil dihapus.';
                log_activity($_SESSION['username'], 'Hapus Periode Gaji', "Periode ID {$id}");
                break;

            case 'toggle_status':
                if ($id <= 0) throw new Exception("ID tidak valid.");
                $new_status = $_POST['status'] === 'Open' ? 'Closed' : 'Open';
                $stmt = $conn->prepare("UPDATE payroll_periods SET status = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('siii', $new_status, $logged_in_user_id, $id, $user_id);
                $message = "Status periode berhasil diubah menjadi '{$new_status}'.";
                log_activity($_SESSION['username'], 'Ubah Status Periode', "Periode ID {$id} diubah ke {$new_status}");
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }

        if (!$stmt->execute()) {
            throw new Exception("Operasi database gagal: " . $stmt->error);
        }
        $stmt->close();

        echo json_encode(['status' => 'success', 'message' => $message]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>