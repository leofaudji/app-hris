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
$logged_in_user_id = $_SESSION['user_id']; // Untuk logging

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'get_hr_options') {
            $branches = $conn->query("SELECT id, nama_cabang FROM branches WHERE user_id = $user_id ORDER BY nama_cabang")->fetch_all(MYSQLI_ASSOC);
            $divisions = $conn->query("SELECT id, nama_divisi FROM divisions WHERE user_id = $user_id ORDER BY nama_divisi")->fetch_all(MYSQLI_ASSOC);
            $positions = $conn->query("SELECT id, nama_jabatan, division_id FROM positions WHERE user_id = $user_id ORDER BY nama_jabatan")->fetch_all(MYSQLI_ASSOC);
            $grades = $conn->query("SELECT id, nama_golongan FROM salary_grades WHERE user_id = $user_id ORDER BY nama_golongan")->fetch_all(MYSQLI_ASSOC);
            $ptkp_statuses = [
                ['id' => 'TK/0', 'name' => 'TK/0 - Tidak Kawin, 0 Tanggungan'],
                ['id' => 'TK/1', 'name' => 'TK/1 - Tidak Kawin, 1 Tanggungan'],
                ['id' => 'TK/2', 'name' => 'TK/2 - Tidak Kawin, 2 Tanggungan'],
                ['id' => 'TK/3', 'name' => 'TK/3 - Tidak Kawin, 3 Tanggungan'],
                ['id' => 'K/0', 'name' => 'K/0 - Kawin, 0 Tanggungan'],
                ['id' => 'K/1', 'name' => 'K/1 - Kawin, 1 Tanggungan'],
                ['id' => 'K/2', 'name' => 'K/2 - Kawin, 2 Tanggungan'],
                ['id' => 'K/3', 'name' => 'K/3 - Kawin, 3 Tanggungan'],
            ];
            echo json_encode(['status' => 'success', 'data' => ['branches' => $branches, 'divisions' => $divisions, 'positions' => $positions, 'grades' => $grades, 'ptkp_statuses' => $ptkp_statuses]]);
            exit;
        }

        if ($action === 'get_single') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            echo json_encode(['status' => 'success', 'data' => $data]);
            exit;
        }

        // Default action: list
        $limit = (int)($_GET['limit'] ?? 10);
        $page = (int)($_GET['page'] ?? 1);
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where_clauses = ['k.user_id = ?']; // Filter by tenant
        $params = ['i', $user_id];

        if (!empty($search)) {
            $where_clauses[] = '(k.nama_lengkap LIKE ? OR k.employee_id_number LIKE ?)';
            $params[0] .= 'ss';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        // Branch filtering
        $branch_id_filter = (int)($_GET['branch_id'] ?? 0);
        if ($branch_id_filter > 0) {
            $where_clauses[] = 'k.branch_id = ?';
            $params[0] .= 'i';
            $params[] = $branch_id_filter;
        }

        $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);

        // Count total records
        $count_query = "SELECT COUNT(k.id) as total FROM employees k $where_sql";
        $total_stmt = $conn->prepare($count_query);
        $bind_params_total = [&$params[0]];
        for ($i = 1; $i < count($params); $i++) {
            $bind_params_total[] = &$params[$i];
        }
        call_user_func_array([$total_stmt, 'bind_param'], $bind_params_total);
        $total_stmt->execute();
        $total_records = (int)$total_stmt->get_result()->fetch_assoc()['total'];
        $total_stmt->close();

        // Fetch data
        $query = "
            SELECT 
                k.*, 
                b.nama_cabang,
                d.nama_divisi, 
                p.nama_jabatan
            FROM employees k
            LEFT JOIN branches b ON k.branch_id = b.id
            LEFT JOIN divisions d ON k.division_id = d.id
            LEFT JOIN positions p ON k.position_id = p.id
            $where_sql
            ORDER BY k.nama_lengkap ASC
            LIMIT ? OFFSET ?
        ";

        $params[0] .= 'ii';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $conn->prepare($query);
        $bind_params_main = [&$params[0]];
        for ($i = 1; $i < count($params); $i++) {
            $bind_params_main[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_params_main);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $pagination = [
            'current_page' => $page,
            'total_pages' => ceil($total_records / $limit),
            'total_records' => $total_records
        ];

        echo json_encode(['status' => 'success', 'data' => $data, 'pagination' => $pagination]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? 'add';

        $conn->begin_transaction();

        if ($action === 'add' || $action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $employee_id_number = $_POST['employee_id_number'];
            $nama_lengkap = $_POST['nama_lengkap'];
            $branch_id = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
            $division_id = !empty($_POST['division_id']) ? (int)$_POST['division_id'] : null;
            $position_id = !empty($_POST['position_id']) ? (int)$_POST['position_id'] : null;
            $salary_grade_id = !empty($_POST['salary_grade_id']) ? (int)$_POST['salary_grade_id'] : null;
            $ptkp_status = $_POST['ptkp_status'] ?? 'TK/0';
            $tanggal_bergabung = $_POST['tanggal_bergabung'];
            $gaji_pokok = (float)$_POST['gaji_pokok'];
            $status = $_POST['status'];

            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO employees (user_id, employee_id_number, nama_lengkap, branch_id, division_id, position_id, salary_grade_id, ptkp_status, tanggal_bergabung, gaji_pokok, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('issiiisssidsi', $user_id, $employee_id_number, $nama_lengkap, $branch_id, $division_id, $position_id, $salary_grade_id, $ptkp_status, $tanggal_bergabung, $gaji_pokok, $status, $logged_in_user_id);
                $message = 'Karyawan berhasil ditambahkan.';
                $log_action = 'Tambah Karyawan';
            } else { // update
                $stmt = $conn->prepare("UPDATE employees SET employee_id_number = ?, nama_lengkap = ?, branch_id = ?, division_id = ?, position_id = ?, salary_grade_id = ?, ptkp_status = ?, tanggal_bergabung = ?, gaji_pokok = ?, status = ?, updated_by = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param('ssiiisssidsiii', $employee_id_number, $nama_lengkap, $branch_id, $division_id, $position_id, $salary_grade_id, $ptkp_status, $tanggal_bergabung, $gaji_pokok, $status, $logged_in_user_id, $id, $user_id);
                $message = 'Data karyawan berhasil diperbarui.';
                $log_action = 'Update Karyawan';
            }

            if (!$stmt->execute()) {
                throw new Exception("Gagal menyimpan data karyawan: " . $stmt->error);
            }
            $stmt->close();

            log_activity($_SESSION['username'], $log_action, "Data karyawan '{$nama_lengkap}' disimpan.");
            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => $message]);

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception("ID Karyawan tidak valid.");

            // Get name for logging
            $stmt_get = $conn->prepare("SELECT nama_lengkap FROM employees WHERE id = ? AND user_id = ?");
            $stmt_get->bind_param('ii', $id, $user_id);
            $stmt_get->execute();
            $karyawan = $stmt_get->get_result()->fetch_assoc();
            $stmt_get->close();

            if (!$karyawan) throw new Exception("Karyawan tidak ditemukan.");
            // Perbaikan: Hapus dari tabel 'employees'
            $stmt = $conn->prepare("DELETE FROM employees WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $id, $user_id);
            if (!$stmt->execute()) {
                throw new Exception("Gagal menghapus karyawan: " . $stmt->error);
            }
            $stmt->close();

            log_activity($_SESSION['username'], 'Hapus Karyawan', "Karyawan '{$karyawan['nama_lengkap']}' dihapus.");
            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => 'Karyawan berhasil dihapus.']);
        }
    }
} catch (Exception $e) {
    // Perbaikan: Gunakan cara yang lebih kompatibel untuk memeriksa transaksi
    if (method_exists($conn, 'get_autocommit') && !$conn->get_autocommit()) {
        $conn->rollback();
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>