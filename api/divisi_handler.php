<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn = Database::getInstance()->getConnection();
$user_id = 1; // Semua user mengakses data yang sama
$logged_in_user_id = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'get_single') {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new Exception("ID Divisi tidak valid.");

            $stmt = $conn->prepare("SELECT id, nama_divisi, deskripsi FROM divisions WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $division = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$division) throw new Exception("Divisi tidak ditemukan.");

            echo json_encode(['status' => 'success', 'data' => $division]);
            exit;
        }

        // Default action: list
        $stmt = $conn->prepare("SELECT id, nama_divisi, deskripsi FROM divisions WHERE user_id = ? ORDER BY nama_divisi ASC");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $divisions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        echo json_encode(['status' => 'success', 'data' => $divisions]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $nama_divisi = trim($_POST['nama_divisi'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        switch ($action) {
            case 'add':
                if (empty($nama_divisi)) throw new Exception("Nama divisi wajib diisi.");

                // Cek duplikasi nama divisi
                $stmt_check = $conn->prepare("SELECT id FROM divisions WHERE nama_divisi = ? AND user_id = ? AND id != ?");
                $stmt_check->bind_param('sii', $nama_divisi, $user_id, $id);
                $stmt_check->execute();
                if ($stmt_check->get_result()->num_rows > 0) {
                    throw new Exception("Nama divisi sudah ada.");
                }
                $stmt_check->close();

                $stmt = $conn->prepare("INSERT INTO divisions (user_id, nama_divisi, deskripsi, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('issi', $user_id, $nama_divisi, $deskripsi, $logged_in_user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menambahkan divisi: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Tambah Divisi', "Divisi '{$nama_divisi}' ditambahkan.");
                echo json_encode(['status' => 'success', 'message' => 'Divisi berhasil ditambahkan.']);
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID Divisi tidak valid untuk diperbarui.");
                if (empty($nama_divisi)) throw new Exception("Nama divisi wajib diisi.");

                // Cek duplikasi nama divisi
                $stmt_check = $conn->prepare("SELECT id FROM divisions WHERE nama_divisi = ? AND user_id = ? AND id != ?");
                $stmt_check->bind_param('sii', $nama_divisi, $user_id, $id);
                $stmt_check->execute();
                if ($stmt_check->get_result()->num_rows > 0) {
                    throw new Exception("Nama divisi sudah ada.");
                }
                $stmt_check->close();

                $stmt = $conn->prepare("UPDATE divisions SET nama_divisi = ?, deskripsi = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssiii', $nama_divisi, $deskripsi, $logged_in_user_id, $id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal memperbarui divisi: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Update Divisi', "Divisi ID {$id} diperbarui.");
                echo json_encode(['status' => 'success', 'message' => 'Divisi berhasil diperbarui.']);
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID Divisi tidak valid untuk dihapus.");

                // Optional: Cek apakah divisi masih digunakan oleh karyawan sebelum menghapus
                // $stmt_check_usage = $conn->prepare("SELECT COUNT(*) as total FROM employees WHERE division_id = ?");
                // $stmt_check_usage->bind_param('i', $id);
                // $stmt_check_usage->execute();
                // if ($stmt_check_usage->get_result()->fetch_assoc()['total'] > 0) {
                //     throw new Exception("Tidak dapat menghapus divisi karena masih digunakan oleh karyawan.");
                // }
                // $stmt_check_usage->close();

                $stmt = $conn->prepare("DELETE FROM divisions WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menghapus divisi: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Hapus Divisi', "Divisi ID {$id} dihapus.");
                echo json_encode(['status' => 'success', 'message' => 'Divisi berhasil dihapus.']);
                break;

            default:
                throw new Exception("Aksi tidak valid.");
        }
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>