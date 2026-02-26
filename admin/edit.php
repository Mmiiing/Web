<?php
// ══════════════════════════════════════════════
//  소소팝업 관리자 — admin/edit.php  (반응형)
// ══════════════════════════════════════════════
session_start();
require_once '../db.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }
$popup = $pdo->prepare("SELECT * FROM popups WHERE id = ?");
$popup->execute([$id]); $popup = $popup->fetch();
if (!$popup) { header('Location: index.php'); exit; }

$imgStmt = $pdo->prepare("SELECT * FROM popup_images WHERE popup_id = ? ORDER BY sort_order");
$imgStmt->execute([$id]); $detailImages = $imgStmt->fetchAll();

$errors = []; $success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']       ?? '');
    $start_date  = trim($_POST['start_date']  ?? '');
    $end_date    = trim($_POST['end_date']    ?? '');
    $location    = trim($_POST['location']    ?? '');
    $lat         = trim($_POST['lat']         ?? '');
    $lng         = trim($_POST['lng']         ?? '');
    $hours       = trim($_POST['hours']       ?? '');
    $fee         = trim($_POST['fee']         ?? '무료');
    $description = trim($_POST['description'] ?? '');
    $notices     = trim($_POST['notices']     ?? '');
    $source_url  = trim($_POST['source_url']  ?? '');
    $tags        = trim($_POST['tags']        ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    if (!$title)      $errors[] = '팝업 제목을 입력하세요.';
    if (!$start_date) $errors[] = '시작일을 입력하세요.';
    if (!$end_date)   $errors[] = '종료일을 입력하세요.';
    if (!$location)   $errors[] = '장소를 입력하세요.';

    $thumbPath = $popup['thumbnail'];
    if (!empty($_FILES['thumbnail']['name'])) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) { $errors[] = '썸네일: JPG, PNG, WEBP, GIF만 허용됩니다.'; }
        else {
            $fn = 'thumb_'.uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadDir.$fn)) {
                if (file_exists('../'.$popup['thumbnail'])) @unlink('../'.$popup['thumbnail']);
                $thumbPath = 'uploads/'.$fn;
            } else { $errors[] = '썸네일 업로드 실패.'; }
        }
    }

    $detailThumbPath = $popup['detail_thumbnail'] ?? '';
    if (!empty($_FILES['detail_thumbnail']['name'])) {
        $ext = strtolower(pathinfo($_FILES['detail_thumbnail']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) { $errors[] = '상세 썸네일: JPG, PNG, WEBP, GIF만 허용됩니다.'; }
        else {
            $fn = 'detail_thumb_'.uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['detail_thumbnail']['tmp_name'], '../uploads/'.$fn)) {
                if ($detailThumbPath && file_exists('../'.$detailThumbPath)) @unlink('../'.$detailThumbPath);
                $detailThumbPath = 'uploads/'.$fn;
            } else { $errors[] = '상세 썸네일 업로드 실패.'; }
        }
    }
    if (isset($_POST['delete_detail_thumbnail']) && empty($_FILES['detail_thumbnail']['name'])) {
        if ($detailThumbPath && file_exists('../'.$detailThumbPath)) @unlink('../'.$detailThumbPath);
        $detailThumbPath = '';
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE popups SET title=?,thumbnail=?,detail_thumbnail=?,start_date=?,end_date=?,location_text=?,location_lat=?,location_lng=?,operating_hours=?,admission_fee=?,description=?,notices=?,source_url=?,tags=?,is_active=? WHERE id=?")
            ->execute([$title,$thumbPath,$detailThumbPath?:null,$start_date,$end_date,$location,$lat?:null,$lng?:null,$hours,$fee,$description,$notices,$source_url,$tags,$is_active,$id]);

        if (!empty($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $imgId) {
                $imgId = (int)$imgId;
                $row = $pdo->prepare("SELECT image_path FROM popup_images WHERE id=? AND popup_id=?");
                $row->execute([$imgId,$id]); $row = $row->fetch();
                if ($row) { @unlink('../'.$row['image_path']); $pdo->prepare("DELETE FROM popup_images WHERE id=?")->execute([$imgId]); }
            }
        }
        if (!empty($_FILES['detail_images']['name'][0])) {
            $maxO = $pdo->prepare("SELECT MAX(sort_order) FROM popup_images WHERE popup_id=?");
            $maxO->execute([$id]); $order = (int)($maxO->fetchColumn()??-1)+1;
            foreach ($_FILES['detail_images']['tmp_name'] as $i=>$tmp) {
                if (!$tmp) continue;
                $ext = strtolower(pathinfo($_FILES['detail_images']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext,['jpg','jpeg','png','webp','gif'])) continue;
                $fn = 'detail_'.$id.'_'.uniqid().'.'.$ext;
                if (move_uploaded_file($tmp,'../uploads/'.$fn))
                    $pdo->prepare("INSERT INTO popup_images (popup_id,image_path,sort_order) VALUES (?,?,?)")->execute([$id,'uploads/'.$fn,$order++]);
            }
        }
        $popup = $pdo->prepare("SELECT * FROM popups WHERE id=?"); $popup->execute([$id]); $popup = $popup->fetch();
        $imgStmt->execute([$id]); $detailImages = $imgStmt->fetchAll();
        $success = true;
    }
}

