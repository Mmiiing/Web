<?php
// ══════════════════════════════════════════════════════════
//  소소팝업 관리자 — admin/dashboard.php  (섹션 관리 포함)
// ══════════════════════════════════════════════════════════
session_start();
require_once '../db.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

// ── AJAX: 섹션 플래그 토글 ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_toggle'])) {
    header('Content-Type: application/json');
    $id  = (int)($_POST['id'] ?? 0);
    $col = $_POST['col'] ?? '';
    $val = (int)($_POST['val'] ?? 0);
    $allowed = ['in_hero','in_soso_pick','in_hot','in_calendar','in_curated','in_explore_pick','in_various','is_active'];
    if (!$id || !in_array($col, $allowed)) { echo json_encode(['ok'=>false]); exit; }
    $pdo->prepare("UPDATE popups SET `{$col}`=? WHERE id=?")->execute([$val, $id]);
    echo json_encode(['ok'=>true]);
    exit;
}

// ── AJAX: 섹션 순서 변경 ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_order'])) {
    header('Content-Type: application/json');
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    if (is_array($ids)) {
        foreach ($ids as $order => $id) {
            $pdo->prepare("UPDATE popups SET section_order=? WHERE id=?")->execute([$order, (int)$id]);
        }
    }
    echo json_encode(['ok'=>true]);
    exit;
}

