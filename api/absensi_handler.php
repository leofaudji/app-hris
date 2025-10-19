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
        $bulan = (int)($_GET['bulan'] ?? date('m'));
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $branch_id = (int)($_GET['branch_id'] ?? 0);

        if ($branch_id === 0) {
            echo json_encode(['status' => 'success', 'data' => ['employees' => [], 'attendances' => []]]);
            exit;
        }

        // 1. Get employees for the selected branch
        $stmt_emp = $conn->prepare("SELECT id, nama_lengkap FROM employees WHERE user_id = ? AND branch_id = ? AND status = 'Aktif' ORDER BY nama_lengkap");
        $stmt_emp->bind_param('ii', $user_id, $branch_id);
        $stmt_emp->execute();
        $employees = $stmt_emp->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_emp->close();

        if (empty($employees)) {
            echo json_encode(['status' => 'success', 'data' => ['employees' => [], 'attendances' => []]]);
            exit;
        }

        // 2. Get attendance data for these employees for the selected month
        $employee_ids = array_column($employees, 'id');
        $placeholders = implode(',', array_fill(0, count($employee_ids), '?'));
        $types = str_repeat('i', count($employee_ids));

        $stmt_att = $conn->prepare("
            SELECT employee_id, tanggal, status 
            FROM attendances 
            WHERE employee_id IN ($placeholders) AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
        ");
        
        $params = array_merge($employee_ids, [$tahun, $bulan]);
        $stmt_att->bind_param($types . 'ii', ...$params);
        $stmt_att->execute();
        $attendance_records = $stmt_att->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_att->close();

        // Format attendance data for easy lookup on the frontend
        $formatted_attendances = [];
        foreach ($attendance_records as $record) {
            $formatted_attendances[$record['employee_id']][$record['tanggal']] = $record['status'];
        }

        echo json_encode(['status' => 'success', 'data' => ['employees' => $employees, 'attendances' => $formatted_attendances]]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $attendances = $_POST['attendances'] ?? [];
        if (empty($attendances)) {
            throw new Exception("Tidak ada data absensi untuk disimpan.");
        }

        $conn->begin_transaction();

        $stmt = $conn->prepare("
            INSERT INTO attendances (employee_id, tanggal, status, created_by, updated_by) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), updated_by = VALUES(updated_by)
        ");

        foreach ($attendances as $att) {
            $stmt->bind_param('issii', $att['employee_id'], $att['tanggal'], $att['status'], $logged_in_user_id, $logged_in_user_id);
            $stmt->execute();
        }
        $stmt->close();

        $conn->commit();
        log_activity($_SESSION['username'], 'Update Absensi', 'Menyimpan data absensi untuk ' . count($attendances) . ' entri.');
        echo json_encode(['status' => 'success', 'message' => 'Data absensi berhasil disimpan.']);
    }
} catch (Exception $e) {
    if ($conn->in_transaction) $conn->rollback();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>