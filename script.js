/* ══════════════════════════════════════════════
   소소 (SOSO) - 통합 JavaScript
   All Pages Unified Script
   모든 페이지에서 사용 가능한 통합 스크립트
══════════════════════════════════════════════ */

"use strict";

/* ══════════════════════════════════════════════
   HERO SLIDESHOW (히어로 슬라이드쇼)
   hero.js 통합 — initHeroSlideshow()로 래핑
══════════════════════════════════════════════ */

function initHeroSlideshow() {
  const SLIDE_DURATION = 4000; // ms

  const slideData = [
    {
      eyebrow:  'Collection — 2025',
      headline: 'SPACE<br>WITHIN<br>SPACE',
      sub:      '경계를 허무는 새로운 디자인 언어',
    },
    {
      eyebrow:  'Series — Origin',
      headline: 'FORM<br>MEETS<br>FUNCTION',
      sub:      '기능과 미학의 완벽한 균형',
    },
    {
      eyebrow:  'Studio — Essence',
      headline: 'PURE<br>DESIGN<br>LANGUAGE',
      sub:      '순수한 형태에서 출발하는 비전',
    },
  ];

  /* ── DOM refs ── */
  const slides      = document.querySelectorAll('.hero .slide');
  const dotsEl      = document.querySelectorAll('.hero .dots .dot');
  const progressBar = document.querySelector('.hero .progress-bar');
  const eyebrowEl   = document.getElementById('eyebrow');
  const headlineEl  = document.getElementById('headline');
  const subtextEl   = document.getElementById('subtext');

  // 히어로 슬라이드쇼가 없는 페이지면 종료
  if (!slides.length || !progressBar) return;

  let current = 0;
  let timer   = null;

  /* ── 진행 바 ── */
  function startProgress() {
    progressBar.classList.remove('running');
    progressBar.style.transition = 'none';
    progressBar.style.width = '0%';
    void progressBar.offsetWidth; // reflow
    progressBar.style.transition = '';
    progressBar.classList.add('running');
  }

  /* ── 텍스트 전환 ── */
  function updateText(idx) {
    const textEls = [eyebrowEl, headlineEl, subtextEl].filter(Boolean);

    textEls.forEach(el => {
      el.style.opacity   = '0';
      el.style.transform = 'translateY(12px)';
    });

    setTimeout(() => {
      if (eyebrowEl) eyebrowEl.textContent = slideData[idx].eyebrow;
      if (headlineEl) headlineEl.innerHTML  = slideData[idx].headline;
      if (subtextEl) subtextEl.textContent  = slideData[idx].sub;

      textEls.forEach((el, i) => {
        setTimeout(() => {
          el.style.opacity   = '1';
          el.style.transform = 'translateY(0)';
        }, i * 80);
      });
    }, 400);
  }

  /* ── 슬라이드 전환 ── */
  function goToSlide(next) {
    if (next === current) return;

    clearTimeout(timer);

    slides[current].classList.add('exit');
    slides[current].classList.remove('active');
    if (dotsEl[current]) dotsEl[current].classList.remove('active');

    setTimeout(() => {
      slides[current].classList.remove('exit');
      current = next;
      slides[current].classList.add('active');
      if (dotsEl[current]) dotsEl[current].classList.add('active');

      updateText(current);
      startProgress();
      scheduleNext();
    }, 50);
  }

  function nextSlide() {
    goToSlide((current + 1) % slides.length);
  }

  function scheduleNext() {
    clearTimeout(timer);
    timer = setTimeout(nextSlide, SLIDE_DURATION);
  }

  /* ── dot 클릭 ── */
  dotsEl.forEach((dot, i) => {
    dot.addEventListener('click', () => goToSlide(i));
  });

  /* ── 초기 실행 ── */
  startProgress();
  scheduleNext();

  /* ── 탭 비활성화 시 타이머 정지 ── */
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearTimeout(timer);
    } else {
      scheduleNext();
    }
  });
}

/* ══════════════════════════════════════════════
   EXPLORE PAGE 전용 스크립트
══════════════════════════════════════════════ */