// ── 전체 팝업 목록 ──────────────────────────────────────
$allPopups = $pdo->query("
    SELECT id, title, thumbnail, start_date, end_date, tags,
           is_active, in_hero, in_soso_pick, in_hot, in_calendar,
           in_curated, in_explore_pick, in_various, section_order
    FROM popups ORDER BY section_order ASC, created_at DESC
")->fetchAll();

$today = date('Y-m-d');

function sectionBadge(array $p, string $col): string {
    $on = (int)$p[$col];
    return '<button class="sec-toggle '.($on?'on':'off').'" data-id="'.(int)$p['id'].'" data-col="'.$col.'" data-val="'.($on?0:1).'">'.($on?'✓':'+').'</button>';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>소소팝업 관리자</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Apple SD Gothic Neo','Noto Sans KR',sans-serif;background:#f4f4f6;color:#111;font-size:14px}
:root{--accent:#F75800;--sb:#111;--sbw:220px;--r:12px;--sh:0 1px 6px rgba(0,0,0,.07)}
a{text-decoration:none;color:inherit}
button{font-family:inherit;cursor:pointer}

/* 레이아웃 */
.layout{display:flex;min-height:100vh}
.sidebar{width:var(--sbw);background:var(--sb);color:#fff;padding:28px 16px;flex-shrink:0;
  position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column}
.sb-logo{font-size:20px;font-weight:900;color:var(--accent);margin-bottom:3px}
.sb-sub{font-size:11px;color:#555;margin-bottom:28px}
.nav-item{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:8px;
  font-size:13px;color:#aaa;margin-bottom:2px;transition:.15s;cursor:pointer;border:none;background:none;width:100%}
.nav-item:hover,.nav-item.on{background:var(--accent);color:#fff}
.nav-div{border:none;border-top:1px solid #222;margin:14px 0}
.sb-bot{margin-top:auto}
.logout-form button{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;
  border-radius:8px;background:none;border:none;font-size:13px;color:#666;transition:.15s}
.logout-form button:hover{color:#fff}
.main{flex:1;padding:32px;min-width:0;max-width:1200px}
.page-hd{margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}
.page-title{font-size:22px;font-weight:800}
.page-sub{font-size:13px;color:#999;margin-top:4px}

/* 탭 */
.tab-nav{display:flex;gap:4px;margin-bottom:24px;border-bottom:2px solid #eee;flex-wrap:wrap}
.tab-btn-nav{padding:10px 18px;border:none;background:none;font-size:13px;font-weight:600;
  color:#999;border-bottom:2px solid transparent;margin-bottom:-2px;cursor:pointer;transition:.15s}
.tab-btn-nav.on{color:var(--accent);border-bottom-color:var(--accent)}

/* 패널 */
.tab-panel{display:none}
.tab-panel.on{display:block}

/* 섹션 관리 카드 */
.section-card{background:#fff;border-radius:var(--r);padding:20px 24px;box-shadow:var(--sh);margin-bottom:20px}
.section-card h3{font-size:15px;font-weight:800;margin-bottom:6px;display:flex;align-items:center;gap:8px}
.section-desc{font-size:12px;color:#aaa;margin-bottom:16px}
.section-limit{font-size:11px;background:#fff5f0;color:var(--accent);padding:3px 8px;border-radius:20px;font-weight:600}

/* 섹션 팝업 슬롯 */
.slot-list{display:flex;flex-direction:column;gap:8px}
.slot-item{display:flex;align-items:center;gap:12px;padding:10px 14px;
  background:#fafafa;border-radius:8px;border:1px solid #f0f0f0;transition:.15s}
.slot-item:hover{border-color:#ddd}
.slot-drag-handle{color:#ccc;font-size:18px;cursor:grab;flex-shrink:0;user-select:none}
.slot-drag-handle:active{cursor:grabbing}
.slot-thumb{width:52px;height:38px;object-fit:cover;border-radius:6px;background:#eee;flex-shrink:0}
.slot-info{flex:1;min-width:0}
.slot-title{font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.slot-date{font-size:11px;color:#aaa;margin-top:2px}
.slot-remove{width:26px;height:26px;border-radius:50%;border:none;background:#fee;
  color:#c00;font-size:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.slot-remove:hover{background:#fcc}
.slot-add-row{margin-top:10px}
.slot-add-select{width:100%;padding:10px 12px;border:1.5px dashed #ddd;border-radius:8px;
  font-size:13px;color:#555;background:#fafafa;cursor:pointer}
.slot-add-select:focus{outline:none;border-color:var(--accent)}

/* 전체 팝업 테이블 */
.popup-table-wrap{background:#fff;border-radius:var(--r);box-shadow:var(--sh);overflow:hidden}
.popup-table{width:100%;border-collapse:collapse}
.popup-table th{background:#f7f7f7;padding:10px 12px;font-size:12px;font-weight:700;
  color:#888;text-align:left;border-bottom:1px solid #eee;white-space:nowrap}
.popup-table td{padding:10px 12px;border-bottom:1px solid #f5f5f5;vertical-align:middle}
.popup-table tr:last-child td{border-bottom:none}
.popup-table tr:hover td{background:#fafafa}
.pop-thumb-sm{width:44px;height:32px;object-fit:cover;border-radius:5px;background:#eee;display:block}
.pop-title-cell{font-weight:600;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pop-date-cell{font-size:12px;color:#999;white-space:nowrap}

/* 섹션 토글 버튼 */
.sec-toggle{width:22px;height:22px;border-radius:4px;border:1.5px solid #ddd;background:#fff;
  font-size:11px;font-weight:700;color:#ccc;transition:.15s;display:flex;align-items:center;justify-content:center}
.sec-toggle.on{background:#F75800;border-color:#F75800;color:#fff}
.sec-toggle:hover{border-color:#F75800}
.section-cols{display:flex;gap:6px;flex-wrap:wrap}

/* 상태 배지 */
.badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700}
.badge-active{background:#e8f5e9;color:#388e3c}
.badge-inactive{background:#eee;color:#999}
.badge-end{background:#fee;color:#c00}
.badge-soon{background:#fff5f0;color:#F75800}

/* 버튼 */
.btn-add{padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:8px;
  font-size:13px;font-weight:700;display:flex;align-items:center;gap:6px}
.btn-add:hover{opacity:.85}
.btn-edit{padding:5px 12px;background:#f4f4f6;border:1px solid #e5e5e5;border-radius:6px;
  font-size:12px;font-weight:600;color:#555}
.btn-edit:hover{background:#eee}
.btn-del{padding:5px 10px;background:#fee;border:1px solid #fcc;border-radius:6px;
  font-size:12px;font-weight:600;color:#c00}
.btn-del:hover{background:#fdd}

/* 통계 카드 */
.stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px;margin-bottom:24px}
.stat-card{background:#fff;border-radius:var(--r);padding:18px 20px;box-shadow:var(--sh)}
.stat-num{font-size:28px;font-weight:900;color:var(--accent)}
.stat-label{font-size:12px;color:#aaa;margin-top:4px}

/* 토스트 */
.toast{position:fixed;bottom:24px;right:24px;background:#111;color:#fff;padding:12px 18px;
  border-radius:10px;font-size:13px;font-weight:600;opacity:0;transition:opacity .3s;z-index:999;pointer-events:none}
.toast.show{opacity:1}

/* 반응형 */
@media(max-width:768px){
  .sidebar{display:none}
  .main{padding:16px}
  .popup-table th:nth-child(n+5),.popup-table td:nth-child(n+5){display:none}
}
</style>
</head>
<body>
<div class="layout">

<!-- 사이드바 -->
<aside class="sidebar">
  <div class="sb-logo">소소팝업</div>
  <div class="sb-sub">관리자 패널</div>
  <nav>
    <button class="nav-item on" onclick="switchTab('overview')">📊 대시보드</button>
    <button class="nav-item" onclick="switchTab('sections')">🗂️ 섹션 관리</button>
    <button class="nav-item" onclick="switchTab('popups')">📋 전체 팝업</button>
    <hr class="nav-div">
    <button class="nav-item" onclick="location.href='add.php'">➕ 팝업 추가</button>
    <button class="nav-item" onclick="location.href='../index.php'" target="_blank">🌐 사이트 보기</button>
  </nav>
  <div class="sb-bot">
    <form method="post" action="login.php" class="logout-form">
      <button name="logout">🚪 로그아웃</button>
    </form>
  </div>
</aside>

<main class="main">
  <div class="page-hd">
    <div>
      <div class="page-title">관리자 대시보드</div>
      <div class="page-sub">팝업 및 섹션을 관리하세요</div>
    </div>
    <a href="add.php"><button class="btn-add">➕ 팝업 추가</button></a>
  </div>

  <!-- 탭 네비 -->
  <div class="tab-nav">
    <button class="tab-btn-nav on" onclick="switchTab('overview')">📊 개요</button>
    <button class="tab-btn-nav" onclick="switchTab('sections')">🗂️ 섹션 관리</button>
    <button class="tab-btn-nav" onclick="switchTab('popups')">📋 전체 팝업</button>
  </div>

  <!-- ═══ 탭 1: 개요 ═══ -->
  <div class="tab-panel on" id="tab-overview">
    <?php
    $total   = count($allPopups);
    $active  = count(array_filter($allPopups, fn($p) => $p['is_active'] && $p['end_date'] >= $today));
    $ending  = count(array_filter($allPopups, fn($p) => $p['is_active'] && $p['end_date'] >= $today && $p['end_date'] <= date('Y-m-d', strtotime('+7 days'))));
    $expired = count(array_filter($allPopups, fn($p) => $p['end_date'] < $today));
    ?>
    <div class="stats-row">
      <div class="stat-card"><div class="stat-num"><?= $total ?></div><div class="stat-label">전체 팝업</div></div>
      <div class="stat-card"><div class="stat-num" style="color:#388e3c"><?= $active ?></div><div class="stat-label">진행 중</div></div>
      <div class="stat-card"><div class="stat-num"><?= $ending ?></div><div class="stat-label">7일 내 종료</div></div>
      <div class="stat-card"><div class="stat-num" style="color:#aaa"><?= $expired ?></div><div class="stat-label">종료됨</div></div>
    </div>

    <!-- 최근 팝업 -->
    <div class="section-card">
      <h3>🕐 최근 등록 팝업</h3>
      <div class="popup-table-wrap">
        <table class="popup-table">
          <thead><tr>
            <th>썸네일</th><th>제목</th><th>기간</th><th>상태</th><th>관리</th>
          </tr></thead>
          <tbody>
          <?php foreach (array_slice($allPopups, 0, 8) as $p):
            if ($p['end_date'] < $today) { $bs='badge-end'; $bl='종료'; }
            elseif (!$p['is_active']) { $bs='badge-inactive'; $bl='숨김'; }
            elseif ($p['start_date'] > $today) { $bs='badge-soon'; $bl='예정'; }
            else { $bs='badge-active'; $bl='진행중'; }
          ?>
          <tr>
            <td><img class="pop-thumb-sm" src="../<?= htmlspecialchars($p['thumbnail']) ?>" onerror="this.src='../images/placeholder.jpg'" alt=""></td>
            <td class="pop-title-cell"><?= htmlspecialchars($p['title']) ?></td>
            <td class="pop-date-cell"><?= htmlspecialchars(substr($p['start_date'],0,10)) ?> ~ <?= htmlspecialchars(substr($p['end_date'],0,10)) ?></td>
            <td><span class="badge <?= $bs ?>"><?= $bl ?></span></td>
            <td><a href="edit.php?id=<?= (int)$p['id'] ?>"><button class="btn-edit">수정</button></a></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ═══ 탭 2: 섹션 관리 ═══ -->
  <div class="tab-panel" id="tab-sections">
    <p style="font-size:13px;color:#888;margin-bottom:20px;">각 섹션에 표시할 팝업을 선택하세요. 드래그로 순서를 조정할 수 있습니다.</p>

    <?php
    $sections = [
      'in_hero'         => ['🏠 히어로 섹션 (메인 우측 카드)', '메인 히어로 우측에 표시. 최대 4개.', 4],
      'in_soso_pick'    => ['⭐ 소소 PICK 팝업 (메인)', '메인 소소PICK 섹션에 표시. 최대 5개.', 5],
      'in_hot'          => ['🔥 인기팝업 (메인)', '메인 인기팝업 섹션에 표시. 최대 5개.', 5],
      'in_calendar'     => ['📅 캘린더 팝업 (메인)', '메인 캘린더에 표시. 이번달 팝업만 보임.', 20],
      'in_curated'      => ['✨ 위클리 큐레이션 (Explore)', 'Explore 상단 캐러셀에 표시. 최대 5개.', 5],
      'in_explore_pick' => ['⭐ 소소PICK (Explore)', 'Explore 소소PICK 섹션. 1번=메인 픽, 2번=서브 상세.', 2],
      'in_various'      => ['🎲 이런팝업 저런팝업 (Explore)', 'Explore 하단 카드 그리드. 최대 5개.', 5],
    ];

    foreach ($sections as $col => [$title, $desc, $limit]):
      $inSection = array_filter($allPopups, fn($p) => (int)$p[$col] === 1);
      usort($inSection, fn($a,$b) => $a['section_order'] <=> $b['section_order']);
      $notInSection = array_filter($allPopups, fn($p) => (int)$p[$col] === 0 && $p['end_date'] >= $today && $p['is_active']);
    ?>
    <div class="section-card">
      <h3>
        <?= $title ?>
        <span class="section-limit"><?= count($inSection) ?>/<?= $limit ?>개</span>
      </h3>
      <div class="section-desc"><?= $desc ?></div>

      <!-- 현재 섹션에 있는 팝업 (드래그 정렬) -->
      <div class="slot-list" id="slot-<?= $col ?>" data-col="<?= $col ?>">
        <?php foreach ($inSection as $p): ?>
        <div class="slot-item" draggable="true" data-id="<?= (int)$p['id'] ?>">
          <span class="slot-drag-handle">⠿</span>
          <img class="slot-thumb"
               src="../<?= htmlspecialchars($p['thumbnail']) ?>"
               onerror="this.src='../images/placeholder.jpg'" alt="">
          <div class="slot-info">
            <div class="slot-title"><?= htmlspecialchars($p['title']) ?></div>
            <div class="slot-date"><?= htmlspecialchars(substr($p['start_date'],0,10)) ?> ~ <?= htmlspecialchars(substr($p['end_date'],0,10)) ?></div>
          </div>
          <button class="slot-remove" onclick="removeFromSection(<?= (int)$p['id'] ?>, '<?= $col ?>', this)" title="섹션에서 제거">✕</button>
        </div>
        <?php endforeach; ?>
        <?php if (empty($inSection)): ?>
        <div style="padding:18px;text-align:center;color:#ccc;font-size:13px;" id="empty-<?= $col ?>">
          아직 배정된 팝업이 없어요. 아래에서 추가하세요.
        </div>
        <?php endif; ?>
      </div>

      <!-- 팝업 추가 셀렉트 -->
      <?php if (count($inSection) < $limit): ?>
      <div class="slot-add-row">
        <select class="slot-add-select" onchange="addToSection(this, '<?= $col ?>')">
          <option value="">+ 팝업 추가하기</option>
          <?php foreach ($notInSection as $p): ?>
          <option value="<?= (int)$p['id'] ?>"
                  data-title="<?= htmlspecialchars($p['title']) ?>"
                  data-thumb="<?= htmlspecialchars($p['thumbnail']) ?>"
                  data-start="<?= htmlspecialchars($p['start_date']) ?>"
                  data-end="<?= htmlspecialchars($p['end_date']) ?>">
            <?= htmlspecialchars($p['title']) ?> (<?= substr($p['end_date'],0,10) ?> 종료)
          </option>
          <?php endforeach; ?>
          <?php if (empty($notInSection)): ?>
          <option disabled>추가 가능한 팝업이 없습니다</option>
          <?php endif; ?>
        </select>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ═══ 탭 3: 전체 팝업 ═══ -->
  <div class="tab-panel" id="tab-popups">
    <div class="popup-table-wrap">
      <table class="popup-table">
        <thead><tr>
          <th>썸네일</th>
          <th>제목</th>
          <th>기간</th>
          <th>히어로</th>
          <th>소소PICK</th>
          <th>인기</th>
          <th>캘린더</th>
          <th>큐레이션</th>
          <th>E.PICK</th>
          <th>이런저런</th>
          <th>노출</th>
          <th>관리</th>
        </tr></thead>
        <tbody>
        <?php foreach ($allPopups as $p):
          if ($p['end_date'] < $today) { $bs='badge-end'; $bl='종료'; }
          elseif (!$p['is_active']) { $bs='badge-inactive'; $bl='숨김'; }
          elseif ($p['start_date'] > $today) { $bs='badge-soon'; $bl='예정'; }
          else { $bs='badge-active'; $bl='진행중'; }
        ?>
        <tr id="row-<?= (int)$p['id'] ?>">
          <td><img class="pop-thumb-sm" src="../<?= htmlspecialchars($p['thumbnail']) ?>" onerror="this.src='../images/placeholder.jpg'" alt=""></td>
          <td class="pop-title-cell" title="<?= htmlspecialchars($p['title']) ?>"><?= htmlspecialchars($p['title']) ?></td>
          <td class="pop-date-cell"><?= substr($p['start_date'],0,10) ?>~<?= substr($p['end_date'],0,10) ?></td>
          <td><?= sectionBadge($p,'in_hero') ?></td>
          <td><?= sectionBadge($p,'in_soso_pick') ?></td>
          <td><?= sectionBadge($p,'in_hot') ?></td>
          <td><?= sectionBadge($p,'in_calendar') ?></td>
          <td><?= sectionBadge($p,'in_curated') ?></td>
          <td><?= sectionBadge($p,'in_explore_pick') ?></td>
          <td><?= sectionBadge($p,'in_various') ?></td>
          <td>
            <button class="sec-toggle <?= $p['is_active']?'on':'off' ?>"
                    data-id="<?= (int)$p['id'] ?>" data-col="is_active"
                    data-val="<?= $p['is_active']?0:1 ?>">
              <?= $p['is_active']?'✓':'+' ?>
            </button>
          </td>
          <td style="display:flex;gap:4px">
            <a href="edit.php?id=<?= (int)$p['id'] ?>"><button class="btn-edit">수정</button></a>
            <button class="btn-del" onclick="deletePop(<?= (int)$p['id'] ?>)">삭제</button>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div>

<div class="toast" id="toast"></div>

<script>
// ── 탭 전환 ──────────────────────────────────────────────
function switchTab(name) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('on'));
  document.querySelectorAll('.tab-btn-nav').forEach(b => b.classList.remove('on'));
  document.getElementById('tab-'+name).classList.add('on');
  const navMap = {overview:0, sections:1, popups:2};
  document.querySelectorAll('.tab-btn-nav')[navMap[name]]?.classList.add('on');
  // 사이드바도
  document.querySelectorAll('.nav-item').forEach((n,i) => n.classList.toggle('on', i===navMap[name]));
}

// ── 토스트 ───────────────────────────────────────────────
function toast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2000);
}

// ── 섹션 토글 버튼 (전체 팝업 탭) ───────────────────────
document.addEventListener('click', e => {
  const btn = e.target.closest('.sec-toggle');
  if (!btn) return;
  const id = btn.dataset.id, col = btn.dataset.col, val = parseInt(btn.dataset.val);
  fetch('', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: `ajax_toggle=1&id=${id}&col=${col}&val=${val}`})
    .then(r=>r.json()).then(d => {
      if (d.ok) {
        btn.classList.toggle('on', val === 1);
        btn.classList.toggle('off', val === 0);
        btn.textContent = val === 1 ? '✓' : '+';
        btn.dataset.val = val === 1 ? 0 : 1;
        toast('저장되었습니다 ✓');
      }
    });
});

// ── 섹션 관리: 팝업 추가 ─────────────────────────────────
function addToSection(select, col) {
  const opt = select.options[select.selectedIndex];
  const id = parseInt(opt.value);
  if (!id) return;
  // DB 업데이트
  fetch('', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: `ajax_toggle=1&id=${id}&col=${col}&val=1`})
    .then(r=>r.json()).then(d => {
      if (d.ok) {
        // 빈 메시지 제거
        const emptyEl = document.getElementById('empty-'+col);
        if (emptyEl) emptyEl.remove();
        // 슬롯 추가
        const list = document.getElementById('slot-'+col);
        const item = document.createElement('div');
        item.className = 'slot-item';
        item.draggable = true;
        item.dataset.id = id;
        item.innerHTML = `
          <span class="slot-drag-handle">⠿</span>
          <img class="slot-thumb" src="../${opt.dataset.thumb}" onerror="this.src='../images/placeholder.jpg'" alt="">
          <div class="slot-info">
            <div class="slot-title">${opt.dataset.title}</div>
            <div class="slot-date">${opt.dataset.start?.slice(0,10)} ~ ${opt.dataset.end?.slice(0,10)}</div>
          </div>
          <button class="slot-remove" onclick="removeFromSection(${id},'${col}',this)" title="섹션에서 제거">✕</button>
        `;
        list.appendChild(item);
        // 셀렉트에서 제거
        opt.remove();
        select.value = '';
        initDrag(list);
        toast('섹션에 추가되었습니다 ✓');
      }
    });
}

// ── 섹션 관리: 팝업 제거 ─────────────────────────────────
function removeFromSection(id, col, btn) {
  fetch('', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: `ajax_toggle=1&id=${id}&col=${col}&val=0`})
    .then(r=>r.json()).then(d => {
      if (d.ok) {
        const item = btn.closest('.slot-item');
        const list = item.parentElement;
        item.remove();
        if (!list.querySelector('.slot-item')) {
          const empty = document.createElement('div');
          empty.id = 'empty-'+col;
          empty.style = 'padding:18px;text-align:center;color:#ccc;font-size:13px;';
          empty.textContent = '아직 배정된 팝업이 없어요. 아래에서 추가하세요.';
          list.appendChild(empty);
        }
        toast('섹션에서 제거되었습니다');
      }
    });
}

// ── 팝업 삭제 ────────────────────────────────────────────
function deletePop(id) {
  if (!confirm('정말 삭제하시겠습니까? 이 작업은 되돌릴 수 없습니다.')) return;
  location.href = 'delete.php?id='+id;
}

// ── 드래그 정렬 ──────────────────────────────────────────
function initDrag(list) {
  let dragging = null;
  list.querySelectorAll('.slot-item').forEach(item => {
    item.addEventListener('dragstart', () => { dragging = item; item.style.opacity = '.4'; });
    item.addEventListener('dragend', () => {
      item.style.opacity = '';
      dragging = null;
      saveOrder(list);
    });
    item.addEventListener('dragover', e => {
      e.preventDefault();
      if (!dragging || dragging === item) return;
      const rect = item.getBoundingClientRect();
      const after = e.clientY > rect.top + rect.height / 2;
      list.insertBefore(dragging, after ? item.nextSibling : item);
    });
  });
}

function saveOrder(list) {
  const ids = [...list.querySelectorAll('.slot-item')].map(i => i.dataset.id);
  fetch('', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: `ajax_order=1&ids=${encodeURIComponent(JSON.stringify(ids))}`})
    .then(r=>r.json()).then(d => { if(d.ok) toast('순서가 저장되었습니다 ✓'); });
}

// 초기화
document.querySelectorAll('.slot-list').forEach(list => initDrag(list));
</script>
</body>
</html>