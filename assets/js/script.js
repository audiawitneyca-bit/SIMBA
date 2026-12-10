// 1. Navbar berubah warna saat di-scroll
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    if (window.scrollY > 40) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// 2. Toggle Menu Mobile
const menuToggle = document.getElementById('menuToggle');
const navLinks = document.getElementById('navLinks');
if (menuToggle) {
    menuToggle.addEventListener('click', () => {
        navLinks.classList.toggle('open');
    });
}

// 3. Interactive Tab Syarat Beasiswa
const tabBtns = document.querySelectorAll('.tab-btn');
const tabPanes = document.querySelectorAll('.tab-pane');

tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        tabBtns.forEach(b => b.classList.remove('active'));
        tabPanes.forEach(p => p.classList.remove('active'));

        btn.classList.add('active');
        const target = document.getElementById(btn.dataset.tab);
        if (target) target.classList.add('active');
    });
});

// 4. Animasi Scroll Reveal & Counter Angka Awardee
const reveals = document.querySelectorAll('.reveal');
const counters = document.querySelectorAll('.stat-number');
let counterStarted = false;

function handleScroll() {
    const triggerBottom = window.innerHeight * 0.88;

    reveals.forEach(el => {
        const boxTop = el.getBoundingClientRect().top;
        if (boxTop < triggerBottom) {
            el.classList.add('active');
        }
    });

    // Jalankan counter saat bagian statistik terlihat
    const statsSection = document.getElementById('statistik');
    if (statsSection && !counterStarted) {
        const statsTop = statsSection.getBoundingClientRect().top;
        if (statsTop < triggerBottom) {
            counterStarted = true;
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const increment = target / 60;
                let current = 0;

                const updateCounter = () => {
                    current += increment;
                    if (current < target) {
                        counter.innerText = Math.ceil(current).toLocaleString('id-ID');
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.innerText = target.toLocaleString('id-ID');
                    }
                };
                updateCounter();
            });
        }
    }
}

window.addEventListener('scroll', handleScroll);
handleScroll(); // Panggil saat halaman pertama dimuat

