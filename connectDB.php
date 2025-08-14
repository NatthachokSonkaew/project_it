<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$username = "root";
$password = "";
$dbname = "project_it";

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    $conn->set_charset("utf8");
} catch (mysqli_sql_exception $e) {
    // แสดงข้อความ error หรือจัดการอื่นๆ
    die("Failed to connect to MySQL: " . $e->getMessage());
}
?>
