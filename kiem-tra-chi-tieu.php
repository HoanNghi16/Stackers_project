
<?php
session_start();

require_once __DIR__ . '/index.php';

header('Content-Type: text/plain; charset=utf-8');

if (($_SESSION['vaitro'] ?? '') !== 'SO_GD') {
    http_response_code(403);
    exit('Khong co quyen truy cap.');
}

try {
    $sql = "
        SELECT
            ct.makythi,
            ct.matruong,
            th.tentruong,
            ct.chitieu,
            ct.daduyet
        FROM chitieutuyensinh ct
        LEFT JOIN truonghoc th
            ON th.matruong = ct.matruong
        ORDER BY ct.makythi, ct.matruong
    ";

    $result = $conn->query($sql);
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    if (empty($rows)) {
        exit('Bang chitieutuyensinh chua co du lieu.');
    }

    foreach ($rows as $row) {
        echo 'Ky: ' . $row['makythi'];
        echo ' | Truong: ' . $row['tentruong'];
        echo ' | Chi tieu: ' . $row['chitieu'];
        echo ' | Da duyet: ' . $row['daduyet'];
        echo "\n";
    }

} catch (Throwable $e) {
    error_log('[KiemTraChiTieu] ' . $e->getMessage());
    http_response_code(500);
    echo 'Khong kiem tra duoc chi tieu. Xem PHP error log.';
}
