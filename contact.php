<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

date_default_timezone_set('Asia/Seoul'); // 한국 시간 설정
require "db.php";

/* JSON 받기 */
$input = json_decode(file_get_contents("php://input"), true);

$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$message = trim($input['message'] ?? '');

if(!$name || !$email || !$message){
    echo json_encode(["status"=>"error","msg"=>"값 누락"]);
    exit;
}

/* DB 저장 */

$now = date('Y-m-d H:i:s');
$stmt = $conn->prepare("INSERT INTO contacts (name,email,message, created_at) VALUES (?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $message, $now);
$stmt->execute();

/* 응답 */
echo json_encode(["status"=>"success"]);
?>