$FORM_STYLE = <<<'CSS'

*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Apple SD Gothic Neo','Noto Sans KR',sans-serif;background:#f4f4f6;color:#111}
a{text-decoration:none;color:inherit}
button{font-family:inherit;cursor:pointer}
:root{--accent:#F75800;--sb:#111;--sbw:220px;--tbh:56px;--bth:60px;--r:12px;--sh:0 1px 6px rgba(0,0,0,.07)}
.layout{display:flex;min-height:100vh}
.sidebar{width:var(--sbw);background:var(--sb);color:#fff;padding:28px 16px;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column}
.sb-logo{font-size:20px;font-weight:900;color:var(--accent);margin-bottom:3px}
.sb-sub{font-size:11px;color:#555;margin-bottom:28px}
.nav-item{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:8px;font-size:13px;color:#aaa;margin-bottom:2px;transition:.15s}
.nav-item:hover,.nav-item.on{background:var(--accent);color:#fff}
.nav-div{border:none;border-top:1px solid #222;margin:14px 0}
.sb-bot{margin-top:auto}
.logout-form button{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;border-radius:8px;background:none;border:none;font-size:13px;color:#666;transition:.15s}
.logout-form button:hover{color:#fff}
.topbar{display:none;position:fixed;top:0;left:0;right:0;z-index:200;height:var(--tbh);background:var(--sb);align-items:center;justify-content:space-between;padding:0 16px}
.tb-title{font-size:15px;font-weight:700;color:#fff}
.tb-back{display:flex;align-items:center;gap:4px;padding:7px 12px;background:rgba(255,255,255,.12);color:#fff;border-radius:20px;font-size:13px;font-weight:600;border:none}
.tabbar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:100;height:var(--bth);background:#fff;border-top:1px solid #ececec;justify-content:space-around;align-items:center}
.tab-btn{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 0;font-size:10px;color:#bbb;background:none;border:none;transition:.15s;width:100%}
.tab-btn.on{color:var(--accent)}
.tab-icon{font-size:20px;line-height:1.2}
.main{flex:1;padding:32px;max-width:860px;min-width:0}
.page-hd{margin-bottom:24px}
.page-title{font-size:22px;font-weight:800}
.page-sub{font-size:13px;color:#999;margin-top:4px}
.form-card{background:#fff;border-radius:var(--r);padding:28px;box-shadow:var(--sh);margin-bottom:20px}
.form-card h3{font-size:15px;font-weight:800;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid #f0f0f0}
.form-group{margin-bottom:18px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
label{display:block;font-size:12px;font-weight:700;color:#555;margin-bottom:6px}
input[type=text],input[type=date],input[type=url],input[type=number],textarea{display:block;width:100%;padding:11px 14px;border:1.5px solid #e5e5e5;border-radius:8px;font-size:14px;outline:none;font-family:inherit;transition:border .2s}
input:focus,textarea:focus{border-color:var(--accent)}
textarea{resize:vertical;min-height:100px;line-height:1.7}
input[type=file]{border:none;padding:4px 0;font-size:13px}
.hint{font-size:11px;color:#bbb;margin-top:5px;line-height:1.5}
.req{color:var(--accent)}
.toggle-wrap{display:flex;align-items:center;gap:10px;padding:4px 0}
.toggle{width:44px;height:24px;background:#e5e5e5;border-radius:12px;position:relative;cursor:pointer;transition:background .2s;flex-shrink:0}
.toggle.on{background:var(--accent)}
.toggle::after{content:'';width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle.on::after{left:23px}
.toggle-lbl{font-size:13px;font-weight:600;color:#555}
.submit-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding-bottom:40px}
.btn-save{padding:13px 32px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700}
.btn-save:hover{opacity:.85}
.btn-cancel{padding:13px 20px;background:#fff;color:#555;border:1.5px solid #e5e5e5;border-radius:10px;font-size:14px}
.btn-preview{font-size:13px;color:var(--accent);margin-left:auto;white-space:nowrap}
.alert{padding:14px 16px;border-radius:10px;font-size:13px;margin-bottom:18px;line-height:1.6}
.alert.err{background:#fce4ec;color:#c62828}
.alert.ok{background:#e8f5e9;color:#388e3c}
.preview-thumb{width:100%;max-height:220px;object-fit:contain;border-radius:8px;margin-top:10px;display:none;background:#f5f5f5}
.current-thumb{width:100%;max-height:180px;object-fit:contain;border-radius:8px;margin-bottom:10px;background:#f5f5f5}
.del-check-label{display:flex;align-items:center;gap:6px;font-size:12px;color:#e53935;margin-top:8px;cursor:pointer;font-weight:600}
.del-check-label input{width:14px;height:14px;accent-color:#e53935;flex-shrink:0}
.img-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:10px;margin-top:10px}
.img-item{position:relative}
.img-item img{width:100%;height:68px;object-fit:cover;border-radius:6px;display:block}
.img-del-label{position:absolute;top:4px;right:4px;background:rgba(229,57,53,.85);border-radius:4px;padding:2px 5px;font-size:10px;color:#fff;cursor:pointer;font-weight:700}
.img-del-label input{display:none}
.img-item.marked img{opacity:.35}
.img-item.marked .img-del-label{background:#e53935}
@media(max-width:768px){
  .sidebar{display:none}
  .topbar{display:flex}
  .tabbar{display:flex}
  .main{padding:calc(var(--tbh)+14px) 14px calc(var(--bth)+20px);max-width:100%}
  .page-hd{display:none}
  .form-card{padding:18px 16px;border-radius:10px}
  .form-row{grid-template-columns:1fr}
  .btn-save{flex:1;padding:14px}
  .btn-cancel{flex:1;padding:14px;text-align:center}
  .btn-preview{display:none}
  .submit-row{position:sticky;bottom:calc(var(--bth));background:#f4f4f6;padding:12px 0 8px;margin:0 -14px;padding-left:14px;padding-right:14px;z-index:50}
}
@media(max-width:400px){
  input[type=text],input[type=date],input[type=url],input[type=number],textarea{font-size:16px}
}

CSS;
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>팝업 수정 — 소소팝업 관리자</title>
<style><?= $FORM_STYLE ?></style>
</head>
<body>
<div class="layout">

<!-- 사이드바 -->
<aside class="sidebar">
  <div class="sb-logo">소소팝업</div>
  <div class="sb-sub">관리자 패널</div>
  <a href="index.php" class="nav-item on">📋 팝업 목록</a>
  <a href="add.php"   class="nav-item">➕ 팝업 추가</a>
  <hr class="nav-div">
  <a href="../index.php" class="nav-item" target="_blank">🌐 사이트 보기</a>
  <div class="sb-bot"><hr class="nav-div">
    <form method="post" action="login.php" class="logout-form"><button name="logout">🚪 로그아웃</button></form>
  </div>
</aside>

<!-- 탑바 -->
<header class="topbar">
  <a href="index.php"><button class="tb-back">← 목록</button></a>
  <span class="tb-title">팝업 수정</span>
  <a href="../popup_detail.php?id=<?= $id ?>" target="_blank" style="font-size:12px;color:#F75800;font-weight:700">미리보기</a>
</header>

<!-- 메인 -->
<main class="main">
  <div class="page-hd">
    <div class="page-title">팝업 수정 <span style="color:var(--accent)">#<?= $id ?></span></div>
    <div class="page-sub"><?= htmlspecialchars($popup['title']) ?></div>
  </div>

  <?php if($success): ?>
  <div class="alert ok">✅ 수정되었습니다! <a href="../popup_detail.php?id=<?= $id ?>" target="_blank" style="font-weight:700;text-decoration:underline">상세 페이지 확인</a></div>
  <?php endif; ?>
  <?php if(!empty($errors)): ?>
  <div class="alert err"><?php foreach($errors as $e): ?>⚠️ <?= htmlspecialchars($e) ?><br><?php endforeach; ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">

    <!-- 기본 정보 -->
    <div class="form-card">
      <h3>📌 기본 정보</h3>
      <div class="form-group">
        <label>팝업 제목 <span class="req">*</span></label>
        <input type="text" name="title" value="<?= htmlspecialchars($popup['title']) ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>시작일</label>
          <input type="date" name="start_date" value="<?= $popup['start_date'] ?>" required>
        </div>
        <div class="form-group">
          <label>종료일</label>
          <input type="date" name="end_date" value="<?= $popup['end_date'] ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label>장소 <span class="req">*</span></label>
        <input type="text" name="location" value="<?= htmlspecialchars($popup['location_text']) ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>위도</label>
          <input type="number" name="lat" step="0.0000001" value="<?= $popup['location_lat'] ?>">
        </div>
        <div class="form-group">
          <label>경도</label>
          <input type="number" name="lng" step="0.0000001" value="<?= $popup['location_lng'] ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>태그 (쉼표 구분)</label>
          <input type="text" name="tags" value="<?= htmlspecialchars($popup['tags']??'') ?>">
        </div>
        <div class="form-group">
          <label>노출 여부</label>
          <div class="toggle-wrap">
            <div class="toggle <?= $popup['is_active']?'on':'' ?>" id="toggleEl" onclick="toggleActive()"></div>
            <span class="toggle-lbl" id="toggleLabel"><?= $popup['is_active']?'노출':'숨김' ?></span>
            <input type="hidden" name="is_active" id="isActiveInput" value="<?= $popup['is_active'] ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- 이미지 -->
    <div class="form-card">
      <h3>🖼️ 이미지</h3>

      <!-- 카드 썸네일 -->
      <div class="form-group">
        <label>카드용 썸네일 (현재)</label>
        <img src="../<?= htmlspecialchars($popup['thumbnail']) ?>" class="current-thumb" onerror="this.style.display='none'">
        <label>카드용 썸네일 교체 <span style="color:#aaa;font-weight:400">(비워두면 유지 · 가로형 16:9 권장)</span></label>
        <input type="file" name="thumbnail" accept="image/*" onchange="preview(this,'thumbPrev')">
        <img id="thumbPrev" class="preview-thumb" src="" alt="">
      </div>

      <!-- 상세 썸네일 -->
      <div class="form-group" style="border-top:1px solid #f5f5f5;padding-top:18px">
        <label>상세 페이지용 썸네일 (현재)</label>
        <?php if(!empty($popup['detail_thumbnail'])): ?>
          <img src="../<?= htmlspecialchars($popup['detail_thumbnail']) ?>" class="current-thumb" onerror="this.style.display='none'">
          <label class="del-check-label">
            <input type="checkbox" name="delete_detail_thumbnail" value="1">
            현재 상세 썸네일 삭제 (저장 시 카드 썸네일로 대체)
          </label>
        <?php else: ?>
          <p style="font-size:12px;color:#bbb;margin-bottom:8px">없음 — 카드 썸네일이 상세 페이지에도 사용됩니다.</p>
        <?php endif; ?>
        <label style="margin-top:12px">상세 썸네일 교체/추가 <span style="color:#aaa;font-weight:400">(세로형 포스터 등 비율 자유)</span></label>
        <input type="file" name="detail_thumbnail" accept="image/*" onchange="preview(this,'detailPrev')">
        <img id="detailPrev" class="preview-thumb" src="" alt="">
        <div class="hint">비워두면 카드 썸네일 그대로 사용.</div>
      </div>

      <!-- 기존 상세 이미지 -->
      <?php if(!empty($detailImages)): ?>
      <div class="form-group" style="border-top:1px solid #f5f5f5;padding-top:18px">
        <label>상세 이미지 (탭해서 삭제 선택)</label>
        <div class="img-grid">
          <?php foreach($detailImages as $img): ?>
          <div class="img-item" id="item-<?= $img['id'] ?>">
            <img src="../<?= htmlspecialchars($img['image_path']) ?>" alt="">
            <label class="img-del-label" onclick="markDel(<?= $img['id'] ?>)">
              <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>" id="chk<?= $img['id'] ?>">
              삭제
            </label>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="hint">삭제할 이미지를 탭하면 표시 → 저장 시 삭제됩니다.</div>
      </div>
      <?php endif; ?>

      <!-- 새 상세 이미지 -->
      <div class="form-group" style="border-top:1px solid #f5f5f5;padding-top:18px">
        <label>상세 이미지 추가</label>
        <input type="file" name="detail_images[]" accept="image/*" multiple>
      </div>
    </div>

    <!-- 운영 정보 -->
    <div class="form-card">
      <h3>⏰ 운영 정보</h3>
      <div class="form-group">
        <label>운영시간</label>
        <textarea name="hours"><?= htmlspecialchars($popup['operating_hours']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>입장료</label>
        <input type="text" name="fee" value="<?= htmlspecialchars($popup['admission_fee']??'무료') ?>">
      </div>
    </div>

    <!-- 소개 & 유의사항 -->
    <div class="form-card">
      <h3>📝 소개 & 유의사항</h3>
      <div class="form-group">
        <label>팝업스토어 소개글</label>
        <textarea name="description" style="min-height:140px"><?= htmlspecialchars($popup['description']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>유의사항</label>
        <textarea name="notices" style="min-height:140px"><?= htmlspecialchars($popup['notices']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>출처 URL</label>
        <input type="url" name="source_url" value="<?= htmlspecialchars($popup['source_url']??'') ?>">
      </div>
    </div>

    <div class="submit-row">
      <button type="submit" class="btn-save">변경사항 저장</button>
      <a href="index.php" class="btn-cancel">취소</a>
      <a href="../popup_detail.php?id=<?= $id ?>" target="_blank" class="btn-preview">🔗 미리보기</a>
    </div>
  </form>
</main>
</div>

<!-- 탭바 -->
<nav class="tabbar">
  <button class="tab-btn on" onclick="location.href='index.php'"><span class="tab-icon">📋</span>목록</button>
  <button class="tab-btn" onclick="location.href='add.php'"><span class="tab-icon">➕</span>추가</button>
  <button class="tab-btn" onclick="location.href='../index.php'"><span class="tab-icon">🌐</span>사이트</button>
  <form method="post" action="login.php" style="flex:1">
    <button name="logout" class="tab-btn" style="width:100%"><span class="tab-icon">🚪</span>로그아웃</button>
  </form>
</nav>

<script>
function toggleActive(){
  var el=document.getElementById('toggleEl'),input=document.getElementById('isActiveInput'),lbl=document.getElementById('toggleLabel');
  var on=el.classList.contains('on');
  el.classList.toggle('on',!on); input.value=on?'0':'1'; lbl.textContent=on?'숨김':'노출';
}
function preview(input,id){
  var p=document.getElementById(id);
  if(input.files&&input.files[0]){var r=new FileReader();r.onload=function(e){p.src=e.target.result;p.style.display='block'};r.readAsDataURL(input.files[0]);}
}
function markDel(id){
  var item=document.getElementById('item-'+id);
  var chk=document.getElementById('chk'+id);
  chk.checked=!chk.checked;
  item.classList.toggle('marked',chk.checked);
}
</script>
</body>
</html>