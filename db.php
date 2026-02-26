<?php
// ══════════════════════════════════════════
//  소소팝업 — DB 연결 설정
//  이 파일을 서버에 올린 후 아래 정보를 수정하세요
// ══════════════════════════════════════════
ini_set('display_errors', 1);
error_reporting(E_ALL);

define('DB_HOST', 'localhost');
define('DB_NAME', 'u820913283_sosopop');   // 호스팅어에서 생성한 DB 이름
define('DB_USER', 'u820913283_soso');        // DB 사용자명
define('DB_PASS', '@Juki459700');            // DB 비밀번호
define('DB_CHARSET', 'utf8mb4');

// 관리자 페이지 로그인 정보 (단순 보안용)
define('ADMIN_ID',   'admin');
define('ADMIN_PASS', 'soso1234!'); // ← 반드시 변경하세요!

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;color:red;">
        <h2>DB 연결 실패</h2>
        <p>' . htmlspecialchars($e->getMessage()) . '</p>
        <p>db.php 파일의 DB 접속 정보를 확인해주세요.</p>
    </div>');
}
