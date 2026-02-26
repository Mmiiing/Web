<?php
// ══════════════════════════════════════════════
//  소소팝업 관리자 — admin/add.php  (반응형)
// ══════════════════════════════════════════════
session_start();
require_once '../db.php';
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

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

    // 썸네일
    $thumbPath = '';
    if (!empty($_FILES['thumbnail']['name'])) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) { $errors[] = '썸네일: JPG, PNG, WEBP, GIF만 허용됩니다.'; }
        else {
            $fn = 'thumb_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadDir . $fn)) $thumbPath = 'uploads/' . $fn;
            else $errors[] = '썸네일 업로드 실패. uploads/ 폴더 권한을 확인하세요.';
        }
    } else { $errors[] = '썸네일 이미지를 선택하세요.'; }

    // 상세 썸네일
    $detailThumbPath = '';
    if (!empty($_FILES['detail_thumbnail']['name'])) {
        $uploadDir = '../uploads/';
        $ext = strtolower(pathinfo($_FILES['detail_thumbnail']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) { $errors[] = '상세 썸네일: JPG, PNG, WEBP, GIF만 허용됩니다.'; }
        else {
            $fn = 'detail_thumb_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['detail_thumbnail']['tmp_name'], '../uploads/' . $fn)) $detailThumbPath = 'uploads/' . $fn;
            else $errors[] = '상세 썸네일 업로드 실패.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO popups (title,thumbnail,detail_thumbnail,start_date,end_date,location_text,location_lat,location_lng,operating_hours,admission_fee,description,notices,source_url,tags,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$title,$thumbPath,$detailThumbPath?:null,$start_date,$end_date,$location,$lat?:null,$lng?:null,$hours,$fee,$description,$notices,$source_url,$tags,$is_active]);
        $newId = $pdo->lastInsertId();

        if (!empty($_FILES['detail_images']['name'][0])) {
            $order = 0;
            foreach ($_FILES['detail_images']['tmp_name'] as $i => $tmp) {
                if (!$tmp) continue;
                $ext = strtolower(pathinfo($_FILES['detail_images']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) continue;
                $fn = 'detail_'.$newId.'_'.uniqid().'.'.$ext;
                if (move_uploaded_file($tmp, '../uploads/'.$fn))
                    $pdo->prepare("INSERT INTO popup_images (popup_id,image_path,sort_order) VALUES (?,?,?)")->execute([$newId,'uploads/'.$fn,$order++]);
            }
        }
        $success = true;
    }
}

$FORM_STYLE = <<<'CSS'

/* ══ 리셋 ══ */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Apple SD Gothic Neo','Noto Sans KR',sans-serif;background:#f4f4f6;color:#111}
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
.topbar{display:none;position:fixed;top:0;left:0;right:0;z-index:200;height:var(--tbh);background:var(--sb);align-items:center;justify-content:space-between;padding:0 16px}
.tb-title{font-size:15px;font-weight:700;color:#fff}
.tb-back{display:flex;align-items:center;gap:4px;padding:7px 12px;background:rgba(255,255,255,.12);color:#fff;border-radius:20px;font-size:13px;font-weight:600;border:none}

/* ── 하단 탭바 ── */
.tabbar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:100;height:var(--bth);background:#fff;border-top:1px solid #ececec;justify-content:space-around;align-items:center}
.tab-btn{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 0;font-size:10px;color:#bbb;background:none;border:none;transition:.15s;width:100%}
.tab-btn.on{color:var(--accent)}
.tab-icon{font-size:20px;line-height:1.2}

/* ── 메인 ── */
.main{flex:1;padding:32px;max-width:860px;min-width:0}
.page-hd{margin-bottom:24px}
.page-title{font-size:22px;font-weight:800}
.page-sub{font-size:13px;color:#999;margin-top:4px}

/* ── 폼 카드 ── */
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

/* ── 토글 ── */
.toggle-wrap{display:flex;align-items:center;gap:10px;padding:4px 0}
.toggle{width:44px;height:24px;background:#e5e5e5;border-radius:12px;position:relative;cursor:pointer;transition:background .2s;flex-shrink:0}
.toggle.on{background:var(--accent)}
.toggle::after{content:'';width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.toggle.on::after{left:23px}
.toggle-lbl{font-size:13px;font-weight:600;color:#555}

/* ── 버튼 ── */
.submit-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding-bottom:40px}
.btn-save{padding:13px 32px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700}
.btn-save:hover{opacity:.85}
.btn-cancel{padding:13px 20px;background:#fff;color:#555;border:1.5px solid #e5e5e5;border-radius:10px;font-size:14px}

/* ── 알림 ── */
.alert{padding:14px 16px;border-radius:10px;font-size:13px;margin-bottom:18px;line-height:1.6}
.alert.err{background:#fce4ec;color:#c62828}
.alert.ok{background:#e8f5e9;color:#388e3c}

/* ── 이미지 미리보기 ── */
.preview-thumb{width:100%;max-height:220px;object-fit:contain;border-radius:8px;margin-top:10px;display:none;background:#f5f5f5}
.current-thumb{width:100%;max-height:180px;object-fit:contain;border-radius:8px;margin-bottom:10px;background:#f5f5f5}

/* ── 이미지 그리드 ── */
.img-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:10px;margin-top:10px}
.img-item{position:relative}
.img-item img{width:100%;height:72px;object-fit:cover;border-radius:6px;display:block}
.img-item label{position:absolute;top:4px;right:4px;background:rgba(0,0,0,.5);border-radius:4px;padding:2px 4px;cursor:pointer}
.img-item input[type=checkbox]{width:14px;height:14px;accent-color:#e53935}

/* ── 반응형 ── */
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
  .submit-row{position:sticky;bottom:calc(var(--bth));background:#f4f4f6;padding:12px 0 8px;margin:0 -14px;padding-left:14px;padding-right:14px;z-index:50}
}
@media(max-width:400px){
  .form-card h3{font-size:14px}
  input[type=text],input[type=date],input[type=url],input[type=number],textarea{font-size:16px}
}

CSS;

?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>팝업 추가 — 소소팝업 관리자</title>
<style><?= $FORM_STYLE ?></style>
</head>
<body>
<div class="layout">

<!-- 사이드바 -->
<aside class="sidebar">
  <div class="sb-logo">소소팝업</div>
  <div class="sb-sub">관리자 패널</div>
  <a href="index.php" class="nav-item">📋 팝업 목록</a>
  <a href="add.php"   class="nav-item on">➕ 팝업 추가</a>
  <hr class="nav-div">
  <a href="../index.php" class="nav-item" target="_blank">🌐 사이트 보기</a>
  <div class="sb-bot"><hr class="nav-div">
    <form method="post" action="login.php" class="logout-form"><button name="logout">🚪 로그아웃</button></form>
  </div>
</aside>

<!-- 탑바 -->
<header class="topbar">
  <a href="index.php"><button class="tb-back">← 목록</button></a>
  <span class="tb-title">새 팝업 추가</span>
  <div style="width:60px"></div>
</header>

<!-- 메인 -->
<main class="main">
  <div class="page-hd">
    <div class="page-title">새 팝업 추가</div>
    <div class="page-sub">팝업스토어 정보를 입력하고 저장하세요.</div>
  </div>

  <?php if($success): ?>
  <div class="alert ok">✅ 팝업이 등록되었습니다! <a href="index.php" style="font-weight:700;text-decoration:underline">목록으로 가기</a></div>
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
        <input type="text" name="title" value="<?= htmlspecialchars($_POST['title']??'') ?>" placeholder="예) 장송의 프리렌전 팝업" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>시작일 <span class="req">*</span></label>
          <input type="date" name="start_date" value="<?= htmlspecialchars($_POST['start_date']??'') ?>" required>
        </div>
        <div class="form-group">
          <label>종료일 <span class="req">*</span></label>
          <input type="date" name="end_date" value="<?= htmlspecialchars($_POST['end_date']??'') ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label>장소 <span class="req">*</span></label>
        <input type="text" name="location" value="<?= htmlspecialchars($_POST['location']??'') ?>" placeholder="예) AK plaza 홍대 4F (서울특별시 마포구 양화로188)" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>위도 (카카오맵용)</label>
          <input type="number" name="lat" step="0.0000001" value="<?= htmlspecialchars($_POST['lat']??'') ?>" placeholder="예) 37.5562">
          <div class="hint">maps.kakao.com → 원하는 위치 우클릭 → 좌표 확인</div>
        </div>
        <div class="form-group">
          <label>경도 (카카오맵용)</label>
          <input type="number" name="lng" step="0.0000001" value="<?= htmlspecialchars($_POST['lng']??'') ?>" placeholder="예) 126.9239">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>태그 (쉼표 구분)</label>
          <input type="text" name="tags" value="<?= htmlspecialchars($_POST['tags']??'') ?>" placeholder="예) 애니메이션,유쾌한">
        </div>
        <div class="form-group">
          <label>노출 여부</label>
          <div class="toggle-wrap">
            <div class="toggle <?= (!isset($_POST['is_active'])||$_POST['is_active'])?'on':'' ?>" id="toggleEl" onclick="toggleActive()"></div>
            <span class="toggle-lbl" id="toggleLabel"><?= (!isset($_POST['is_active'])||$_POST['is_active'])?'노출':'숨김' ?></span>
            <input type="hidden" name="is_active" id="isActiveInput" value="<?= (!isset($_POST['is_active'])||$_POST['is_active'])?'1':'0' ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- 이미지 -->
    <div class="form-card">
      <h3>🖼️ 이미지</h3>
      <div class="form-group">
        <label>카드용 썸네일 <span class="req">*</span></label>
        <input type="file" name="thumbnail" accept="image/*" onchange="preview(this,'thumbPrev')">
        <img id="thumbPrev" class="preview-thumb" src="" alt="">
        <div class="hint">메인 카드에 표시되는 이미지. <strong>가로형 16:9 비율</strong> 권장.</div>
      </div>
      <div class="form-group">
        <label>상세 페이지용 썸네일 <span style="color:#aaa;font-weight:400">(선택)</span></label>
        <input type="file" name="detail_thumbnail" accept="image/*" onchange="preview(this,'detailPrev')">
        <img id="detailPrev" class="preview-thumb" src="" alt="">
        <div class="hint">상세 페이지 최상단에 표시. <strong>세로형 포스터</strong> 등 비율이 다른 경우 사용. 비워두면 카드 썸네일 사용.</div>
      </div>
      <div class="form-group">
        <label>상세 이미지 (여러 장 선택 가능)</label>
        <input type="file" name="detail_images[]" accept="image/*" multiple>
        <div class="hint">'사진 더보기'에 표시됩니다.</div>
      </div>
    </div>

    <!-- 운영 정보 -->
    <div class="form-card">
      <h3>⏰ 운영 정보</h3>
      <div class="form-group">
        <label>운영시간</label>
        <textarea name="hours" placeholder="예) 평일 11:00 ~ 22:00&#10;주말 및 공휴일 10:30 ~ 22:00 (입장마감 20:30)"><?= htmlspecialchars($_POST['hours']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>입장료</label>
        <input type="text" name="fee" value="<?= htmlspecialchars($_POST['fee']??'무료') ?>" placeholder="예) 무료 / 성인 5,000원">
      </div>
    </div>

    <!-- 소개 & 유의사항 -->
    <div class="form-card">
      <h3>📝 소개 & 유의사항</h3>
      <div class="form-group">
        <label>팝업스토어 소개글</label>
        <textarea name="description" style="min-height:140px" placeholder="팝업 소개, 특전 정보 등을 입력하세요."><?= htmlspecialchars($_POST['description']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>유의사항</label>
        <textarea name="notices" style="min-height:140px" placeholder="각 항목을 줄바꿈으로 구분하세요.&#10;- 유의사항 1&#10;- 유의사항 2"><?= htmlspecialchars($_POST['notices']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label>출처 URL (인스타그램 등)</label>
        <input type="url" name="source_url" value="<?= htmlspecialchars($_POST['source_url']??'') ?>" placeholder="https://www.instagram.com/...">
      </div>
    </div>

    <div class="submit-row">
      <button type="submit" class="btn-save">팝업 저장</button>
      <a href="index.php" class="btn-cancel">취소</a>
    </div>
  </form>
</main>
</div>

<!-- 탭바 -->
<nav class="tabbar">
  <button class="tab-btn" onclick="location.href='index.php'"><span class="tab-icon">📋</span>목록</button>
  <button class="tab-btn on"><span class="tab-icon">➕</span>추가</button>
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
</script>
</body>
</html>