function initFloatingCards() {
  const arena = document.getElementById('floatingArena');
  if (!arena) return;

  const cardEls = arena.querySelectorAll('.mcard-float');
  if (!cardEls.length) return;

  const FRICTION  = 0.995;
  const MIN_SPEED = 0.4;
  const MAX_SPEED = 2.2;
  const BOUNCE    = 1.0;

  let cards  = [];
  let rafId  = null;
  let lastTime = 0;

  function getArenaSize() {
    return { w: arena.clientWidth, h: arena.clientHeight };
  }

  function randomBetween(a, b) {
    return a + Math.random() * (b - a);
  }

  function clampSpeed(vx, vy) {
    const spd = Math.hypot(vx, vy);
    if (spd < MIN_SPEED) {
      const s = MIN_SPEED / (spd || 1);
      return { vx: vx * s, vy: vy * s };
    }
    if (spd > MAX_SPEED) {
      const s = MAX_SPEED / spd;
      return { vx: vx * s, vy: vy * s };
    }
    return { vx, vy };
  }

  function initCards() {
    const { w, h } = getArenaSize();
    cards = [];

    cardEls.forEach((el, i) => {
      const cw = el.offsetWidth  || 180;
      const ch = el.offsetHeight || 260;

      const cols = 4;
      const col  = i % cols;
      const row  = Math.floor(i / cols);
      const x    = (w / cols) * col + randomBetween(10, 30);
      const y    = row * (ch + 20) + randomBetween(10, 30);

      const angle = randomBetween(0, Math.PI * 2);
      const speed = randomBetween(0.8, 1.6);

      cards.push({
        el,
        x, y,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        w: cw,
        h: ch,
      });

      el.style.left = x + 'px';
      el.style.top  = y + 'px';
    });
  }

  function updateSizes() {
    cards.forEach(c => {
      c.w = c.el.offsetWidth  || c.w;
      c.h = c.el.offsetHeight || c.h;
    });
  }

  function wallBounce(c, aw, ah) {
    if (c.x < 0)        { c.x = 0;        c.vx =  Math.abs(c.vx); }
    if (c.x + c.w > aw) { c.x = aw - c.w; c.vx = -Math.abs(c.vx); }
    if (c.y < 0)        { c.y = 0;        c.vy =  Math.abs(c.vy); }
    if (c.y + c.h > ah) { c.y = ah - c.h; c.vy = -Math.abs(c.vy); }
  }

  function cardCollision(a, b) {
    const ox  = (a.x + a.w) - b.x;
    const oy  = (a.y + a.h) - b.y;
    const ox2 = (b.x + b.w) - a.x;
    const oy2 = (b.y + b.h) - a.y;

    if (ox <= 0 || oy <= 0 || ox2 <= 0 || oy2 <= 0) return;

    const minX = Math.min(ox, ox2);
    const minY = Math.min(oy, oy2);

    if (minX < minY) {
      const sep = minX / 2 + 1;
      if (a.x < b.x) { a.x -= sep; b.x += sep; }
      else            { a.x += sep; b.x -= sep; }
      const tmp = a.vx;
      a.vx = b.vx * BOUNCE;
      b.vx = tmp  * BOUNCE;
    } else {
      const sep = minY / 2 + 1;
      if (a.y < b.y) { a.y -= sep; b.y += sep; }
      else            { a.y += sep; b.y -= sep; }
      const tmp = a.vy;
      a.vy = b.vy * BOUNCE;
      b.vy = tmp  * BOUNCE;
    }

    [a, b].forEach(c => {
      c.el.classList.remove('colliding');
      void c.el.offsetWidth;
      c.el.classList.add('colliding');
      setTimeout(() => c.el.classList.remove('colliding'), 350);
    });
  }

  function floatLoop(timestamp) {
    const dt = Math.min((timestamp - lastTime) / 16.67, 3);
    lastTime = timestamp;

    const { w: aw, h: ah } = getArenaSize();
    updateSizes();

    cards.forEach(c => {
      c.vx *= FRICTION;
      c.vy *= FRICTION;
      const clamped = clampSpeed(c.vx, c.vy);
      c.vx = clamped.vx;
      c.vy = clamped.vy;

      c.x += c.vx * dt;
      c.y += c.vy * dt;

      wallBounce(c, aw, ah);
    });

    for (let i = 0; i < cards.length; i++) {
      for (let j = i + 1; j < cards.length; j++) {
        cardCollision(cards[i], cards[j]);
      }
    }

    cards.forEach(c => {
      c.el.style.left = c.x + 'px';
      c.el.style.top  = c.y + 'px';
    });

    rafId = requestAnimationFrame(floatLoop);
  }

  function addDragInteraction() {
    let draggingIdx = -1;
    let lastMx = 0, lastMy = 0;

    cardEls.forEach((el, i) => {
      el.addEventListener('mousedown', e => {
        draggingIdx = i;
        lastMx = e.clientX;
        lastMy = e.clientY;
        e.preventDefault();
      });
      el.addEventListener('touchstart', e => {
        draggingIdx = i;
        lastMx = e.touches[0].clientX;
        lastMy = e.touches[0].clientY;
      }, { passive: true });
    });

    window.addEventListener('mousemove', e => {
      if (draggingIdx < 0) return;
      const dx = e.clientX - lastMx;
      const dy = e.clientY - lastMy;
      cards[draggingIdx].vx += dx * 0.18;
      cards[draggingIdx].vy += dy * 0.18;
      const c = clampSpeed(cards[draggingIdx].vx, cards[draggingIdx].vy);
      cards[draggingIdx].vx = c.vx;
      cards[draggingIdx].vy = c.vy;
      lastMx = e.clientX;
      lastMy = e.clientY;
    });

    window.addEventListener('mouseup', () => { draggingIdx = -1; });

    window.addEventListener('touchmove', e => {
      if (draggingIdx < 0) return;
      const dx = e.touches[0].clientX - lastMx;
      const dy = e.touches[0].clientY - lastMy;
      cards[draggingIdx].vx += dx * 0.18;
      cards[draggingIdx].vy += dy * 0.18;
      const c = clampSpeed(cards[draggingIdx].vx, cards[draggingIdx].vy);
      cards[draggingIdx].vx = c.vx;
      cards[draggingIdx].vy = c.vy;
      lastMx = e.touches[0].clientX;
      lastMy = e.touches[0].clientY;
    }, { passive: true });

    window.addEventListener('touchend', () => { draggingIdx = -1; });
  }

  const io = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        if (!rafId) {
          lastTime = performance.now();
          rafId = requestAnimationFrame(floatLoop);
        }
      } else {
        if (rafId) {
          cancelAnimationFrame(rafId);
          rafId = null;
        }
      }
    });
  }, { threshold: 0.1 });

  io.observe(arena);

  let resizeTimer;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      const { w: aw, h: ah } = getArenaSize();
      cards.forEach(c => {
        c.x = Math.min(c.x, aw - c.w);
        c.y = Math.min(c.y, ah - c.h);
      });
    }, 150);
  });

  setTimeout(initCards, 100);
  addDragInteraction();
}

