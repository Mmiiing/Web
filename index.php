<?php
// ══════════════════════════════════════════════
//  소소팝업 — index.php  (캘린더 DB 연동 포함)
// ══════════════════════════════════════════════
require_once 'db.php';

// ── 공통 헬퍼: D-Day 계산 ──────────────────────
function getDday(string $startDate, string $endDate): array {
    $today = new DateTime(); $today->setTime(0,0,0);
    $start = new DateTime($startDate); $start->setTime(0,0,0);
    $end   = new DateTime($endDate);   $end->setTime(0,0,0);
    if ($today < $start) {
        $diff = $today->diff($start)->days;
        return ['label' => "오픈 D-{$diff}", 'class' => 'tag-outline'];
    } elseif ($today <= $end) {
        $diff = $today->diff($end)->days;
        return ['label' => $diff === 0 ? '오늘마감' : "D-{$diff}", 'class' => 'tag-fill'];
    } else {
        return ['label' => '종료', 'class' => 'tag-fill'];
    }
}

// ── 공통 헬퍼: 카드 HTML 렌더링 ────────────────
function renderCard(array $p, float $delay = 0.10): string {
    $dday      = getDday($p['start_date'], $p['end_date']);
    $tags      = $p['tags'] ? array_map('trim', explode(',', $p['tags'])) : [];
    $thumb     = htmlspecialchars($p['thumbnail']);
    $title     = htmlspecialchars($p['title']);
    $id        = (int)$p['id'];
    $ddayLabel = htmlspecialchars($dday['label']);
    $ddayClass = htmlspecialchars($dday['class']);
    $tagHtml   = !empty($tags)
                   ? '<span class="tag-fill">' . htmlspecialchars($tags[0]) . '</span>'
                   : '';
    return "
    <div class=\"popup-card\" style=\"transition-delay:{$delay}s\">
      <div class=\"popup-thumb\" onclick=\"location.href='popup_detail.php?id={$id}'\">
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

function emptyCard(float $delay): string {
    return "<div class=\"popup-card\" style=\"transition-delay:{$delay}s\">
      <div class=\"popup-thumb\" style=\"background:#eee;\"></div>
      <div class=\"dday-row\"><span class=\"tag-outline\">-</span></div>
      <p class=\"popup-card-title\" style=\"color:#ccc;\">팝업 준비 중</p>
    </div>";
}

// ── 1. 히어로 우측 카드 (in_hero=1, section_order 순) ─────
$heroPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags
    FROM popups WHERE is_active=1 AND in_hero=1
    ORDER BY section_order ASC, created_at DESC LIMIT 4
")->fetchAll();

// ── 2. 소소 PICK 카드 ──
$sosoPickPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags
    FROM popups WHERE is_active=1 AND in_soso_pick=1
    ORDER BY section_order ASC, created_at ASC LIMIT 5
")->fetchAll();

// ── 3. 인기팝업 카드 ──
$hotPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags
    FROM popups WHERE is_active=1 AND in_hot=1 AND end_date >= CURDATE()
    ORDER BY section_order ASC, end_date ASC LIMIT 5
")->fetchAll();

// ── 4. 캘린더용 팝업 (이번 달) ──────────────────
$calYear  = (int)date('Y');
$calMonth = (int)date('n');
$calStart = sprintf('%04d-%02d-01', $calYear, $calMonth);
$calEnd   = date('Y-m-t', strtotime($calStart)); // 월말
$calMonthLabel = date('n').'월'; // e.g. "2월"
$calYearLabel  = date('Y').'년';

$calStmt = $pdo->prepare("
    SELECT id, title, thumbnail, detail_thumbnail, start_date, end_date, location_text, tags
    FROM popups
    WHERE is_active=1 AND in_calendar=1
      AND start_date <= :end AND end_date >= :start
    ORDER BY section_order ASC, start_date ASC
");
$calStmt->execute([':start'=>$calStart, ':end'=>$calEnd]);
$calPopups = $calStmt->fetchAll();

// ── 캘린더 데이터 구성 ──────────────────────────
// day => [type: 'start'|'end'|'ongoing', popups: [...]]
$calDays = [];
$firstDayOfMonth = (int)date('w', strtotime($calStart)); // 0=Sun
$daysInMonth     = (int)date('t', strtotime($calStart));

foreach ($calPopups as $cp) {
    $s = new DateTime($cp['start_date']);
    $e = new DateTime($cp['end_date']);
    $mStart = new DateTime($calStart);
    $mEnd   = new DateTime($calEnd);

    // 시작일 (이번달 범위 내)
    if ($s >= $mStart && $s <= $mEnd) {
        $d = (int)$s->format('j');
        $calDays[$d][] = ['type'=>'start', 'popup'=>$cp];
    }
    // 종료일 (이번달 범위 내, 시작일과 다른 날)
    if ($e >= $mStart && $e <= $mEnd && $e != $s) {
        $d = (int)$e->format('j');
        $calDays[$d][] = ['type'=>'end', 'popup'=>$cp];
    }
}

// ── 캘린더 클릭용 팝업 JSON ─────────────────────
$calPopupsJson = [];
foreach ($calPopups as $cp) {
    $dday = getDday($cp['start_date'], $cp['end_date']);
    $tags = $cp['tags'] ? array_map('trim', explode(',', $cp['tags'])) : [];
    $thumb = !empty($cp['detail_thumbnail']) ? $cp['detail_thumbnail'] : $cp['thumbnail'];
    $calPopupsJson[] = [
        'id'        => $cp['id'],
        'title'     => $cp['title'],
        'thumbnail' => $thumb,
        'start'     => $cp['start_date'],
        'end'       => $cp['end_date'],
        'location'  => $cp['location_text'] ?? '',
        'dday'      => $dday['label'],
        'tags'      => $tags,
        'startDay'  => (int)(new DateTime($cp['start_date']))->format('j'),
        'endDay'    => (int)(new DateTime($cp['end_date']))->format('j'),
    ];
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>소소팝업 — 맨날 똑같은 팝업 가게?</title>
  <link rel="preload" href="fonts/HSSanTokki2.0(2024).ttf" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="hero-section-patch.css">
  <style>
    /* ── 캘린더 이벤트 태그 스타일 ── */
    .event-tag-start {
      display: block;
      font-size: 9px;
      font-weight: 700;
      background: #F75800;
      color: #fff;
      border-radius: 3px;
      padding: 1px 4px;
      margin-top: 2px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      cursor: pointer;
    }
    .event-tag-end {
      display: block;
      font-size: 9px;
      font-weight: 700;
      background: #111;
      color: #fff;
      border-radius: 3px;
      padding: 1px 4px;
      margin-top: 2px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      cursor: pointer;
    }
    .calendar-day { cursor: pointer; transition: background .15s; }
    .calendar-day:hover { background: #fff5f0; }
    /* ── 클릭된 날짜 셀만 주황빛 배경 하이라이트 ── */
    .calendar-day.active-day { background: #fff0e6; }

    /* ── featured 이미지 동적 ── */
    .featured-image {
      position: relative;
      width: 100%;
      aspect-ratio: 3/4;
      background: #eee;
      border-radius: 12px;
      overflow: hidden;
      transition: background .3s;
    }
    .featured-image img {
      width: 100%; height: 100%;
      object-fit: cover;
      transition: opacity .3s;
    }
    .featured-overlay {
      position: absolute; bottom: 0; left: 0; right: 0;
      padding: 16px;
      background: linear-gradient(transparent, rgba(0,0,0,.55));
      color: #fff;
    }
    .featured-title {
      font-size: 16px; font-weight: 800; margin-bottom: 8px;
    }
    .featured-tags { display: flex; gap: 6px; flex-wrap: wrap; }
    .tag-dday {
      background: #F75800; color: #fff;
      font-size: 11px; font-weight: 700;
      padding: 3px 8px; border-radius: 20px;
    }
    .tag-mood {
      background: rgba(255,255,255,.25); color: #fff;
      font-size: 11px; font-weight: 600;
      padding: 3px 8px; border-radius: 20px;
    }
    .featured-no-data {
      display: flex; align-items: center; justify-content: center;
      height: 100%; color: #bbb; font-size: 14px; flex-direction: column; gap: 8px;
    }
    /* 캐러셀 컨트롤 */
    .carousel-controls { display:flex; align-items:center; gap:10px; margin-top:14px; }
    .carousel-counter { font-size:13px; color:#888; font-weight:600; flex:1; }
    .carousel-button {
      width:32px; height:32px; border-radius:50%;
      border:1.5px solid #ddd; background:#fff;
      display:flex; align-items:center; justify-content:center;
      cursor:pointer; transition: .2s;
    }
    .carousel-button:hover:not(.disabled) { border-color:#111; }
    .carousel-button.disabled { opacity:.35; cursor:default; }
    .carousel-button svg { width:10px; height:10px; }
    .detail-item { display:flex; align-items:flex-start; gap:8px; margin-bottom:10px; }
    .detail-label { font-size:12px; color:#888; display:flex; align-items:center; gap:3px; white-space:nowrap; }
    .detail-value { font-size:13px; font-weight:600; }
    .icon { width:14px; height:14px; }
    .featured-details { margin-top:14px; }
    .detail-link-btn {
      display:inline-block; margin-top:10px;
      padding:8px 18px; background:#111; color:#fff;
      border-radius:20px; font-size:12px; font-weight:700;
      text-decoration:none; cursor:pointer; border:none;
    }
    .detail-link-btn:hover { background:#F75800; }
    /* 날짜 범례 */
    .cal-legend { display:flex; gap:14px; margin-bottom:12px; flex-wrap:wrap; }
    .cal-legend-item { display:flex; align-items:center; gap:5px; font-size:11px; color:#555; }
    .cal-legend-dot { width:10px; height:10px; border-radius:2px; }
  </style>
</head>
<body>
  <div id="header-container" style="margin-bottom: 56px;"></div>
  
  <div class="mainpage">

    <!-- ── 히어로 섹션 ── -->
    <div class="section" data-observe>
      <div class="hero">
        <div class="left" id="slider">
          <div class="progress-bar" id="progressBar"></div>
          <div class="slide slide-1 active"></div>
          <div class="slide slide-2"></div>
          <div class="slide slide-3"></div>
          <div class="left-text">
            <div class="eyebrow" id="eyebrow">Collection — 2025</div>
            <div class="headline" id="headline">SPACE<br>WITHIN<br>SPACE</div>
            <div class="sub" id="subtext">경계를 허무는 새로운 디자인 언어</div>
          </div>
          <div class="dots" id="dots">
            <div class="dot active" onclick="goToSlide(0)"></div>
            <div class="dot" onclick="goToSlide(1)"></div>
            <div class="dot" onclick="goToSlide(2)"></div>
          </div>
        </div>
        <div class="right" style="padding: 3vw">
          <div style="display:grid; grid-template-columns: repeat(2, 2fr); gap: 20px;">
            <?php
            $delays = [0.10, 0.18, 0.26, 0.34];
            for ($i = 0; $i < 4; $i++):
                echo isset($heroPopups[$i]) ? renderCard($heroPopups[$i], $delays[$i]) : emptyCard($delays[$i]);
            endfor;
            ?>
          </div>
        </div>
        <div class="divider"></div>
      </div>
    </div>

    <div class="void-div"><br><br><br><br><br><br><br></div>

    <!-- ── 소소 pick 팝업 ── -->
    <div class="section" data-observe style="border-top: 1px solid var(--gray-200);">
        <div class="section-label"><div class="bullet"></div><span>맨날 똑같은 팝업 가게?</span></div>
        <h2 class="section-heading"><span style="color: #F75800;">소소 pick</span> 팝업</h2>
        <p class="section-sub">소소한 담당자 픽 신선한 서울 팝업</p>
        <div class="card-grid">
          <?php
          $delays = [0.10, 0.18, 0.26, 0.34, 0.42];
          for ($i = 0; $i < 5; $i++):
              echo isset($sosoPickPopups[$i]) ? renderCard($sosoPickPopups[$i], $delays[$i]) : emptyCard($delays[$i]);
          endfor;
          ?>
        </div>
    </div>

    <!-- ── 인기팝업 ── -->
    <div class="section" data-observe>
      <div class="section-label"><div class="bullet"></div><span>그래도 핫한 팝업 궁금해</span></div>
      <h2 class="section-heading">지금 이 순간, <span style="color: #F75800;">인기</span>팝업</h2>
      <p class="section-sub">자본의 맛 짜릿하다~!</p>
      <div class="card-grid">
        <?php
        $delays = [0.10, 0.18, 0.26, 0.34, 0.42];
        for ($i = 0; $i < 5; $i++):
            echo isset($hotPopups[$i]) ? renderCard($hotPopups[$i], $delays[$i]) : emptyCard($delays[$i]);
        endfor;
        ?>
      </div>
    </div>

    <!-- 스크롤링 텍스트 -->
    <br><br>
    <div class="scrolling-text-container">
      <div class="scrolling-text">
        <span class="gray">HOT TREND MAGAZINE</span><img src="images/scroll5.svg" alt="">
        <span class="gray">SOSO POP-UP</span><img src="images/scroll4.svg" alt="">
        <span class="gray">HOT TREND MAGAZINE</span><img src="images/scroll5.svg" alt="">
        <span class="gray">SOSO POP-UP</span><img src="images/scroll4.svg" alt="">
        <span class="gray">HOT TREND MAGAZINE</span><img src="images/scroll5.svg" alt="">
        <span class="gray">SOSO POP-UP</span><img src="images/scroll4.svg" alt="">
        <span class="gray">HOT TREND MAGAZINE</span>
      </div>
    </div>
    <div class="scrolling-text-container">
      <div class="scrolling-text" style="animation-direction: reverse;">
        <img src="images/scroll6.svg" alt=""><span class="gray">SOUL SPACE</span>
        <img src="images/scroll3.svg" alt=""><span class="gray">SOSO POP-UP</span>
        <img src="images/scroll2.svg" alt=""><span class="gray">≠ SOSO ≠</span>
        <img src="images/scroll1.svg" alt=""><span class="gray"># SOSO #</span>
        <img src="images/scroll6.svg" alt=""><span class="gray">SOUL SPACE</span>
        <img src="images/scroll3.svg" alt=""><span class="gray">SOSO POP-UP</span>
        <img src="images/scroll2.svg" alt=""><span class="gray">≠ SOSO ≠</span>
        <img src="images/scroll1.svg" alt=""><span class="gray"># SOSO #</span>
      </div>
    </div>

    <!-- ── 소소PICK 캘린더 (DB 연동) ── -->
    <div class="section" data-observe style="border-top: 1px solid var(--gray-200);">
      <div class="section-label"><div class="bullet"></div><span>소소PICK 캘린더</span></div>
      <h2 class="section-heading">
        <span style="color: #F75800;"><?= $calMonthLabel ?>, </span>이달의 팝업
      </h2>
      <p class="section-sub"><?= $calYearLabel ?> <?= $calMonthLabel ?></p>

      <!-- 범례 -->
      <div class="cal-legend">
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#F75800;"></div> 팝업 시작일</div>
        <div class="cal-legend-item"><div class="cal-legend-dot" style="background:#111;"></div> 팝업 종료일</div>
      </div>

      <div class="content-wrapper">
        <div style="padding-right:5vw;">
          <div class="calendar">
            <div class="calendar-header">
              <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div>
              <div>Thu</div><div>Fri</div><div>Sat</div>
            </div>
            <div class="calendar-grid">
              <?php
              // 빈 칸 (월 시작 전)
              for ($blank = 0; $blank < $firstDayOfMonth; $blank++):
              ?>
                <div class="calendar-day" style="background:transparent;cursor:default;"></div>
              <?php endfor; ?>

              <?php for ($d = 1; $d <= $daysInMonth; $d++):
                $isSunday = ((($blank + $d - 1) % 7) === 0);
                $dayClass = 'calendar-day' . ($isSunday ? ' sunday' : '');
                // 이 날에 이벤트 있는 팝업들
                $dayEvents = $calDays[$d] ?? [];
              ?>
                <div class="<?= $dayClass ?>" data-date="<?= $d ?>" onclick="calDayClick(<?= $d ?>)">
                  <div class="day-number"><?= $d ?></div>
                  <?php foreach($dayEvents as $ev): ?>
                    <?php
                      $tagClass = $ev['type'] === 'start' ? 'event-tag-start' : 'event-tag-end';
                      $label    = htmlspecialchars($ev['popup']['title']);
                      $pid      = (int)$ev['popup']['id'];
                    ?>
                    <span class="<?= $tagClass ?>" onclick="event.stopPropagation(); calSelectPopup(<?= $pid ?>)">
                      <?= $label ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        </div>

        <!-- Featured 패널 -->
        <div class="featured-section">
          <div class="featured-image" id="featuredImage">
            <?php if (!empty($calPopups)): ?>
              <img src="<?= htmlspecialchars(!empty($calPopups[0]['detail_thumbnail']) ? $calPopups[0]['detail_thumbnail'] : $calPopups[0]['thumbnail']) ?>"
                   alt="<?= htmlspecialchars($calPopups[0]['title']) ?>" id="featuredImg">
              <div class="featured-overlay">
                <div class="featured-title" id="featuredTitle"><?= htmlspecialchars($calPopups[0]['title']) ?></div>
                <div class="featured-tags" id="featuredTags">
                  <?php $dday0 = getDday($calPopups[0]['start_date'], $calPopups[0]['end_date']); ?>
                  <div class="tag-dday" id="featuredDday"><?= htmlspecialchars($dday0['label']) ?></div>
                  <?php
                  $tags0 = $calPopups[0]['tags'] ? array_map('trim', explode(',', $calPopups[0]['tags'])) : [];
                  if (!empty($tags0)): ?>
                    <div class="tag-mood" id="featuredMood"><?= htmlspecialchars($tags0[0]) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="featured-no-data">
                <span style="font-size:32px;">📅</span>
                <span>이달의 팝업을 준비 중이에요</span>
              </div>
            <?php endif; ?>
          </div>

          <div class="featured-details" id="featuredDetails">
            <?php if (!empty($calPopups)): ?>
            <div class="detail-item">
              <div class="detail-label">
                <svg class="icon" viewBox="0 0 16 16" fill="none"><path d="M8 0C5.243 0 3 2.243 3 5c0 3.188 5 11 5 11s5-7.812 5-11c0-2.757-2.243-5-5-5zm0 7.5c-1.381 0-2.5-1.119-2.5-2.5S6.619 2.5 8 2.5s2.5 1.119 2.5 2.5S9.381 7.5 8 7.5z" fill="#3D3D3D"/></svg>
                장소
              </div>
              <div class="detail-value" id="featuredLocation"><?= htmlspecialchars($calPopups[0]['location_text'] ?? '-') ?></div>
            </div>
            <div class="detail-item">
              <div class="detail-label">
                <svg class="icon" viewBox="0 0 16 16" fill="none"><path d="M13 2h-1V1h-2v1H6V1H4v1H3C1.9 2 1 2.9 1 4v10c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 12H3V7h10v7z" fill="#3D3D3D"/></svg>
                날짜
              </div>
              <div class="detail-value" id="featuredDate">
                <?= htmlspecialchars(date('Y.m.d', strtotime($calPopups[0]['start_date']))) ?>~<?= htmlspecialchars(date('Y.m.d', strtotime($calPopups[0]['end_date']))) ?>
              </div>
            </div>
            <button class="detail-link-btn" id="featuredBtn" onclick="location.href='popup_detail.php?id=<?= (int)$calPopups[0]['id'] ?>'">자세히 보기 →</button>
            <?php endif; ?>
          </div>

          <div class="carousel-controls">
            <div class="carousel-counter" id="calCounter">
              <?php if(!empty($calPopups)): ?>01 / <?= str_pad(count($calPopups),2,'0',STR_PAD_LEFT) ?><?php else: ?>- / -<?php endif; ?>
            </div>
            <button class="carousel-button disabled" id="calPrev" onclick="calNav(-1)">
              <svg viewBox="0 0 14 13" fill="none"><path d="M7 0.5L0.5 6.5L7 12.5" stroke="#333" stroke-width="1"/></svg>
            </button>
            <button class="carousel-button <?= count($calPopups) <= 1 ? 'disabled' : '' ?>" id="calNext" onclick="calNav(1)">
              <svg viewBox="0 0 14 13" fill="none"><path d="M7 0.5L13.5 6.5L7 12.5" stroke="#333" stroke-width="1"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>
    <!-- ── /캘린더 ── -->

  </div>

  <div style="margin-top:56px;" id="footer-container"></div>
  <script src="script.js"></script>
  <script>
  // ── 캘린더 팝업 데이터 (PHP → JS) ──────────────
  const CAL_POPUPS = <?= json_encode($calPopupsJson, JSON_UNESCAPED_UNICODE) ?>;
  let calIdx = 0;
  let _calClickedDay = null; // 클릭된 날짜 셀 추적

  function calRender(idx) {
    if (!CAL_POPUPS.length) return;
    const p = CAL_POPUPS[idx];
    // 이미지
    const imgEl = document.getElementById('featuredImg');
    if (imgEl) { imgEl.src = p.thumbnail; imgEl.alt = p.title; }
    // 제목/태그
    document.getElementById('featuredTitle').textContent = p.title;
    document.getElementById('featuredDday').textContent  = p.dday;
    const moodEl = document.getElementById('featuredMood');
    if (moodEl) moodEl.textContent = p.tags[0] || '';
    // 상세
    const locEl = document.getElementById('featuredLocation');
    const dtEl  = document.getElementById('featuredDate');
    const btnEl = document.getElementById('featuredBtn');
    if (locEl) locEl.textContent = p.location || '-';
    if (dtEl)  dtEl.textContent  = p.start.replace(/-/g,'.') + '~' + p.end.replace(/-/g,'.');
    if (btnEl) btnEl.onclick = () => location.href = 'popup_detail.php?id=' + p.id;
    // 카운터
    document.getElementById('calCounter').textContent =
      String(idx+1).padStart(2,'0') + ' / ' + String(CAL_POPUPS.length).padStart(2,'0');
    // 버튼 상태
    document.getElementById('calPrev').classList.toggle('disabled', idx === 0);
    document.getElementById('calNext').classList.toggle('disabled', idx === CAL_POPUPS.length - 1);
    // 캘린더 하이라이트 — 클릭된 날짜 셀만 표시
    document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('active-day'));
    if (_calClickedDay !== null) {
      const el = document.querySelector('.calendar-day[data-date="' + _calClickedDay + '"]');
      if (el) el.classList.add('active-day');
    }
    calIdx = idx;
  }

  function calNav(dir) {
    const next = calIdx + dir;
    if (next < 0 || next >= CAL_POPUPS.length) return;
    // 화살표 이동 시에는 클릭 하이라이트 초기화
    _calClickedDay = null;
    calRender(next);
  }

  function calSelectPopup(pid) {
    const idx = CAL_POPUPS.findIndex(p => p.id === pid);
    if (idx >= 0) {
      // 태그 클릭 시 해당 팝업의 시작일을 하이라이트
      _calClickedDay = CAL_POPUPS[idx].startDay;
      calRender(idx);
    }
  }

  function calDayClick(day) {
    // 해당 날짜에 시작/종료하는 팝업 중 첫 번째 선택
    const idx = CAL_POPUPS.findIndex(p => p.startDay === day || p.endDay === day);
    if (idx >= 0) {
      _calClickedDay = day; // 클릭한 날짜 셀만 하이라이트
      calRender(idx);
    }
  }

  // 초기 렌더 — 하이라이트 없이 시작
  if (CAL_POPUPS.length) {
    _calClickedDay = null;
    calRender(0);
  }
  </script>
</body>
</html>