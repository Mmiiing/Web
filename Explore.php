<?php
// ══════════════════════════════════════════════
//  소소팝업 — Explore.php  (DB 연동)
// ══════════════════════════════════════════════
require_once 'db.php';

// ── 공통 헬퍼 ──────────────────────────────────
function getDday(string $s, string $e): array {
    $today = new DateTime(); $today->setTime(0,0,0);
    $start = new DateTime($s); $start->setTime(0,0,0);
    $end   = new DateTime($e); $end->setTime(0,0,0);
    if ($today < $start) {
        return ['label' => 'D-'.$today->diff($start)->days, 'class' => 'tag--outline'];
    } elseif ($today <= $end) {
        $d = $today->diff($end)->days;
        return ['label' => $d === 0 ? '오늘마감' : "D-{$d}", 'class' => 'tag--filled'];
    }
    return ['label' => '종료', 'class' => 'tag--filled'];
}

// ── 1. 위클리 큐레이션 (in_curated=1) ─────────
$curatedPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, location_text, tags
    FROM popups WHERE is_active=1 AND in_curated=1
    ORDER BY section_order ASC, created_at DESC LIMIT 5
")->fetchAll();

// ── 2. 소소PICK 메인 (in_explore_pick=1, 첫번째=메인, 두번째=서브) ──
$explorePickPopups = $pdo->query("
    SELECT id, title, thumbnail, detail_thumbnail, start_date, end_date,
           location_text, admission_fee, description, tags
    FROM popups WHERE is_active=1 AND in_explore_pick=1
    ORDER BY section_order ASC, created_at DESC LIMIT 2
")->fetchAll();
$pickMain = $explorePickPopups[0] ?? null;
$pickSub  = $explorePickPopups[1] ?? null;

// ── 3. 이런팝업 저런팝업 (in_various=1) ──────
$variousPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags
    FROM popups WHERE is_active=1 AND in_various=1
    ORDER BY section_order ASC, created_at DESC LIMIT 5
")->fetchAll();

// ── 요일 한글 ──
$dayNames = ['일','월','화','수','목','금','토'];
$todayDay = $dayNames[(int)date('w')];

function renderVarCard(array $p, float $delay): string {
    $dday  = getDday($p['start_date'], $p['end_date']);
    $tags  = $p['tags'] ? array_map('trim', explode(',', $p['tags'])) : [];
    $thumb = htmlspecialchars($p['thumbnail']);
    $title = htmlspecialchars($p['title']);
    $id    = (int)$p['id'];
    $ddayLabel = htmlspecialchars($dday['label']);
    $ddayClass = htmlspecialchars($dday['class']);
    $tagHtml = !empty($tags)
        ? '<span class="tag-fill">'.htmlspecialchars($tags[0]).'</span>' : '';
    return "
    <div class=\"popup-card\" style=\"transition-delay:{$delay}s\"
         onclick=\"location.href='popup_detail.php?id={$id}'\">
      <div class=\"popup-thumb\">
        <img src=\"{$thumb}\" alt=\"{$title}\" class=\"card-bg\"
             onerror=\"this.src='images/placeholder.jpg'\">
      </div>
      <div class=\"dday-row\">
        <span class=\"{$ddayClass}\">{$ddayLabel}</span>
        {$tagHtml}
      </div>
      <p class=\"popup-card-title\">{$title}</p>
    </div>";
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>소소팝업 — Explore</title>
  <link rel="preload" href="fonts/HSSanTokki2.0(2024).ttf" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div id="header-container" style="margin-bottom: 56px;"></div>

  <!-- ================================================
      SECTION 1: 위클리 큐레이션
  ================================================ -->
  <div class="section" data-observe style="border-top:white;">
    <div class="section-label"><div class="bullet"></div><span>사소한 큐레이션</span></div>
    <h2 class="section-heading">
      <span style="color: #F75800;"><?= $todayDay ?>요일,</span> 오늘의 추천
    </h2>

    <div class="carousel-wrapper" id="carousel">
      <div class="carousel-track" id="carouselTrack">
        <?php
        $cardClasses = ['far-left-card','left-card','center-card','right-card','far-right-card'];
        if (empty($curatedPopups)):
        ?>
          <div class="card-wrap center-card">
            <div class="card">
              <div class="card-img" style="background:#eee; display:flex; align-items:center; justify-content:center;">
                <span style="color:#bbb; font-size:14px;">큐레이션 팝업을 준비 중이에요</span>
              </div>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($curatedPopups as $i => $p):
            $cls  = $cardClasses[$i] ?? 'right-card';
            $dday = getDday($p['start_date'], $p['end_date']);
            $tags = $p['tags'] ? array_map('trim', explode(',', $p['tags'])) : [];
          ?>
          <div class="card-wrap <?= $cls ?>" onclick="location.href='popup_detail.php?id=<?= (int)$p['id'] ?>'">
            <div class="card">
              <div class="card-img">
                <img src="<?= htmlspecialchars($p['thumbnail']) ?>"
                     alt="<?= htmlspecialchars($p['title']) ?>"
                     onerror="this.src='images/placeholder.jpg'"/>
              </div>
              <div class="card-overlay">
                <div class="tag-group">
                  <span class="tag <?= htmlspecialchars($dday['class']) ?>"><?= htmlspecialchars($dday['label']) ?></span>
                  <?php if (!empty($tags)): ?>
                  <span class="tag tag--filled"><?= htmlspecialchars($tags[0]) ?></span>
                  <?php endif; ?>
                </div>
                <p class="card-name"><?= htmlspecialchars($p['title']) ?></p>
                <?php if (!empty($p['location_text'])): ?>
                <div class="card-location">
                  <span class="loc-icon">📍</span><?= htmlspecialchars($p['location_text']) ?>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="carousel-dots">
        <?php for ($i = 0; $i < max(1, count($curatedPopups)); $i++): ?>
          <span class="cdot"></span>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <div style="background-color: #FFFEF9;">
  <!-- ================================================
      SECTION 2: 소소픽
  ================================================ -->
  <div class="section" data-observe style="background:#FFFEF9; border-top:#FFFEF9;">
    <div class="section-label"><div class="bullet"></div><span>그저 그런 팝업은 그만</span></div>
    <h2 class="section-heading"><span style="color: #F75800;">소소 PICK!</span></h2>

    <div class="sosopick-layout">
      <div class="sosopick-watermark" aria-hidden="true">SOSO PICK</div>
      <div class="sosopick-main">
        <?php if ($pickMain): ?>
        <div class="sosopick-img" onclick="location.href='popup_detail.php?id=<?= (int)$pickMain['id'] ?>'">
          <img src="<?= htmlspecialchars($pickMain['thumbnail']) ?>"
               alt="<?= htmlspecialchars($pickMain['title']) ?>"
               onerror="this.src='images/placeholder.jpg'">
          <span class="starburst">★</span>
        </div>
        <div class="sosopick-info">
          <p class="sosopick-name"><?= htmlspecialchars($pickMain['title']) ?></p>
          <?php
          $ptags = $pickMain['tags'] ? array_map('trim', explode(',', $pickMain['tags'])) : [];
          $ptag  = array_map(fn($t) => '#'.$t, $ptags);
          ?>
          <p class="sosopick-tags"><?= htmlspecialchars(implode(' ', $ptag)) ?></p>
        </div>
        <?php else: ?>
        <div class="sosopick-img" style="background:#eee; display:flex; align-items:center; justify-content:center;">
          <span style="color:#bbb; font-size:14px;">팝업 준비 중</span>
        </div>
        <div class="sosopick-info"><p class="sosopick-name">소소PICK 팝업을 준비 중이에요</p></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($pickSub): ?>
    <?php
    $sub = $pickSub;
    $subThumb = !empty($sub['detail_thumbnail']) ? $sub['detail_thumbnail'] : $sub['thumbnail'];
    $subTags  = $sub['tags'] ? array_map('trim', explode(',', $sub['tags'])) : [];
    ?>
    <div class="detail-section">
      <div class="detail-image" onclick="location.href='popup_detail.php?id=<?= (int)$sub['id'] ?>'">
        <img src="<?= htmlspecialchars($subThumb) ?>"
             alt="<?= htmlspecialchars($sub['title']) ?>"
             onerror="this.src='images/placeholder.jpg'"/>
      </div>
      <br>
      <div class="detail-content">
        <h3 class="detail-title"><?= htmlspecialchars($sub['title']) ?></h3>
        <div class="detail-meta">
          <?php if (!empty($sub['location_text'])): ?>
          <div class="meta-item">
            <span class="meta-icon">📍</span>
            <div>
              <p class="meta-label">장소</p>
              <p class="meta-value"><?= htmlspecialchars($sub['location_text']) ?></p>
            </div>
          </div>
          <?php endif; ?>
          <div class="meta-item">
            <span class="meta-icon">📅</span>
            <div>
              <p class="meta-label">날짜</p>
              <p class="meta-value">
                <?= htmlspecialchars(date('Y.m.d', strtotime($sub['start_date']))) ?>~<?= htmlspecialchars(date('Y.m.d', strtotime($sub['end_date']))) ?>
              </p>
            </div>
          </div>
          <?php if (!empty($sub['admission_fee'])): ?>
          <div class="meta-item">
            <span class="meta-icon">🎫</span>
            <div>
              <p class="meta-label">입장료</p>
              <p class="meta-value"><?= htmlspecialchars($sub['admission_fee']) ?></p>
            </div>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($sub['description'])): ?>
        <p class="detail-desc"><?= nl2br(htmlspecialchars($sub['description'])) ?></p>
        <?php endif; ?>
        <br>
        <button class="btn-detail" onclick="location.href='popup_detail.php?id=<?= (int)$sub['id'] ?>'">
          <span>자세히 보기</span>
          <small>view more →</small>
        </button>
      </div>
    </div>
    <?php endif; ?>
  </div>
  </div>

  <!-- ── 이런 팝업, 저런 팝업 ── -->
  <div class="section" data-observe style="border-top:#FFFEF9">
    <div class="section-label"><div class="bullet"></div><span>더 많은 팝업이 궁금하다면?</span></div>
    <h2 class="section-heading">이런 팝업,저런 팝업</h2>
    <p class="section-sub">이 중에 하나는 맘에 들겠지</p>

    <div class="card-grid">
      <?php
      $delays = [0.10, 0.18, 0.26, 0.34, 0.42];
      if (empty($variousPopups)):
          for ($i = 0; $i < 5; $i++):
      ?>
        <div class="popup-card" style="transition-delay:<?= $delays[$i] ?>s">
          <div class="popup-thumb" style="background:#eee;"></div>
          <div class="dday-row"><span class="tag-outline">-</span></div>
          <p class="popup-card-title" style="color:#ccc;">팝업 준비 중</p>
        </div>
      <?php endfor; else:
          foreach ($variousPopups as $i => $p):
              echo renderVarCard($p, $delays[$i] ?? 0.42);
          endforeach;
      endif; ?>
    </div>
  </div>

  <div style="margin-top: 56px;" id="footer-container"></div>
  <script src="script.js"></script>
</body>
</html>