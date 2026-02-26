<?php
// ══════════════════════════════════════════════
//  소소팝업 관리자 — admin/delete.php
//  팝업 및 연관 이미지 파일 삭제
// ══════════════════════════════════════════════
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

// 팝업 확인
$popup = $pdo->prepare("SELECT * FROM popups WHERE id = ?");
$popup->execute([$id]);
$popup = $popup->fetch();

if ($popup) {
    // 썸네일 파일 삭제
    if ($popup['thumbnail'] && file_exists('../' . $popup['thumbnail'])) {
        @unlink('../' . $popup['thumbnail']);
    }

    // 상세 이미지 파일 삭제
    $imgs = $pdo->prepare("SELECT image_path FROM popup_images WHERE popup_id = ?");
    $imgs->execute([$id]);
    foreach ($imgs->fetchAll() as $img) {
        if (file_exists('../' . $img['image_path'])) {
            @unlink('../' . $img['image_path']);
        }
    }

    // DB 삭제 (CASCADE로 popup_images도 자동 삭제)
    $pdo->prepare("DELETE FROM popups WHERE id = ?")->execute([$id]);
}

header('Location: index.php?deleted=1');
exit;
