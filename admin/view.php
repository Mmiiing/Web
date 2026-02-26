<?php
require('auth.php');
require('../db.php');

// 1️⃣ id 값 체크 및 정수 변환
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo "잘못된 접근입니다.";
    exit;
}

// 2️⃣ Prepared Statement로 DB 조회
$stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

// 3️⃣ 존재 여부 확인
if ($result->num_rows === 0) {
    echo "존재하지 않는 문의입니다.";
    exit;
}

$data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>문의 상세</title>
<style>
body {
    font-family: 'Noto Sans KR', sans-serif;
    background: #fdf0f0;
    color: #333;
    padding: 20px;
}

h2, h3 {
    color: #D19B9B;
    text-align: center;
    margin-bottom: 20px;
}

form {
    width: 90%;
    max-width: 800px;
    margin: 0 auto 40px auto;
    background: #fff0f0;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

form input[type="text"],
form input[type="password"],
form textarea {
    width: 100%;
    padding: 12px;
    margin-bottom: 20px;
    border: 1px solid #D19B9B;
    border-radius: 8px;
    font-size: 14px;
    resize: vertical;
}

form button {
    padding: 12px 25px;
    background: #D19B9B;
    border: none;
    border-radius: 8px;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

form button:hover {
    background: #bf8888;
}

p {
    margin-bottom: 15px;
}

hr {
    border: 0;
    height: 1px;
    background: #D19B9B;
    margin: 30px 0;
}

a {
    color: #D19B9B;
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<h2>문의 내용</h2><hr>
<p><b>이름:</b> <?= htmlspecialchars($data['name']) ?></p>
<p><b>이메일:</b> <?= htmlspecialchars($data['email']) ?></p>
<p><b>작성일:</b> <?= htmlspecialchars($data['created_at']) ?></p>
<p><b>내용:</b><br><?= nl2br(htmlspecialchars($data['message'])) ?></p>
<hr>

</body>
</html>
