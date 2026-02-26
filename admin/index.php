<?php
// ══════════════════════════════════════════════
//  소소팝업 관리자 — admin/index.php  (반응형)
// ══════════════════════════════════════════════
session_start();
require_once '../db.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

$search = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? 'all';
$where  = []; $params = [];
if ($search !== '') { $where[] = "(title LIKE ? OR location_text LIKE ?)"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; }
if ($filter === 'active')       $where[] = "is_active = 1 AND end_date >= CURDATE()";
elseif ($filter === 'inactive') $where[] = "is_active = 0";
elseif ($filter === 'ended')    $where[] = "end_date < CURDATE()";
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT *, DATEDIFF(end_date, CURDATE()) AS days_left FROM popups {$whereSQL} ORDER BY created_at DESC");
$stmt->execute($params);
$popups = $stmt->fetchAll();
$stats  = $pdo->query("SELECT COUNT(*) AS total, SUM(is_active=1 AND end_date>=CURDATE()) AS active, SUM(end_date<CURDATE()) AS ended, SUM(is_active=0) AS hidden FROM popups")->fetch();
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE popups SET is_active = 1 - is_active WHERE id = ?")->execute([(int)$_GET['toggle']]);
    $qs = http_build_query(array_filter(['status'=>$filter==='all'?null:$filter,'q'=>$search?:null]));
    header('Location: index.php' . ($qs ? '?'.$qs : '')); exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>소소팝업 관리자</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Apple SD Gothic Neo','Noto Sans KR',sans-serif;background:#f4f4f6;color:#111;min-height:100vh}
