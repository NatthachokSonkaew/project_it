<?php
require_once 'session_check.php';
require_once 'connectDB.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: contestants_list.php');
    exit;
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM contestants WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

header('Location: contestants_list.php');
exit;
?>
