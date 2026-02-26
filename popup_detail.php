<?php
// ══════════════════════════════════════════════
//  소소팝업 — popup_detail.php
//  팝업 ID를 받아서 동적으로 상세 페이지를 렌더링
//  URL 예시: popup_detail.php?id=3
// ══════════════════════════════════════════════

require_once 'db.php';

// ID 검증
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.html');
    exit;
}

// 팝업 기본 정보 조회
$stmt = $pdo->prepare("SELECT * FROM popups WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$popup = $stmt->fetch();

if (!$popup) {
    // 팝업이 없으면 메인으로
    header('Location: index.html');
    exit;
}

// 상세 이미지 조회
$imgStmt = $pdo->prepare("SELECT * FROM popup_images WHERE popup_id = ? ORDER BY sort_order ASC");
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();

// D-day 계산
$today     = new DateTime();
$startDate = new DateTime($popup['start_date']);
$endDate   = new DateTime($popup['end_date']);
$today->setTime(0,0,0);
$startDate->setTime(0,0,0);
$endDate->setTime(0,0,0);

if ($today < $startDate) {
    $diff    = $today->diff($startDate)->days;
    $ddayLabel = "오픈 D-{$diff}";
    $statusClass = 'tag-outline';
} elseif ($today <= $endDate) {
    $diff    = $today->diff($endDate)->days;
    $ddayLabel = $diff === 0 ? "오늘 마감" : "D-{$diff}";
    $statusClass = 'tag-fill';
} else {
    $ddayLabel = "종료";
    $statusClass = 'tag-fill';
}

// 태그 파싱
$tags = $popup['tags'] ? array_map('trim', explode(',', $popup['tags'])) : [];

// 상세 페이지용 썸네일: detail_thumbnail 우선, 없으면 기본 thumbnail 사용
$detailThumb    = !empty($popup['detail_thumbnail']) ? $popup['detail_thumbnail'] : $popup['thumbnail'];
$hasDetailThumb = !empty($popup['detail_thumbnail']); // 별도 상세 썸네일이 있는지 여부

// ★ 좌표 유효성 검사: 위도 -90~90, 경도 -180~180 범위 밖이면 지도 미표시
$lat = (float)($popup['location_lat'] ?? 0);
$lng = (float)($popup['location_lng'] ?? 0);
$validCoords = (
    $lat !== 0.0 && $lng !== 0.0 &&
    $lat >= -90  && $lat <= 90   &&
    $lng >= -180 && $lng <= 180
);

// 날짜 포맷
function formatKorDate(string $dateStr): string {
    $d = new DateTime($dateStr);
    return $d->format('Y. m. d');
}

// 줄바꿈 → <br> 변환 (HTML 이스케이프 후)
function nl2brSafe(?string $str): string {
    if ($str === null) return '';
    return nl2br(htmlspecialchars($str, ENT_QUOTES, 'UTF-8'));
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($popup['title']) ?> - 소소팝업</title>
  <meta property="og:title" content="<?= htmlspecialchars($popup['title']) ?>">
  <meta property="og:description" content="<?= htmlspecialchars(mb_substr($popup['description'] ?? '', 0, 100)) ?>...">
  <?php if ($popup['thumbnail']): ?>
  <meta property="og:image" content="<?= htmlspecialchars($popup['thumbnail']) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="style.css">
  <style>
    /* ── 상세 페이지 추가 스타일 ── */
    .detail-source-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: var(--accent);
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
      border-bottom: 1px solid var(--accent);
      padding-bottom: 2px;
      transition: opacity .2s;
    }
    .detail-source-link:hover { opacity: .7; }

    .notice-list {
      list-style: none;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .notice-list li {
      font-size: 13px;
      color: var(--gray-700);
      line-height: 1.6;
      padding-left: 16px;
      position: relative;
    }
    .notice-list li::before {
      content: '-';
      position: absolute;
      left: 0;
    }

    .tag-chip {
      display: inline-block;
      background: var(--gray-100);
      color: var(--gray-700);
      border-radius: 20px;
      padding: 4px 12px;
      font-size: 12px;
      font-weight: 600;
    }
    .tag-chip.accent {
      background: var(--accent);
      color: #fff;
    }

    .detail-gallery {
      display: grid;
      grid-template-columns: 1fr;
      gap: 16px;
      margin-top: 8px;
    }
    .detail-gallery img {
      width: 100%;
      border-radius: 8px;
      display: block;
    }

    .info-row {
      display: flex;
      flex-direction: column;
      gap: 6px;
      padding: 20px 0;
      border-bottom: 1px solid var(--gray-200);
    }
    .info-row:last-child { border-bottom: none; }
    .info-row-label {
      font-size: 12px;
      font-weight: 700;
      color: var(--gray-400);
      letter-spacing: .05em;
      text-transform: uppercase;
    }
    .info-row-value {
      font-size: 15px;
      color: var(--gray-900);
      line-height: 1.7;
    }
    .info-row-value.mono {
      font-family: 'Courier New', monospace;
      font-size: 14px;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: var(--gray-400);
      cursor: pointer;
      background: none;
      border: none;
      padding: 0;
      margin-bottom: 24px;
      transition: color .2s;
    }
    .back-btn:hover { color: var(--gray-900); }

    .popup-ended-banner {
      background: var(--gray-200);
      color: var(--gray-400);
      text-align: center;
      padding: 12px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      margin-top: 16px;
    }

    /* ★ 지도 미지원 안내 메시지 */
    .map-unavailable {
      display: inline-block;
      margin-top: 6px;
      font-size: 13px;
      color: var(--gray-400);
    }
  </style>
  
  <?php if ($validCoords): ?>
  <script type="text/javascript"
    src="//dapi.kakao.com/v2/maps/sdk.js?appkey=db53bff428b8774aa9af0cfff1dae53e">
  </script>
  <?php endif; ?>
</head>
<body>

  <!--헤더-->
  <div id="header-container" style="margin-bottom: 56px;"></div>

  <div style="padding: 5vw">

    <!-- 뒤로가기 -->
    <button class="back-btn" onclick="history.length > 1 ? history.back() : location.href='index.html'">
      ← 목록으로
    </button>

    <!-- Main Content -->
    <div class="section" style="display:flex; flex-direction: column; gap: 40px; max-width: 1520px; padding: 0;">

      <!-- 썸네일 이미지 -->
      <?php if ($hasDetailThumb): ?>
        <!-- 상세 전용 썸네일: 비율 자유 (세로형 포스터 등) -->
        <div style="width:100%; max-height:80vh; overflow:hidden; border-radius:12px; display:flex; justify-content:center; background:#f5f5f5;">
          <img src="<?= htmlspecialchars($detailThumb) ?>"
               alt="<?= htmlspecialchars($popup['title']) ?>"
               style="max-width:100%; max-height:80vh; object-fit:contain; display:block;"
               onerror="this.src='images/placeholder.jpg'">
        </div>
      <?php else: ?>
        <!-- 기본 썸네일: 16:9 비율로 표시 -->
        <div style="width:100%; position:relative; aspect-ratio:16/9; overflow:hidden; border-radius:12px;">
          <img src="<?= htmlspecialchars($detailThumb) ?>"
               alt="<?= htmlspecialchars($popup['title']) ?>"
               style="width:100%; height:100%; object-fit:cover; display:block;"
               onerror="this.src='images/placeholder.jpg'">
        </div>
      <?php endif; ?>

      <!-- 상세 이미지 더보기 (있을 때만) -->
      <?php if (!empty($images)): ?>
      <div id="more-images" style="display:none; width:100%;">
        <div class="detail-gallery">
          <?php foreach ($images as $img): ?>
          <img src="<?= htmlspecialchars($img['image_path']) ?>"
               alt="상세 이미지"
               onerror="this.style.display='none'">
          <?php endforeach; ?>
        </div>
      </div>
      <button class="detailBtn" id="galleryBtn">
        <span style="font-weight:700">▽ 사진 더보기</span>
      </button>
      <?php endif; ?>

      <!-- 제목 & 기본 정보 -->
      <div>
        <h1 class="detail-title"><?= htmlspecialchars($popup['title']) ?></h1>
        <br>

        <div class="detail-meta">
          <div class="detail-meta-item">
            <?= formatKorDate($popup['start_date']) ?> ~ <?= formatKorDate($popup['end_date']) ?>
          </div><br>
          <div class="detail-meta-item" style="margin-top:-18px;">
            <span><?= htmlspecialchars($popup['location_text']) ?>
              <?php if ($validCoords): ?>
              <!-- ★ 유효한 좌표일 때만 지도 버튼 표시 -->
              <button id="toggleMapBtn" class="detailBtn" style="font-size:9px; padding:4px 8px; margin-left:0; transform:translateY(-3px);">▽ 지도 보기</button>
              <?php else: ?>
              <!-- ★ 좌표가 없거나 유효하지 않을 때 안내 -->
              <?php endif; ?>
            </span>
          </div><br>
        </div>

        <!-- 태그 -->
        <div class="detail-tags">
          <span class="tag <?= $statusClass === 'tag-outline' ? 'tag-outline' : 'filled' ?>"><?= htmlspecialchars($ddayLabel) ?></span>
          <?php foreach ($tags as $tag): ?>
          <span class="tag filled"><?= htmlspecialchars($tag) ?></span>
          <?php endforeach; ?>
        </div>

        <!-- 종료된 팝업 안내 -->
        <?php if ($today > $endDate): ?>
        <div class="popup-ended-banner">이 팝업스토어는 종료되었습니다.</div>
        <?php endif; ?>

        <!-- 카카오맵: 유효한 좌표일 때만 렌더링 -->
        <?php if ($validCoords): ?>
        <div id="map-container" style="display:none; margin-top:20px;">
          <div id="map" style="width:100%; height:400px; border:1px solid #ccc; border-radius:8px;"></div>
        </div>
        <?php endif; ?>
      </div>
    </div><!-- /section -->

    <!-- Detail Info -->
    <div class="section" style="padding:5vw; padding-left:0; max-width:1520px;">
      <div class="detail-content">
        <div class="detail-info-section">

          <!-- 운영시간 -->
          <?php if ($popup['operating_hours']): ?>
          <div class="info-block">
            <h3>운영시간</h3>
            <p><?= nl2brSafe($popup['operating_hours']) ?></p>
          </div>
          <?php endif; ?>

          <!-- 입장료 -->
          <?php if ($popup['admission_fee']): ?>
          <div class="info-block">
            <h3>입장료</h3>
            <p><?= htmlspecialchars($popup['admission_fee']) ?></p>
          </div>
          <?php endif; ?>

          <!-- 팝업스토어 소개 -->
          <?php if ($popup['description']): ?>
          <div class="info-block">
            <h3>팝업스토어 소개</h3>
            <p><?= nl2brSafe($popup['description']) ?></p>
          </div>
          <?php endif; ?>

          <!-- 유의사항 -->
          <?php if ($popup['notices']): ?>
          <div class="info-block">
            <h3>유의사항</h3>
            <?php
              $noticeLines = array_filter(array_map('trim', explode("\n", $popup['notices'])));
            ?>
            <ul class="notice-list">
              <?php foreach ($noticeLines as $line): ?>
              <?php $line = ltrim($line, '-• '); ?>
              <li><?= htmlspecialchars($line) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <!-- 출처 -->
          <?php if ($popup['source_url']): ?>
          <div class="info-block">
            <h3>출처</h3>
            <a href="<?= htmlspecialchars($popup['source_url']) ?>"
               class="detail-source-link"
               target="_blank" rel="noopener noreferrer">
              🔗 원문 바로가기
            </a>
          </div>
          <?php endif; ?>

        </div>
      </div>
    </div>

  </div><!-- /padding wrapper -->

  <!--푸터-->
  <div style="margin-top:56px;" id="footer-container"></div>

<?php if ($validCoords): ?>
<script>
  var LAT = <?= $lat ?>;
  var LNG = <?= $lng ?>;
  var map;
  var mapInitialized = false;
  var isMapVisible = false;

  window.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('toggleMapBtn');
    var container = document.getElementById('map-container');

    btn.onclick = function() {
      if (!isMapVisible) {

        // ★ kakao가 로드됐는지 먼저 확인
        if (typeof kakao === 'undefined') {
          alert('지도 SDK가 아직 로드되지 않았습니다. 잠시 후 다시 시도해주세요.');
          return;
        }

        container.style.display = 'block';
        btn.innerText = '△ 지도 접기';

        if (!mapInitialized) {
          var mapContainer = document.getElementById('map');
          map = new kakao.maps.Map(mapContainer, {
            center: new kakao.maps.LatLng(LAT, LNG),
            level: 3
          });
          new kakao.maps.Marker({
            position: new kakao.maps.LatLng(LAT, LNG),
            map: map
          });
          mapInitialized = true;
        } else {
          setTimeout(function() {
            map.relayout();
            map.setCenter(new kakao.maps.LatLng(LAT, LNG));
          }, 100);
        }

        isMapVisible = true;
      } else {
        container.style.display = 'none';
        btn.innerText = '▽ 지도 보기';
        isMapVisible = false;
      }
    };
  });
</script>
<?php endif; ?>

  <?php if (!empty($images)): ?>
  <script>
    var galleryBtn  = document.getElementById('galleryBtn');
    var moreImages  = document.getElementById('more-images');
    var isExpanded  = false;
    galleryBtn.onclick = function() {
      if (!isExpanded) {
        moreImages.style.display = 'block';
        galleryBtn.innerHTML = '<span style="font-weight:700">△ 사진 접기</span>';
        isExpanded = true;
      } else {
        moreImages.style.display = 'none';
        galleryBtn.innerHTML = '<span style="font-weight:700">▽ 사진 더보기</span>';
        window.scrollTo({ top: galleryBtn.offsetTop - 500, behavior: 'smooth' });
        isExpanded = false;
      }
    };
  </script>
  <?php endif; ?>

  <script src="script.js"></script>
</body>
</html>