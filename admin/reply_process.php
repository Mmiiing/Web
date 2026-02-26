<?php
require('auth.php');
require('../db.php');

$id = $_POST['id'];
$reply = $_POST['reply'];

$stmt = $conn->prepare("UPDATE contacts SET reply=? WHERE id=?");
$stmt->bind_param("si", $reply, $id);
$stmt->execute();

header("Location: view.php?id=".$id);
?>
