<?php
// ══════════════════════════════════════════════
//  소소팝업 관리자 — admin/login.php
// ══════════════════════════════════════════════
session_start();
require_once '../db.php';

// 로그아웃
if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// 이미 로그인
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $inputId   = trim($_POST['id']   ?? '');
    $inputPass = trim($_POST['pass'] ?? '');
    if ($inputId === ADMIN_ID && $inputPass === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = '아이디 또는 비밀번호가 올바르지 않습니다.';
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>소소팝업 관리자 로그인</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Noto Sans KR', sans-serif;
  background: #f5f5f5;
  display: flex; align-items: center; justify-content: center;
  min-height: 100vh;
}
.login-card {
  background: #fff;
  border-radius: 16px;
  padding: 48px 40px;
  width: 360px;
  box-shadow: 0 4px 24px rgba(0,0,0,.08);
}
.login-logo {
  font-size: 22px;
  font-weight: 900;
  color: #F75800;
  margin-bottom: 4px;
}
.login-sub {
  font-size: 12px;
  color: #999;
  margin-bottom: 36px;
}
label {
  display: block;
  font-size: 12px;
  font-weight: 700;
  color: #555;
  margin-bottom: 6px;
}
input[type=text], input[type=password] {
  display: block;
  width: 100%;
  padding: 12px 14px;
  border: 1.5px solid #e5e5e5;
  border-radius: 8px;
  font-size: 14px;
  outline: none;
  transition: border .2s;
  margin-bottom: 18px;
}
input:focus { border-color: #F75800; }
.btn-login {
  display: block;
  width: 100%;
  padding: 13px;
  background: #F75800;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: opacity .2s;
  margin-top: 8px;
}
.btn-login:hover { opacity: .85; }
.error-msg {
  background: #fce4ec;
  color: #c62828;
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 13px;
  margin-bottom: 18px;
}
.back-link {
  display: block;
  text-align: center;
  margin-top: 20px;
  font-size: 12px;
  color: #999;
  text-decoration: none;
}
.back-link:hover { color: #F75800; }
</style>
</head>
<body>
<div class="login-card">
  <div class="login-logo">소소팝업</div>
  <div class="login-sub">관리자 페이지</div>

  <?php if ($error): ?>
  <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post">
    <label>아이디</label>
    <input type="text" name="id" placeholder="관리자 아이디" autocomplete="username" required>
    <label>비밀번호</label>
    <input type="password" name="pass" placeholder="비밀번호" autocomplete="current-password" required>
    <button type="submit" class="btn-login">로그인</button>
  </form>
  <a href="../index.html" class="back-link">← 사이트로 돌아가기</a>
</div>
</body>
</html>
