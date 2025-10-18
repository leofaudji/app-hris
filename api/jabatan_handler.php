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
            if ($id <= 0) throw new Exception("ID Jabatan tidak valid.");

            $stmt = $conn->prepare("SELECT id, nama_jabatan, deskripsi, division_id FROM positions WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $position = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$position) throw new Exception("Jabatan tidak ditemukan.");

            echo json_encode(['status' => 'success', 'data' => $position]);
            exit;
        }

        // Default action: list
        $stmt = $conn->prepare("
            SELECT p.id, p.nama_jabatan, p.deskripsi, d.nama_divisi 
            FROM positions p
            LEFT JOIN divisions d ON p.division_id = d.id
            WHERE p.user_id = ? 
            ORDER BY p.nama_jabatan ASC
        ");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $positions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        echo json_encode(['status' => 'success', 'data' => $positions]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        $nama_jabatan = trim($_POST['nama_jabatan'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $division_id = !empty($_POST['division_id']) ? (int)$_POST['division_id'] : null;

        switch ($action) {
            case 'add':
                if (empty($nama_jabatan)) throw new Exception("Nama jabatan wajib diisi.");

                // Cek duplikasi nama jabatan
                $stmt_check = $conn->prepare("SELECT id FROM positions WHERE nama_jabatan = ? AND user_id = ? AND id != ?");
                $stmt_check->bind_param('sii', $nama_jabatan, $user_id, $id);
                $stmt_check->execute();
                if ($stmt_check->get_result()->num_rows > 0) {
                    throw new Exception("Nama jabatan sudah ada.");
                }
                $stmt_check->close();

                $stmt = $conn->prepare("INSERT INTO positions (user_id, nama_jabatan, deskripsi, division_id, created_by) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('issii', $user_id, $nama_jabatan, $deskripsi, $division_id, $logged_in_user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menambahkan jabatan: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Tambah Jabatan', "Jabatan '{$nama_jabatan}' ditambahkan.");
                echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil ditambahkan.']);
                break;

            case 'update':
                if ($id <= 0) throw new Exception("ID Jabatan tidak valid untuk diperbarui.");
                if (empty($nama_jabatan)) throw new Exception("Nama jabatan wajib diisi.");

                // Cek duplikasi nama jabatan
                $stmt_check = $conn->prepare("SELECT id FROM positions WHERE nama_jabatan = ? AND user_id = ? AND id != ?");
                $stmt_check->bind_param('sii', $nama_jabatan, $user_id, $id);
                $stmt_check->execute();
                if ($stmt_check->get_result()->num_rows > 0) {
                    throw new Exception("Nama jabatan sudah ada.");
                }
                $stmt_check->close();

                $stmt = $conn->prepare("UPDATE positions SET nama_jabatan = ?, deskripsi = ?, division_id = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssiiii', $nama_jabatan, $deskripsi, $division_id, $logged_in_user_id, $id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal memperbarui jabatan: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Update Jabatan', "Jabatan ID {$id} diperbarui.");
                echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil diperbarui.']);
                break;

            case 'delete':
                if ($id <= 0) throw new Exception("ID Jabatan tidak valid untuk dihapus.");

                // Optional: Cek apakah jabatan masih digunakan oleh karyawan sebelum menghapus
                // $stmt_check_usage = $conn->prepare("SELECT COUNT(*) as total FROM employees WHERE position_id = ?");
                // $stmt_check_usage->bind_param('i', $id);
                // $stmt_check_usage->execute();
                // if ($stmt_check_usage->get_result()->fetch_assoc()['total'] > 0) {
                //     throw new Exception("Tidak dapat menghapus jabatan karena masih digunakan oleh karyawan.");
                // }
                // $stmt_check_usage->close();

                $stmt = $conn->prepare("DELETE FROM positions WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ii', $id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menghapus jabatan: " . $stmt->error);
                }
                $stmt->close();
                log_activity($_SESSION['username'], 'Hapus Jabatan', "Jabatan ID {$id} dihapus.");
                echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil dihapus.']);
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