// 페이지 로딩 애니메이션
function initPageLoader() {

  const hasVisited = sessionStorage.getItem('hasVisitedHome');
  if (hasVisited) {
    document.body.classList.add('page-loaded');
    return;
  }
  sessionStorage.setItem('hasVisitedHome', 'true');

  const loader = document.createElement('div');
  loader.className = 'page-loader';

  loader.style.cssText = `
    position: fixed;
    inset: 0;
    background: #fff;
    z-index: 999999;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 1;
    transition: opacity 0.7s ease-out;
  `;

  loader.innerHTML = `
    <div id="bouncy-intro">
      <div class="stage">
        <div class="shadow"></div>
        <div class="ball"></div>
        <div class="bouncy-text" id="txt-soso">SoSo!</div>
        <div class="bouncy-text" id="txt-popup">PopUp!</div>
      </div>
    </div>

    <style>
      #bouncy-intro {
        --ball-color: #F75800;
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        height: 100%;
        font-family: 'Montserrat', sans-serif;
        overflow: hidden;
      }

      .stage {
        position: relative;
        width: 200px;
        height: 200px;
        display: flex;
        justify-content: center;
        align-items: flex-end;
      }

      .ball {
        width: 50px;
        height: 50px;
        background-color: var(--ball-color);
        border-radius: 50%;
        position: absolute;
        bottom: 0;
        z-index: 10;
        transform-origin: bottom center;
        animation: ballSequence 3s cubic-bezier(0.45, 0.05, 0.55, 0.95) forwards;
      }

      .shadow {
        width: 80px;
        height: 20px;
        background: rgba(0, 0, 0, 0.1);
        border-radius: 50%;
        position: absolute;
        bottom: -10px;
        z-index: 5;
        transform-origin: center;
        animation: shadowSequence 3s cubic-bezier(0.45, 0.05, 0.55, 0.95) forwards;
      }

      .bouncy-text {
        position: absolute;
        bottom: 65px;
        font-size: 36px;
        font-weight: 400;
        font-family: 'HoltwoodOneSC', sans-serif;
        color: var(--ball-color);
        text-transform: uppercase;
        white-space: nowrap;
        letter-spacing: -0.02em;
        opacity: 0;
        transform: scale(0.5);
        z-index: 20;
      }

      #txt-soso  { animation: textSoso  3s linear forwards; }
      #txt-popup { animation: textPopup 3s linear forwards; }

      @keyframes ballSequence {
        0%        { transform: translateY(-1000px) scale(1, 1.2);         opacity: 1; }
        8%        { transform: translateY(0)        scale(1.3, 0.7);       opacity: 1; }
        15%       { transform: translateY(0)        scale(1, 1);           opacity: 1; }
        20%       { transform: translateY(0)        scale(1.2, 0.8); }
        25%       { transform: translateY(-120px)   scale(0.8, 1.2);       opacity: 1; }
        26%, 39%  {                                                         opacity: 0; }
        40%       { transform: translateY(-50px)    scale(0.9, 1.1);       opacity: 1; }
        45%       { transform: translateY(0)        scale(1.3, 0.7); }
        50%       { transform: translateY(0)        scale(1, 1); }
        55%       { transform: translateY(0)        scale(1.2, 0.8); }
        60%       { transform: translateY(-120px)   scale(0.8, 1.2);       opacity: 1; }
        61%, 74%  {                                                         opacity: 0; }
        75%       { transform: translateY(-50px)    scale(0.9, 1.1);       opacity: 1; }
        80%       { transform: translateY(0)        scale(1.3, 0.7); }
        85%       { transform: translateY(0)        scale(1, 1); }
        88%       { transform: translate(-40px, 0)  scale(0.8, 1.2);       opacity: 1; }
        92%       { transform: translate(-30px, 0)  scale(1.4, 0.6);       opacity: 1; }
        100%      { transform: translate(1500px, -300px) scale(1.2, 0.8);  opacity: 1; }
      }

      @keyframes shadowSequence {
        0%        { transform: scale(0.1);                opacity: 0; }
        8%        { transform: scale(1);                  opacity: 1; }
        25%, 35%  { transform: scale(0.5);                opacity: 0.3; }
        45%       { transform: scale(1);                  opacity: 1; }
        60%, 70%  { transform: scale(0.5);                opacity: 0.3; }
        80%       { transform: scale(1);                  opacity: 1; }
        88%       { transform: translateX(-40px) scale(1);    opacity: 0.8; }
        92%       { transform: translateX(-30px) scale(1.4);  opacity: 1; }
        100%      { transform: translateX(1500px) scale(1);   opacity: 0; }
      }

      @keyframes textSoso {
        0%, 25%  { opacity: 0; transform: scale(0.5); }
        27%      { opacity: 1; transform: scale(1.1); }
        38%      { opacity: 1; transform: translateY(0); }
        40%      { opacity: 0; transform: translateY(40px) scale(0.5); }
        100%     { opacity: 0; }
      }

      @keyframes textPopup {
        0%, 60%  { opacity: 0; transform: scale(0.5); }
        62%      { opacity: 1; transform: scale(1.1); }
        73%      { opacity: 1; transform: translateY(0); }
        75%      { opacity: 0; transform: translateY(40px) scale(0.5); }
        100%     { opacity: 0; }
      }
    </style>
  `;

  document.body.insertBefore(loader, document.body.firstChild);

  window.addEventListener('load', () => {

    setTimeout(() => {
      loader.style.opacity = '0';

      loader.addEventListener('transitionend', () => {
        loader.remove();
      }, { once: true });

    }, 3300);

    document.body.classList.add('page-loaded');
    document.querySelectorAll('.section, .hero, .banner-strip').forEach((el, i) => {
      setTimeout(() => el.classList.add('stagger-fade'), i * 100);
    });
  });
}

