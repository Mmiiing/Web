<?php
session_start();
require('../db.php');

$username = $_POST['username'];
$password = $_POST['password'];

$sql = "SELECT * FROM admins WHERE username=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if($user && password_verify($password, $user['password'])){
    $_SESSION['admin'] = $user['id'];
    header("Location: dashboard.php");
} else {
    echo "로그인 실패";
}
?>