// 5. Infinite Looping Horizontal Slider untuk Kartu Program Beasiswa
(function initProgramCarousel() {
    const wrapper = document.getElementById('programCarousel');
    const track = document.getElementById('programTrack');
    const prevBtn = document.getElementById('programPrev');
    const nextBtn = document.getElementById('programNext');
    const dotsWrap = document.getElementById('programDots');
    if (!track) return;

    const originalCards = Array.from(track.querySelectorAll('.program-card'));
    const totalOriginal = originalCards.length;
    if (totalOriginal <= 1) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let isLooping = false;
    let isDown = false;
    let isPaused = false;
    let isInView = true;
    let startX = 0;
    let startScroll = 0;
    let hasDragged = false;
    let settleTimer = null;
    let rafId = null;
    let autoTimer = null;
    let pendingTargetIdx = null;

    function getVisibleCount() {
        const w = window.innerWidth;
        if (w <= 768) return 1;
        if (w <= 992) return 2;
        return 3;
    }

    function getAllCards() {
        return Array.from(track.querySelectorAll('.program-card'));
    }

    function getStepWidth() {
        const all = getAllCards();
        if (all.length >= 2) {
            return all[1].offsetLeft - all[0].offsetLeft;
        }
        return all[0] ? all[0].offsetWidth : 1;
    }

    function jumpInstant(leftPos) {
        track.style.scrollBehavior = 'auto';
        track.style.scrollSnapType = 'none';
        track.scrollLeft = leftPos;
        void track.offsetWidth;
        track.style.scrollSnapType = '';
        track.style.scrollBehavior = '';
    }

    function makeClone(card) {
        const clone = card.cloneNode(true);
        clone.dataset.clone = 'true';
        clone.setAttribute('aria-hidden', 'true');
        clone.classList.add('active');
        clone.querySelectorAll('a, button').forEach(el => {
            el.setAttribute('tabindex', '-1');
        });
        return clone;
    }

    function teardownClones() {
        track.querySelectorAll('.program-card[data-clone="true"]').forEach(el => el.remove());
        isLooping = false;
    }

    function setupLoopMode() {
        const shouldLoop = totalOriginal > getVisibleCount();
        teardownClones();

        if (!shouldLoop) {
            jumpInstant(0);
            buildDots();
            updateControls();
            stopAutoPlay();
            return;
        }

        // Pastikan kartu asli terlihat agar tidak menunggu reveal saat di-slide
        originalCards.forEach(card => card.classList.add('active'));

        // Kloning 1 set penuh di awal dan 1 set penuh di akhir agar loop mulus 360 derajat
        const prefixFrag = document.createDocumentFragment();
        const suffixFrag = document.createDocumentFragment();
        originalCards.forEach(card => {
            prefixFrag.appendChild(makeClone(card));
            suffixFrag.appendChild(makeClone(card));
        });

        track.insertBefore(prefixFrag, track.firstChild);
        track.appendChild(suffixFrag);
        isLooping = true;

        const step = getStepWidth();
        jumpInstant(totalOriginal * step);

        buildDots();
        updateControls();
        startAutoPlay();
    }

    function getRawIndex() {
        const step = getStepWidth() || 1;
        return Math.round(track.scrollLeft / step);
    }

    function getActiveOriginalIndex() {
        if (!isLooping) return 0;
        const rawIdx = getRawIndex();
        return ((rawIdx - totalOriginal) % totalOriginal + totalOriginal) % totalOriginal;
    }

    function recenterIfNeeded() {
        if (!isLooping || isDown) return;
        const step = getStepWidth();
        if (!step) return;

        const rawIdx = getRawIndex();
        if (rawIdx < totalOriginal) {
            const offset = track.scrollLeft - rawIdx * step;
            jumpInstant((rawIdx + totalOriginal) * step + offset);
        } else if (rawIdx >= totalOriginal * 2) {
            const offset = track.scrollLeft - rawIdx * step;
            jumpInstant((rawIdx - totalOriginal) * step + offset);
        }
    }

    function buildDots() {
        if (!dotsWrap) return;
        dotsWrap.innerHTML = '';
        if (!isLooping) return;

        for (let i = 0; i < totalOriginal; i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'carousel-dot' + (i === 0 ? ' active' : '');
            dot.setAttribute('aria-label', 'Slide ' + (i + 1));
            dot.addEventListener('click', () => {
                recenterIfNeeded();
                const step = getStepWidth();
                track.scrollTo({ left: (totalOriginal + i) * step, behavior: 'smooth' });
                resetAutoPlay();
            });
            dotsWrap.appendChild(dot);
        }
    }

    function updateControls() {
        const activeIdx = getActiveOriginalIndex();

        if (prevBtn) {
            prevBtn.style.display = isLooping ? 'grid' : 'none';
            prevBtn.disabled = false;
        }
        if (nextBtn) {
            nextBtn.style.display = isLooping ? 'grid' : 'none';
            nextBtn.disabled = false;
        }
        if (dotsWrap) {
            dotsWrap.style.display = isLooping ? 'flex' : 'none';
            Array.from(dotsWrap.children).forEach((dot, i) => {
                dot.classList.toggle('active', i === activeIdx);
            });
        }
    }

    function stepSlide(delta) {
        if (!isLooping) return;
        let baseIdx;
        if (pendingTargetIdx !== null && pendingTargetIdx + delta >= 1 && pendingTargetIdx + delta < totalOriginal * 3 - 1) {
            baseIdx = pendingTargetIdx;
        } else {
            recenterIfNeeded();
            baseIdx = getRawIndex();
        }
        const step = getStepWidth();
        const targetIdx = baseIdx + delta;
        pendingTargetIdx = targetIdx;
        track.scrollTo({ left: targetIdx * step, behavior: 'smooth' });
    }

    function stopAutoPlay() {
        if (autoTimer) {
            clearInterval(autoTimer);
            autoTimer = null;
        }
    }

    function startAutoPlay() {
        stopAutoPlay();
        if (!isLooping || prefersReducedMotion.matches) return;
        autoTimer = setInterval(() => {
            if (!isPaused && !isDown && isInView && !document.hidden) {
                stepSlide(1);
            }
        }, 4200);
    }

    function resetAutoPlay() {
        if (isLooping && !prefersReducedMotion.matches) {
            startAutoPlay();
        }
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            stepSlide(-1);
            resetAutoPlay();
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            stepSlide(1);
            resetAutoPlay();
        });
    }

    // Keyboard arrow support
    track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            stepSlide(1);
            resetAutoPlay();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            stepSlide(-1);
            resetAutoPlay();
        }
    });

    // Pause otomatis saat user hover / fokus / sentuh agar tidak mengganggu saat membaca
    if (wrapper) {
        wrapper.addEventListener('mouseenter', () => { isPaused = true; });
        wrapper.addEventListener('mouseleave', () => { isPaused = false; });
        wrapper.addEventListener('focusin', () => { isPaused = true; });
        wrapper.addEventListener('focusout', () => { isPaused = false; });
        wrapper.addEventListener('touchstart', () => { isPaused = true; }, { passive: true });
        wrapper.addEventListener('touchend', () => {
            isPaused = false;
            resetAutoPlay();
        }, { passive: true });
    }

    // Pause saat carousel berada di luar layar
    if ('IntersectionObserver' in window && wrapper) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                isInView = entry.isIntersecting;
            });
        }, { threshold: 0.2 });
        observer.observe(wrapper);
    }

    // Mouse drag-to-slide support
    track.addEventListener('mousedown', (e) => {
        if (!isLooping || e.target.closest('a, button')) return;
        pendingTargetIdx = null;
        recenterIfNeeded();
        isDown = true;
        hasDragged = false;
        startX = e.pageX - track.offsetLeft;
        startScroll = track.scrollLeft;
        track.classList.add('is-dragging');
    });

    window.addEventListener('mouseup', () => {
        if (!isDown) return;
        isDown = false;
        track.classList.remove('is-dragging');
        if (hasDragged) {
            const step = getStepWidth();
            const snapped = getRawIndex();
            track.scrollTo({ left: snapped * step, behavior: 'smooth' });
            resetAutoPlay();
        }
    });

    track.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        const x = e.pageX - track.offsetLeft;
        const walk = (x - startX) * 1.25;
        if (Math.abs(walk) > 6) hasDragged = true;
        track.scrollLeft = startScroll - walk;
    });

    // Sinkronisasi dot & teleport diam-diam saat scroll selesai (seamless infinite loop)
    track.addEventListener('scroll', () => {
        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(updateControls);

        if (settleTimer) clearTimeout(settleTimer);
        settleTimer = setTimeout(() => {
            pendingTargetIdx = null;
            recenterIfNeeded();
            updateControls();
        }, 160);
    }, { passive: true });

    if ('onscrollend' in window) {
        track.addEventListener('scrollend', () => {
            if (settleTimer) clearTimeout(settleTimer);
            pendingTargetIdx = null;
            recenterIfNeeded();
            updateControls();
        });
    }

    let lastVisibleCount = getVisibleCount();
    window.addEventListener('resize', () => {
        const curVisible = getVisibleCount();
        if (curVisible !== lastVisibleCount) {
            lastVisibleCount = curVisible;
            setupLoopMode();
        } else if (isLooping) {
            const active = getActiveOriginalIndex();
            jumpInstant((totalOriginal + active) * getStepWidth());
            updateControls();
        }
    });

    setupLoopMode();
})();