// 헤더 스크롤 효과
function initHeaderScroll() {
  const header = document.getElementById('header');
  const navbar = document.querySelector('.navbar');
  const targetEl = header || navbar;

  if (!targetEl) return;

  function onScroll() {
    const sy = window.scrollY;
    targetEl.classList.toggle('scrolled', sy > 20);

    if (navbar) {
      if (sy > 40) {
        navbar.style.height    = '56px';
        navbar.style.boxShadow = '0 2px 12px rgba(0,0,0,0.1)';
      } else {
        navbar.style.height    = '72px';
        navbar.style.boxShadow = '0 3px 4px rgba(0,0,0,0.05)';
      }
    }
  }

  window.addEventListener('scroll', onScroll, { passive: true });
}

// 네비게이션 active 상태
function setActive(btn) {
  document.querySelectorAll('.nav-links button').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}

// 모바일 메뉴 토글
function toggleMenu() {
  const hamburger = document.getElementById('hamburger');
  const mobileMenu = document.getElementById('mobileMenu');
  
  if (hamburger) hamburger.classList.toggle('open');
  if (mobileMenu) mobileMenu.classList.toggle('open');
}

// 네비게이션 초기화
function initNavigation() {
  const hamburger = document.getElementById('hamburger');
  if (hamburger) {
    hamburger.addEventListener('click', toggleMenu);
  }

  const currentPage = location.pathname.split('/').pop();
  document.querySelectorAll('.nav-links button').forEach(btn => {
    const href = btn.getAttribute('onclick')?.match(/'(.+?)'/)?.[1];
    if (href && currentPage === href) {
      btn.classList.add('active');
    }
  });

  document.querySelectorAll('.nav-links button').forEach(btn => {
    btn.addEventListener('click', () => setActive(btn));
  });
}

/* ══════════════════════════════════════════════
   SECTION ANIMATIONS
══════════════════════════════════════════════ */

function initSectionAnimations() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      const el = entry.target;
      
      el.querySelectorAll('.section-heading, .section-sub').forEach(h => {
        h.classList.add('visible');
      });
      
      el.querySelectorAll('.popup-card').forEach((card, i) => {
        setTimeout(() => card.classList.add('visible'), i * 80);
      });
      
      observer.unobserve(el);
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('[data-observe]').forEach(el => observer.observe(el));
}

/* ══════════════════════════════════════════════
   POPUP MODAL FUNCTIONALITY
══════════════════════════════════════════════ */

function initPopupModal() {
  const partnershipCard = document.getElementById('partnershipCard');
  const popupOverlay = document.getElementById('popupOverlay');
  const popupClose = document.getElementById('popupClose');

  if (!partnershipCard || !popupOverlay || !popupClose) return;

  partnershipCard.addEventListener('click', () => {
    popupOverlay.classList.remove('hidden');
  });

  popupClose.addEventListener('click', () => {
    popupOverlay.classList.add('hidden');
  });

  popupOverlay.addEventListener('click', (e) => {
    if (e.target === popupOverlay) {
      popupOverlay.classList.add('hidden');
    }
  });
}

