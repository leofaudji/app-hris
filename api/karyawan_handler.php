<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

function handle_error($message) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';

    if ($action === 'get_hr_options') {
        $stmt_div = $conn->prepare("SELECT id, nama_divisi FROM divisions WHERE user_id = ? ORDER BY nama_divisi");
        $stmt_div->bind_param("i", $user_id);
        $stmt_div->execute();
        $divisions = $stmt_div->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt_pos = $conn->prepare("SELECT id, nama_jabatan, division_id FROM positions WHERE user_id = ? ORDER BY nama_jabatan");
        $stmt_pos->bind_param("i", $user_id);
        $stmt_pos->execute();
        $positions = $stmt_pos->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['status' => 'success', 'data' => ['divisions' => $divisions, 'positions' => $positions]]);
        exit;
    }

    if ($action === 'list') {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where_clause = "WHERE user_id = ?";
        $params = [$user_id];
        $types = "i";

        if (!empty($search)) {
            $where_clause .= " AND (nama_lengkap LIKE ? OR employee_id_number LIKE ?)";
            $search_term = "%{$search}%";
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }

        // Count total records
        $count_stmt = $conn->prepare("SELECT COUNT(*) FROM employees $where_clause");
        $count_stmt->bind_param($types, ...$params);
        $count_stmt->execute();
        $total_records = $count_stmt->get_result()->fetch_row()[0];
        $total_pages = ceil($total_records / $limit);

        // Fetch records for the current page
        $stmt = $conn->prepare("
            SELECT e.*, d.nama_divisi, p.nama_jabatan 
            FROM employees e
            LEFT JOIN divisions d ON e.division_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            $where_clause ORDER BY e.nama_lengkap ASC LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $employees = $result->fetch_all(MYSQLI_ASSOC);

        echo json_encode([
            'status' => 'success',
            'data' => $employees,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $total_pages,
                'total_records' => $total_records
            ]
        ]);
    } elseif ($action === 'get_single') {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $employee = $stmt->get_result()->fetch_assoc();
        if ($employee) {
            echo json_encode(['status' => 'success', 'data' => $employee]);
        } else {
            handle_error('Karyawan tidak ditemukan.');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add':
            $stmt = $conn->prepare("INSERT INTO employees (user_id, employee_id_number, nama_lengkap, division_id, position_id, tanggal_bergabung, gaji_pokok, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                "issiisdsi",
                $user_id,
                $_POST['employee_id_number'],
                $_POST['nama_lengkap'],
                $_POST['division_id'] ?: null,
                $_POST['position_id'] ?: null,
                $_POST['tanggal_bergabung'],
                $_POST['gaji_pokok'],
                $_POST['status'],
                $_SESSION['user_id']
            );
            if ($stmt->execute()) {
                log_activity($_SESSION['username'], 'Tambah Karyawan', 'Menambahkan karyawan baru: ' . $_POST['nama_lengkap']);
                echo json_encode(['status' => 'success', 'message' => 'Karyawan berhasil ditambahkan.']);
            } else {
                if ($conn->errno == 1062) { // Duplicate entry
                    handle_error('NIK sudah ada. Harap gunakan NIK yang berbeda.');
                } else {
                    handle_error('Gagal menambahkan karyawan: ' . $stmt->error);
                }
            }
            break;

        case 'update':
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE employees SET employee_id_number = ?, nama_lengkap = ?, division_id = ?, position_id = ?, tanggal_bergabung = ?, gaji_pokok = ?, status = ?, updated_by = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param(
                "ssiisdsiii",
                $_POST['employee_id_number'],
                $_POST['nama_lengkap'],
                $_POST['division_id'] ?: null,
                $_POST['position_id'] ?: null,
                $_POST['tanggal_bergabung'],
                $_POST['gaji_pokok'],
                $_POST['status'],
                $_SESSION['user_id'],
                $id,
                $user_id
            );
            if ($stmt->execute()) {
                log_activity($_SESSION['username'], 'Update Karyawan', 'Memperbarui data karyawan: ' . $_POST['nama_lengkap']);
                echo json_encode(['status' => 'success', 'message' => 'Data karyawan berhasil diperbarui.']);
            } else {
                if ($conn->errno == 1062) {
                    handle_error('NIK sudah ada. Harap gunakan NIK yang berbeda.');
                } else {
                    handle_error('Gagal memperbarui data: ' . $stmt->error);
                }
            }
            break;

        case 'delete':
            $id = (int)$_POST['id'];
            
            // Ambil nama untuk log sebelum dihapus
            $stmt_get = $conn->prepare("SELECT nama_lengkap FROM employees WHERE id = ? AND user_id = ?");
            $stmt_get->bind_param("ii", $id, $user_id);
            $stmt_get->execute();
            $nama_karyawan = $stmt_get->get_result()->fetch_assoc()['nama_lengkap'] ?? 'N/A';

            $stmt = $conn->prepare("DELETE FROM employees WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $id, $user_id);
            if ($stmt->execute()) {
                log_activity($_SESSION['username'], 'Hapus Karyawan', 'Menghapus karyawan: ' . $nama_karyawan);
                echo json_encode(['status' => 'success', 'message' => 'Karyawan berhasil dihapus.']);
            } else {
                handle_error('Gagal menghapus karyawan: ' . $stmt->error);
            }
            break;

        default:
            handle_error('Aksi tidak valid.');
            break;
    }
}
?>