<?php
session_start();
require_once 'connectDB.php';

$scores_result = $conn->query("SELECT * FROM contestant_scores");
$scores = [];
while($s = $scores_result->fetch_assoc()){
    $scores[$s['contestant_id']][$s['criteria_id']] = $s['score'];
}

header('Content-Type: application/json');
echo json_encode($scores);

?>