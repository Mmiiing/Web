<?php
// ══════════════════════════════════════════════
//  소소팝업 — popup_cards.php
//  메인 페이지(index.html)를 index.php로 변환하거나
//  또는 <script>fetch('popup_cards_api.php')로 카드 데이터를 받아올 때 사용
//
//  [방법 A] index.html을 index.php로 확장자 변경 후
//           이 파일의 내용을 팝업 카드 반복 영역에 붙여넣기
//  [방법 B] 아래 api 엔드포인트를 JS fetch로 호출
// ══════════════════════════════════════════════
require_once 'db.php';

// 진행 중인 팝업만 (종료일이 오늘 이후, 노출 ON)
$stmt = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags,
           DATEDIFF(end_date, CURDATE()) AS days_left,
           DATEDIFF(start_date, CURDATE()) AS days_to_open
    FROM popups
    WHERE is_active = 1
    ORDER BY start_date ASC
    LIMIT 12
");
$popups = $stmt->fetchAll();
?>

<!-- ────────────────────────────────────────────
     이 블록을 index.html(또는 index.php)의
     팝업 카드 그리드 영역에 붙여넣으세요.
     기존 하드코딩된 .popup-card 들을 모두 제거하고
     이 PHP 루프로 교체합니다.
──────────────────────────────────────────────── -->

<div style="display:grid; grid-template-columns: repeat(2, 2fr); gap: 20px;">
<?php foreach ($popups as $popup):
    $daysLeft   = (int)$popup['days_left'];
    $daysToOpen = (int)$popup['days_to_open'];
    $tags       = $popup['tags'] ? array_map('trim', explode(',', $popup['tags'])) : [];

    // D-Day 라벨
    if ($daysToOpen > 0) {
        $ddayLabel = "오픈 D-{$daysToOpen}";
        $ddayClass = 'tag-outline';
    } elseif ($daysLeft >= 0) {
        $ddayLabel = $daysLeft === 0 ? '오늘마감' : "D-{$daysLeft}";
        $ddayClass = 'tag-fill';
    } else {
        $ddayLabel = '종료';
        $ddayClass = 'tag-fill';
    }
?>
  <div class="popup-card" style="transition-delay:.10s">
    <div class="popup-thumb"
         onclick="location.href='popup_detail.php?id=<?= $popup['id'] ?>'">
      <img src="<?= htmlspecialchars($popup['thumbnail']) ?>"
           alt="<?= htmlspecialchars($popup['title']) ?>"
           class="card-bg"
           onerror="this.src='images/placeholder.jpg'">
    </div>
    <div class="dday-row">
      <span class="<?= $ddayClass ?>"><?= htmlspecialchars($ddayLabel) ?></span>
      <?php foreach (array_slice($tags, 0, 1) as $tag): ?>
      <span class="tag-fill"><?= htmlspecialchars($tag) ?></span>
      <?php endforeach; ?>
    </div>
    <p class="popup-card-title"><?= htmlspecialchars($popup['title']) ?></p>
  </div>
<?php endforeach; ?>
</div>

<?php
// ══════════════════════════════════════════════
//  [방법 B] JSON API로 사용하고 싶다면
//  이 파일을 popup_cards_api.php로 저장하고
//  아래 코드로 교체하면 됩니다:
// ══════════════════════════════════════════════
/*
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
echo json_encode($popups, JSON_UNESCAPED_UNICODE);
exit;
*/
?>