/* ══════════════════════════════════════════════
   EXPLORE PAGE - CAROUSEL
══════════════════════════════════════════════ */

function initExploreCarousel() {
  const track = document.getElementById("carouselTrack");
  const dots = document.querySelectorAll(".cdot");
  if (!track) return;

  const cards = track.querySelectorAll(".card-wrap");
  let current = 2;
  const TOTAL = cards.length;

  function setActive(index) {
    current = index;

    dots.forEach((d, i) => d.classList.toggle("active", i === index));

    cards.forEach((card, i) => {
      card.classList.remove(
        "far-left-card",
        "left-card", 
        "center-card",
        "right-card",
        "far-right-card"
      );

      if (i === current) {
        card.classList.add("center-card");
      } else if (i === (current - 1 + TOTAL) % TOTAL) {
        card.classList.add("left-card");
      } else if (i === (current - 2 + TOTAL) % TOTAL) {
        card.classList.add("far-left-card");
      } else if (i === (current + 1) % TOTAL) {
        card.classList.add("right-card");
      } else if (i === (current + 2) % TOTAL) {
        card.classList.add("far-right-card");
      }
    });
  }

  dots.forEach((d, i) => {
    d.addEventListener("click", () => setActive(i));
  });

  cards.forEach((card, i) => {
    card.addEventListener("click", () => {
      if (i !== current) setActive(i);
    });
  });

  let autoTimer = setInterval(() => {
    setActive((current + 1) % TOTAL);
  }, 5000);

  track.addEventListener("mouseenter", () => clearInterval(autoTimer));
  track.addEventListener("mouseleave", () => {
    clearInterval(autoTimer);
    autoTimer = setInterval(() => {
      setActive((current + 1) % TOTAL);
    }, 5000);
  });

  let touchStartX = 0;
  track.addEventListener("touchstart", e => {
    touchStartX = e.touches[0].clientX;
  }, { passive: true });
  
  track.addEventListener("touchend", e => {
    const dx = e.changedTouches[0].clientX - touchStartX;
    if (Math.abs(dx) > 50) {
      const next = dx < 0
        ? (current + 1) % TOTAL
        : (current - 1 + TOTAL) % TOTAL;
      setActive(next);
    }
  });

  setActive(current);
}

/* ══════════════════════════════════════════════
   SCROLL REVEAL
══════════════════════════════════════════════ */

function initScrollReveal() {
  const targets = [
    ".section-label",
    ".section-title",
    ".sosopick-main",
    ".detail-section",
    ".masonry-grid",
    ".more-grid",
    ".today-label",
    ".detail-image",
    ".detail-content",
  ];

  targets.forEach(sel => {
    document.querySelectorAll(sel).forEach(el => el.classList.add("reveal"));
  });

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible");
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll(".reveal").forEach(el => observer.observe(el));
}

function initCardHover() {
  // CSS transition으로 처리
}

/* ══════════════════════════════════════════════
   STARBURST ANIMATION
══════════════════════════════════════════════ */

function initStarburst() {
  const star = document.querySelector(".starburst");
  if (!star) return;

  star.addEventListener("mouseenter", () => {
    star.style.animationDuration = "1s";
  });
  star.addEventListener("mouseleave", () => {
    star.style.animationDuration = "6s";
  });
}

function initNavbarShrink() {
  // initHeaderScroll()에 통합
}

/* ══════════════════════════════════════════════
   PROGRESS BAR ANIMATION
══════════════════════════════════════════════ */

function initProgressBar() {
  const fill = document.querySelector(".progress-fill");
  if (!fill) return;
  
  const io = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        fill.style.animation = "none";
        void fill.offsetWidth;
        fill.style.animation = "progressIn 1.2s ease forwards";
        io.unobserve(e.target);
      }
    });
  }, { threshold: 0.5 });
  
  const progressWrap = fill.closest(".progress-bar-wrap");
  if (progressWrap) {
    io.observe(progressWrap);
  }
}

/* ══════════════════════════════════════════════
   DYNAMIC WEEKLY TITLE
══════════════════════════════════════════════ */

function initWeeklyTitle() {
  const dayEl = document.getElementById("today-day");
  if (!dayEl) return;

  const days = ["일", "월", "화", "수", "목", "금", "토"];
  dayEl.textContent = days[new Date().getDay()] + "요일,";
}

/* ══════════════════════════════════════════════
   FONT LOADING
══════════════════════════════════════════════ */

function initFontLoading() {
  document.fonts.ready.then(() => {
    setTimeout(() => {
      document.querySelectorAll('.scrolling-text-container').forEach(el => {
        el.classList.add('loaded');
      });
    }, 100);
  });
}