a{text-decoration:none;color:inherit}
button{font-family:inherit;cursor:pointer}
:root{--accent:#F75800;--sb:#111;--sbw:220px;--tbh:56px;--bth:60px;--r:12px;--sh:0 1px 6px rgba(0,0,0,.07)}

/* ── 레이아웃 ── */
.layout{display:flex;min-height:100vh}

/* ── 사이드바 ── */
.sidebar{width:var(--sbw);background:var(--sb);color:#fff;padding:28px 16px;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column}
.sb-logo{font-size:20px;font-weight:900;color:var(--accent);margin-bottom:3px}
.sb-sub{font-size:11px;color:#555;margin-bottom:28px}
.nav-item{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:8px;font-size:13px;color:#aaa;margin-bottom:2px;transition:.15s}
.nav-item:hover,.nav-item.on{background:var(--accent);color:#fff}
.nav-div{border:none;border-top:1px solid #222;margin:14px 0}
.sb-bot{margin-top:auto}
.logout-form button{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;border-radius:8px;background:none;border:none;font-size:13px;color:#666;transition:.15s}
.logout-form button:hover{color:#fff}

/* ── 모바일 탑바 ── */
.topbar{display:none;position:fixed;top:0;left:0;right:0;z-index:100;height:var(--tbh);background:var(--sb);align-items:center;justify-content:space-between;padding:0 16px}
.tb-logo{font-size:17px;font-weight:900;color:var(--accent)}
.tb-sub{font-size:11px;color:#555;margin-left:5px}
.tb-add{display:flex;align-items:center;gap:4px;padding:7px 14px;background:var(--accent);color:#fff;border-radius:20px;font-size:13px;font-weight:700;border:none}

/* ── 하단 탭바 ── */
.tabbar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:100;height:var(--bth);background:#fff;border-top:1px solid #ececec;justify-content:space-around;align-items:center}
.tab-btn{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 0;font-size:10px;color:#bbb;background:none;border:none;transition:.15s;width:100%}
.tab-btn.on{color:var(--accent)}
.tab-icon{font-size:20px;line-height:1.2}

/* ── 메인 ── */
.main{flex:1;padding:32px;min-width:0;overflow-x:auto}
.page-hd{margin-bottom:24px}
.page-title{font-size:22px;font-weight:800}
.page-sub{font-size:13px;color:#999;margin-top:4px}

/* ── 통계 ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px}
.stat-card{background:#fff;border-radius:var(--r);padding:18px 20px;box-shadow:var(--sh)}
.stat-val{font-size:30px;font-weight:900}
.stat-val.ac{color:var(--accent)}
.stat-lbl{font-size:11px;color:#bbb;margin-top:2px}

/* ── 툴바 ── */
.toolbar{display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.search-box{display:flex;align-items:center;background:#fff;border:1.5px solid #e8e8e8;border-radius:10px;padding:0 12px;gap:6px;flex:1;min-width:160px}
.search-box input{border:none;outline:none;padding:10px 0;font-size:13px;width:100%;background:transparent}
.filter-row{display:flex;gap:6px;flex-wrap:wrap}
.f-btn{padding:7px 13px;border-radius:20px;font-size:12px;font-weight:600;border:1.5px solid #e5e5e5;background:#fff;transition:.15s;white-space:nowrap}
.f-btn.on{border-color:var(--accent);background:var(--accent);color:#fff}
.add-btn-d{display:inline-flex;align-items:center;gap:5px;padding:9px 18px;background:var(--accent);color:#fff;border-radius:8px;font-size:13px;font-weight:700;border:none;white-space:nowrap}
.add-btn-d:hover{opacity:.85}

/* ── 데스크톱 테이블 ── */
.table-wrap{background:#fff;border-radius:var(--r);box-shadow:var(--sh);overflow:hidden}
table{width:100%;border-collapse:collapse}
thead tr{background:#fafafa}
th{padding:11px 14px;font-size:11px;font-weight:700;color:#bbb;text-align:left;border-bottom:1px solid #f0f0f0;white-space:nowrap}
td{padding:13px 14px;font-size:13px;border-bottom:1px solid #f7f7f7;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fffaf8}
.thumb-img{width:58px;height:38px;object-fit:cover;border-radius:6px;display:block}
.badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.badge.active{background:#e8f5e9;color:#388e3c}
.badge.inactive{background:#f5f5f5;color:#999}
.badge.ended{background:#fce4ec;color:#c62828}
.act-btns{display:flex;gap:5px}
.btn-sm{padding:4px 10px;border-radius:6px;font-size:11px;font-weight:700;border:1.5px solid;background:#fff}
.btn-e{border-color:#111;color:#111}.btn-e:hover{background:#111;color:#fff}
.btn-t{border-color:var(--accent);color:var(--accent)}.btn-t:hover{background:var(--accent);color:#fff}
.btn-d{border-color:#e53935;color:#e53935}.btn-d:hover{background:#e53935;color:#fff}
.empty-row td{text-align:center;color:#ccc;padding:48px;font-size:14px}

/* ── 모바일 카드 ── */
.mob-list{display:none;flex-direction:column;gap:10px}
.popup-card-row{background:#fff;border-radius:var(--r);box-shadow:var(--sh);overflow:hidden}
.pcr-top{display:flex;align-items:center;gap:12px;padding:12px 14px}
.pcr-thumb{width:64px;height:44px;object-fit:cover;border-radius:8px;flex-shrink:0;background:#eee;display:block}
.pcr-info{flex:1;min-width:0}
.pcr-title{font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pcr-meta{font-size:11px;color:#aaa;margin-top:3px}
.pcr-right{display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0}
.dday-val{font-size:13px;font-weight:900;color:var(--accent)}
.dday-val.end{color:#e53935}
.pcr-actions{display:flex;gap:6px;padding:0 14px 12px}
.mob-btn{flex:1;padding:9px 0;border-radius:8px;font-size:12px;font-weight:700;border:1.5px solid;background:#fff;text-align:center}
.mb-e{border-color:#111;color:#111}
.mb-t{border-color:var(--accent);color:var(--accent)}
.mb-d{border-color:#e53935;color:#e53935}

/* ── 반응형 ── */
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:768px){
  .sidebar{display:none}
  .topbar{display:flex}
  .tabbar{display:flex}
  .main{padding:calc(var(--tbh) + 14px) 14px calc(var(--bth) + 14px)}
  .page-hd{display:none}
  .stats-grid{grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:14px}
  .stat-card{padding:14px 16px}
  .stat-val{font-size:24px}
  .toolbar{flex-direction:column;align-items:stretch;gap:8px}
  .add-btn-d{display:none}
  .table-wrap{display:none}
  .mob-list{display:flex}
}
@media(max-width:380px){.stat-val{font-size:20px}.pcr-title{font-size:12px}}
</style>
</head>
<body>
<div class="layout">

<!-- ── 사이드바 ── -->
<aside class="sidebar">
  <div class="sb-logo">소소팝업</div>
  <div class="sb-sub">관리자 패널</div>
  <a href="index.php" class="nav-item on">📋 <span>팝업 목록</span></a>
  <a href="add.php"   class="nav-item">➕ <span>팝업 추가</span></a>
  <hr class="nav-div">
  <a href="../index.php" class="nav-item" target="_blank">🌐 <span>사이트 보기</span></a>
  <div class="sb-bot">
    <hr class="nav-div">
    <form method="post" action="login.php" class="logout-form">
      <button name="logout">🚪 <span>로그아웃</span></button>
    </form>
  </div>
</aside>

<!-- ── 모바일 탑바 ── -->
<header class="topbar">
  <div><span class="tb-logo">소소팝업</span><span class="tb-sub">관리자</span></div>
  <a href="add.php"><button class="tb-add">+ 추가</button></a>
</header>

<!-- ── 메인 ── -->
<main class="main">
  <div class="page-hd">
    <div class="page-title">팝업 관리</div>
    <div class="page-sub">총 <?= count($popups) ?>개 결과</div>
  </div>

  <!-- 통계 -->
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-val ac"><?= (int)$stats['total'] ?></div><div class="stat-lbl">전체</div></div>
    <div class="stat-card"><div class="stat-val"><?= (int)$stats['active'] ?></div><div class="stat-lbl">진행 중</div></div>
    <div class="stat-card"><div class="stat-val"><?= (int)$stats['ended'] ?></div><div class="stat-lbl">종료됨</div></div>
    <div class="stat-card"><div class="stat-val"><?= (int)$stats['hidden'] ?></div><div class="stat-lbl">숨김</div></div>
  </div>

  <!-- 툴바 -->
  <div class="toolbar">
    <form class="search-box" method="get" style="flex:1">
      <span>🔍</span>
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="제목 또는 장소 검색...">
      <?php if($filter!=='all'): ?><input type="hidden" name="status" value="<?= $filter ?>"><?php endif; ?>
    </form>
    <div class="filter-row">
      <?php foreach(['all'=>'전체','active'=>'진행중','ended'=>'종료','inactive'=>'숨김'] as $k=>$lbl): ?>
      <a href="?status=<?= $k ?><?= $search?'&q='.urlencode($search):'' ?>">
        <button class="f-btn <?= $filter===$k?'on':'' ?>"><?= $lbl ?></button>
      </a>
      <?php endforeach; ?>
    </div>
    <a href="add.php" class="add-btn-d">+ 새 팝업 추가</a>
  </div>

  <!-- 데스크톱 테이블 -->
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>썸네일</th><th>제목</th><th>기간</th><th>위치</th><th>D-Day</th><th>상태</th><th>액션</th></tr></thead>
      <tbody>
        <?php if(empty($popups)): ?>
        <tr class="empty-row"><td colspan="8">결과가 없습니다.</td></tr>
        <?php else: ?>
        <?php foreach($popups as $p):
          $dl=(int)$p['days_left'];
          if(!$p['is_active'])    $badge='<span class="badge inactive">숨김</span>';
          elseif($dl<0)           $badge='<span class="badge ended">종료</span>';
          else                    $badge='<span class="badge active">진행중</span>';
          $dt=$dl<0?'종료':($dl===0?'오늘마감':"D-{$dl}");
        ?>
        <tr>
          <td style="color:#bbb;font-size:12px"><?= $p['id'] ?></td>
          <td><img src="../<?= htmlspecialchars($p['thumbnail']) ?>" class="thumb-img" onerror="this.style.background='#eee'"></td>
          <td style="max-width:200px"><a href="../popup_detail.php?id=<?= $p['id'] ?>" target="_blank" style="font-weight:600;text-decoration:underline;text-underline-offset:3px"><?= htmlspecialchars(mb_strimwidth($p['title'],0,36,'…')) ?></a></td>
          <td style="white-space:nowrap;font-size:12px;color:#888"><?= date('Y.m.d',strtotime($p['start_date'])) ?><br>~<?= date('Y.m.d',strtotime($p['end_date'])) ?></td>
          <td style="max-width:160px;font-size:12px;color:#888"><?= htmlspecialchars(mb_strimwidth($p['location_text'],0,28,'…')) ?></td>
          <td style="font-weight:800;color:<?= $dl<0?'#e53935':'var(--accent)' ?>"><?= $dt ?></td>
          <td><?= $badge ?></td>
          <td>
            <div class="act-btns">
              <a href="edit.php?id=<?= $p['id'] ?>"><button class="btn-sm btn-e">수정</button></a>
              <a href="?toggle=<?= $p['id'] ?><?= $filter!=='all'?'&status='.$filter:'' ?><?= $search?'&q='.urlencode($search):'' ?>" onclick="return confirm('노출 상태를 변경할까요?')"><button class="btn-sm btn-t"><?= $p['is_active']?'숨김':'노출' ?></button></a>
              <a href="delete.php?id=<?= $p['id'] ?>" onclick="return confirm('삭제하면 복구 불가능합니다!')"><button class="btn-sm btn-d">삭제</button></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- 모바일 카드 -->
  <div class="mob-list">
    <?php if(empty($popups)): ?>
    <div style="text-align:center;color:#ccc;padding:48px 0;font-size:14px">결과가 없습니다.</div>
    <?php else: ?>
    <?php foreach($popups as $p):
      $dl=(int)$p['days_left'];
      if(!$p['is_active'])    $bm='<span class="badge inactive">숨김</span>';
      elseif($dl<0)           $bm='<span class="badge ended">종료</span>';
      else                    $bm='<span class="badge active">진행중</span>';
      $dt=$dl<0?'종료':($dl===0?'오늘마감':"D-{$dl}");
      $dc=$dl<0?'dday-val end':'dday-val';
      $dr=date('y.m.d',strtotime($p['start_date'])).' ~ '.date('y.m.d',strtotime($p['end_date']));
    ?>
    <div class="popup-card-row">
      <div class="pcr-top">
        <img src="../<?= htmlspecialchars($p['thumbnail']) ?>" class="pcr-thumb" onerror="this.style.background='#eee'">
        <div class="pcr-info">
          <div class="pcr-title"><?= htmlspecialchars(mb_strimwidth($p['title'],0,26,'…')) ?></div>
          <div class="pcr-meta"><?= $dr ?></div>
          <div class="pcr-meta"><?= htmlspecialchars(mb_strimwidth($p['location_text'],0,20,'…')) ?></div>
        </div>
        <div class="pcr-right">
          <span class="<?= $dc ?>"><?= $dt ?></span>
          <?= $bm ?>
        </div>
      </div>
      <div class="pcr-actions">
        <a href="edit.php?id=<?= $p['id'] ?>" style="flex:1"><button class="mob-btn mb-e" style="width:100%">✏️ 수정</button></a>
        <a href="?toggle=<?= $p['id'] ?><?= $filter!=='all'?'&status='.$filter:'' ?><?= $search?'&q='.urlencode($search):'' ?>" onclick="return confirm('노출 상태를 변경할까요?')" style="flex:1"><button class="mob-btn mb-t" style="width:100%"><?= $p['is_active']?'🙈 숨김':'👁️ 노출' ?></button></a>
        <a href="delete.php?id=<?= $p['id'] ?>" onclick="return confirm('삭제하면 복구 불가능합니다!')" style="flex:1"><button class="mob-btn mb-d" style="width:100%">🗑️ 삭제</button></a>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

</main>
</div>

<!-- 하단 탭바 -->
<nav class="tabbar">
  <button class="tab-btn on" onclick="location.href='index.php'"><span class="tab-icon">📋</span>목록</button>
  <button class="tab-btn" onclick="location.href='add.php'"><span class="tab-icon">➕</span>추가</button>
  <button class="tab-btn" onclick="location.href='../index.php'"><span class="tab-icon">🌐</span>사이트</button>
  <form method="post" action="login.php" style="flex:1">
    <button name="logout" class="tab-btn" style="width:100%"><span class="tab-icon">🚪</span>로그아웃</button>
  </form>
</nav>
</body>
</html>