/* ══════════════════════════════════════════════
   HEADER & FOOTER LOADING
══════════════════════════════════════════════ */

async function loadHeaderFooter() {
  try {
    const [headerRes, footerRes] = await Promise.all([
      fetch('header.html'),
      fetch('footer.html')
    ]);

    const [headerData, footerData] = await Promise.all([
      headerRes.text(),
      footerRes.text()
    ]);

    const headerContainer = document.getElementById('header-container');
    if (headerContainer) {
      headerContainer.innerHTML = headerData;
      await new Promise(resolve => setTimeout(resolve, 0));
    }

    const footerContainer = document.getElementById('footer-container');
    if (footerContainer) {
      footerContainer.innerHTML = footerData;
    }

    return true;

  } catch (error) {
    console.error('Header/Footer 로드 실패:', error);
    return false;
  }
}

/* ══════════════════════════════════════════════
   HASHTAG HERO
══════════════════════════════════════════════ */

function initHashtagHero() {
  const canvas = document.getElementById('c');
  if (!canvas) return;

  const ctx    = canvas.getContext('2d');
  const cursor = document.getElementById('cursor');

  let W, H, FLOOR_Y;
  let bgGrad, glowGrad, lineGrad, fogGrad;

  function resize() {
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight - 465;
    FLOOR_Y = H * 0.7;
    buildGradients();
  }

  function buildGradients() {
    bgGrad = ctx.createLinearGradient(0, 0, 0, H);
    bgGrad.addColorStop(0,    '#ffffff');
    bgGrad.addColorStop(0.55, '#faf9f7');
    bgGrad.addColorStop(1,    '#f5f3ef');

    glowGrad = ctx.createRadialGradient(W/2, H*0.28, 0, W/2, H*0.28, W*0.5);
    glowGrad.addColorStop(0,   'rgba(244,124,47,0.06)');
    glowGrad.addColorStop(0.6, 'rgba(244,100,30,0.02)');
    glowGrad.addColorStop(1,   'rgba(0,0,0,0)');

    lineGrad = ctx.createLinearGradient(0, 0, W, 0);
    lineGrad.addColorStop(0,    'rgba(244,124,47,0)');
    lineGrad.addColorStop(0.25, 'rgba(244,124,47,0.35)');
    lineGrad.addColorStop(0.5,  'rgba(255,180,100,0.7)');
    lineGrad.addColorStop(0.75, 'rgba(244,124,47,0.35)');
    lineGrad.addColorStop(1,    'rgba(244,124,47,0)');

    fogGrad = ctx.createLinearGradient(0, FLOOR_Y, 0, H);
    fogGrad.addColorStop(0,    'rgba(245,243,239,0)');
    fogGrad.addColorStop(0.5,  'rgba(245,243,239,0.6)');
    fogGrad.addColorStop(0.85, 'rgba(245,243,239,0.92)');
    fogGrad.addColorStop(1,    'rgba(245,243,239,1)');
  }

  window.addEventListener('resize', resize);
  resize();

  const FONT = "px 'SantokkiFont', cursive";
  const tags = [
    { text: '#NCT WITH',     size: 28, color: '#f47c2f', weight: 'bold' },
    { text: '#짱구',          size: 52, color: '#f47c2f', weight: 'bold' },
    { text: '#홍대 맞킴',     size: 20, color: '#aaaabc', weight: 'normal' },
    { text: '#흑백요리사',    size: 18, color: '#aaaabc', weight: 'normal' },
    { text: '#흑백요리사',    size: 16, color: '#aaaabc', weight: 'normal' },
    { text: '#두폰쿠',        size: 18, color: '#aaaabc', weight: 'normal' },
    { text: '#2월 성수 팝업', size: 22, color: '#f4a06a', weight: 'bold' },
    { text: '#제니 아킨컨',   size: 26, color: '#f47c2f', weight: 'bold' },
    { text: '#망곰이',        size: 30, color: '#f47c2f', weight: 'bold' },
    { text: '#홍대 맞킴',     size: 18, color: '#aaaabc', weight: 'normal' },
  ];

  class Word {
    constructor({ text, size, color, weight }) {
      this.text  = text;
      this.size  = size;
      this.color = color;
      this.font  = `${weight} ${size}${FONT}`;

      this.x  = 80 + Math.random() * (W - 200);
      this.y  = 50 + Math.random() * (FLOOR_Y - 120);
      this.vx = (Math.random() - 0.5) * 0.3;
      this.vy = (Math.random() - 0.5) * 0.3;

      this.foxX = Math.random() * Math.PI * 2;
      this.foxY = Math.random() * Math.PI * 2;
      this.fspX = 0.001 + Math.random() * 0.002;
      this.fspY = 0.001 + Math.random() * 0.002;
      this.faX  = 0.015 + Math.random() * 0.02;
      this.faY  = 0.015 + Math.random() * 0.02;

      this.scale = 1;
      this.alpha = 1;
    }

    update(mx, my, isPressed, t) {
      if (isPressed) {
        const dx = mx - this.x, dy = my - this.y;
        const d  = Math.hypot(dx, dy) || 1;
        const pull = 3.5 + 6000 / (d * d + 200);
        this.vx = (this.vx + (dx / d) * pull) * 0.78;
        this.vy = (this.vy + (dy / d) * pull) * 0.78;
        const close = Math.max(0, 1 - d / 280);
        this.scale += (1 - close * 0.75 - this.scale) * 0.12;
        this.alpha += (1 - close * 0.6  - this.alpha)  * 0.12;
      } else {
        this.vx += Math.sin(t * this.fspX + this.foxX) * this.faX;
        this.vy += Math.cos(t * this.fspY + this.foxY) * this.faY;
        const spd  = Math.hypot(this.vx, this.vy);
        const damp = spd > 0.6 ? 0.96 : 0.985;
        this.vx *= damp; this.vy *= damp;

        const pad = 60, fy = FLOOR_Y - 50;
        if (this.x < pad)     this.vx += (pad - this.x)       * 0.04;
        if (this.x > W - pad) this.vx -= (this.x - (W - pad)) * 0.04;
        if (this.y < pad)     this.vy += (pad - this.y)        * 0.04;
        if (this.y > fy)      this.vy -= (this.y - fy)         * 0.07;

        this.scale += (1 - this.scale) * 0.08;
        this.alpha += (1 - this.alpha)  * 0.08;
      }
      this.x += this.vx;
      this.y += this.vy;
    }

    draw() {
      const dist = FLOOR_Y - this.y;

      if (dist > 0 && dist < 420) {
        const rAlpha = Math.max(0, (1 - dist / 420) * 0.5 * this.alpha);
        const rScale = this.scale * Math.max(0, 1 - dist / 700);
        ctx.save();
        ctx.translate(this.x, FLOOR_Y + dist);
        ctx.scale(rScale, -rScale);
        ctx.globalAlpha  = rAlpha;
        ctx.font         = this.font;
        ctx.fillStyle    = this.color;
        ctx.textAlign    = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(this.text, 0, 0);
        ctx.restore();
      }

      ctx.save();
      ctx.translate(this.x, this.y);
      ctx.scale(this.scale, this.scale);
      ctx.globalAlpha  = Math.max(0, this.alpha);
      ctx.font         = this.font;
      ctx.fillStyle    = this.color;
      ctx.textAlign    = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(this.text, 0, 0);
      ctx.restore();
    }
  }

  const words = tags.map(t => new Word(t));

  let mx = W/2, my = H/2;
  let pressed = false, tick = 0;
  let throwVx = 0, throwVy = 0, lastMx = 0, lastMy = 0;

  function onRelease(rx, ry) {
    pressed = false;
    if (cursor) cursor.classList.remove('pressed');
    const spd = Math.hypot(throwVx, throwVy);
    for (const w of words) {
      if (spd > 1.5) {
        w.vx += throwVx * 3 + (Math.random() - 0.5) * 6;
        w.vy += throwVy * 3 + (Math.random() - 0.5) * 6;
      } else {
        const dx = w.x - rx, dy = w.y - ry, d = Math.hypot(dx, dy) || 1;
        w.vx += (dx / d) * (30 + Math.random() * 20);
        w.vy += (dy / d) * (30 + Math.random() * 20);
      }
    }
  }

  canvas.addEventListener('mousemove', e => {
    if (pressed) { throwVx = e.clientX - lastMx; throwVy = e.clientY - lastMy; }
    lastMx = mx = e.clientX; lastMy = my = e.clientY;
    if (cursor) { cursor.style.left = mx + 'px'; cursor.style.top = my + 'px'; }
  });
  canvas.addEventListener('mousedown', e => {
    pressed = true; throwVx = 0; throwVy = 0;
    lastMx = e.clientX; lastMy = e.clientY;
    if (cursor) cursor.classList.add('pressed');
  });
  canvas.addEventListener('mouseup', e => onRelease(e.clientX, e.clientY));

  canvas.addEventListener('touchstart', e => {
    const tp = e.touches[0];
    mx = lastMx = tp.clientX; my = lastMy = tp.clientY;
    throwVx = 0; throwVy = 0; pressed = true;
  }, { passive: true });
  canvas.addEventListener('touchmove', e => {
    e.preventDefault();
    const tp = e.touches[0];
    throwVx = tp.clientX - lastMx; throwVy = tp.clientY - lastMy;
    lastMx = mx = tp.clientX; lastMy = my = tp.clientY;
  }, { passive: false });
  canvas.addEventListener('touchend', () => onRelease(mx, my));

  function drawBg() {
    ctx.fillStyle = bgGrad; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = glowGrad; ctx.fillRect(0, 0, W, H);
  }

  function drawFloor() {
    ctx.beginPath();
    ctx.moveTo(0, FLOOR_Y); ctx.lineTo(W, FLOOR_Y);
    ctx.strokeStyle = lineGrad;
    ctx.lineWidth   = 1;
    ctx.stroke();
    ctx.fillStyle = fogGrad;
    ctx.fillRect(0, FLOOR_Y, W, H - FLOOR_Y);
  }

  function heroLoop() {
    tick++;
    ctx.clearRect(0, 0, W, H);
    drawBg();
    for (const w of words) w.update(mx, my, pressed, tick);
    for (const w of words) w.draw();
    drawFloor();
    requestAnimationFrame(heroLoop);
  }
  heroLoop();
}

function syncHeroHeight() {
  const grid = document.querySelector('.hero .right > div');
  const right = document.querySelector('.hero .right');
  const left = document.querySelector('.hero .left');
  const hero = document.querySelector('.hero');
  const section = document.querySelector('.section:has(.hero)');
  if (!grid || !left || !hero) return;

  if (window.innerWidth <= 768) {
    hero.style.height = 'auto';
    left.style.height = '';
    right.style.height = 'auto';
    if (section) section.style.height = 'auto';
    return;
  }

  const gridHeight = grid.offsetHeight;
  const style = window.getComputedStyle(right);
  const paddingTop = parseFloat(style.paddingTop);
  const paddingBottom = parseFloat(style.paddingBottom);
  const totalHeight = grid.offsetHeight + paddingTop + paddingBottom;

  hero.style.height = gridHeight + 'px';
  left.style.height = gridHeight + 100 + 'px';
  right.style.height = totalHeight + 'px';
  if (section) section.style.height = totalHeight + 'px';
}

function alignTimelineDotAndLine() {
  const timeline = document.querySelector('.history-timeline');
  const firstDot = document.querySelector('.timeline-dot');
  
  if (!timeline || !firstDot) return;

  const timelineRect = timeline.getBoundingClientRect();
  const dotRect = firstDot.getBoundingClientRect();
  const dotCenterX = dotRect.left - timelineRect.left + dotRect.width / 2;

  const existingStyle = document.getElementById('timeline-dynamic-style');
  if (existingStyle) existingStyle.remove();

  const style = document.createElement('style');
  style.id = 'timeline-dynamic-style';
  style.textContent = `
    .history-timeline::before {
      left: ${dotCenterX}px !important;
    }
  `;
  document.head.appendChild(style);
}

function initContentCardAnimation() {
  const grid = document.querySelector('.grid');
  if (!grid) return;

  function getCardsInVisualOrder() {
    const cols = grid.querySelectorAll('.col');
    if (!cols.length) return [];

    const allCards = [];
    cols.forEach((col, colIdx) => {
      col.querySelectorAll('.card').forEach(card => {
        allCards.push({
          card,
          colIdx,
          top: card.getBoundingClientRect().top,
        });
      });
    });

    allCards.sort((a, b) => {
      const rowDiff = a.top - b.top;
      if (Math.abs(rowDiff) < 60) return a.colIdx - b.colIdx;
      return rowDiff;
    });

    return allCards.map(item => item.card);
  }

  const allCards = grid.querySelectorAll('.card');
  allCards.forEach(card => card.classList.add('content-card-hidden'));

  const BASE_DELAY    = 180;
  const STAGGER_DELAY = 80;

  requestAnimationFrame(() => {
    const orderedCards = getCardsInVisualOrder();

    orderedCards.forEach((card, i) => {
      setTimeout(() => {
        card.classList.remove('content-card-hidden');
        card.classList.add('content-card-in');
      }, BASE_DELAY + i * STAGGER_DELAY);
    });
  });
}

function initCalendarOverflow() {
  const contentWrapper = document.querySelector('.content-wrapper');
  if (!contentWrapper) return;

  const body = document.body;
  const html = document.documentElement;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        body.style.overflowX = 'visible';
        html.style.overflowX = 'visible';
      } else {
        body.style.overflowX = 'hidden';
        html.style.overflowX = 'hidden';
      }
    });
  }, { threshold: 0.1 });

  observer.observe(contentWrapper);
}

// 실행
document.addEventListener('DOMContentLoaded', alignTimelineDotAndLine);
window.addEventListener('resize', alignTimelineDotAndLine);

/* ══════════════════════════════════════════════
   INITIALIZATION
══════════════════════════════════════════════ */

initPageLoader();

document.addEventListener('DOMContentLoaded', async function() {
  syncHeroHeight();
  window.addEventListener('resize', syncHeroHeight);

  const loaded = await loadHeaderFooter();
  
  if (loaded) {
    initNavigation();
    initHeaderScroll();
  }
  
  initSectionAnimations();
  initPopupModal();
  initFontLoading();
  
  initHeroSlideshow();
  initExploreCarousel();
  initScrollReveal();
  initCardHover();
  initStarburst();
  initNavbarShrink();
  initProgressBar();
  initWeeklyTitle();
  initFloatingCards();
  initHashtagHero();
  initContentCardAnimation();
  initCalendarOverflow();
});