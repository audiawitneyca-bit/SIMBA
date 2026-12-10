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

// 5. Instagram-Style Horizontal Slider untuk Kartu Program Beasiswa
(function initProgramCarousel() {
    const track = document.getElementById('programTrack');
    const prevBtn = document.getElementById('programPrev');
    const nextBtn = document.getElementById('programNext');
    const dotsWrap = document.getElementById('programDots');
    if (!track) return;

    const cards = Array.from(track.querySelectorAll('.program-card'));
    if (cards.length <= 1) return;

    function getStepWidth() {
        if (cards.length >= 2) {
            return cards[1].offsetLeft - cards[0].offsetLeft;
        }
        return cards[0].offsetWidth;
    }

    function getMaxScroll() {
        return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    function getVisibleCount() {
        const w = window.innerWidth;
        if (w <= 768) return 1;
        if (w <= 992) return 2;
        return 3;
    }

    function getTotalStops() {
        const visible = getVisibleCount();
        return Math.max(1, cards.length - visible + 1);
    }

    function buildDots() {
        if (!dotsWrap) return;
        const stops = getTotalStops();
        dotsWrap.innerHTML = '';
        for (let i = 0; i < stops; i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'carousel-dot' + (i === 0 ? ' active' : '');
            dot.setAttribute('aria-label', 'Slide ' + (i + 1));
            dot.addEventListener('click', () => scrollToIndex(i));
            dotsWrap.appendChild(dot);
        }
    }

    function getCurrentIndex() {
        const step = getStepWidth() || 1;
        const maxIdx = getTotalStops() - 1;
        if (getMaxScroll() > 0 && track.scrollLeft >= getMaxScroll() - 6) {
            return maxIdx;
        }
        return Math.min(maxIdx, Math.max(0, Math.round(track.scrollLeft / step)));
    }

    function scrollToIndex(idx) {
        const maxIdx = getTotalStops() - 1;
        const clamped = Math.min(maxIdx, Math.max(0, idx));
        const step = getStepWidth();
        const targetLeft = clamped === maxIdx ? getMaxScroll() : clamped * step;
        track.scrollTo({ left: targetLeft, behavior: 'smooth' });
    }

    function updateControls() {
        const maxScroll = getMaxScroll();
        const canSlide = maxScroll > 6;
        const activeIdx = getCurrentIndex();

        if (prevBtn) {
            prevBtn.style.display = canSlide ? 'grid' : 'none';
            prevBtn.disabled = track.scrollLeft <= 6;
        }
        if (nextBtn) {
            nextBtn.style.display = canSlide ? 'grid' : 'none';
            nextBtn.disabled = track.scrollLeft >= maxScroll - 6;
        }
        if (dotsWrap) {
            dotsWrap.style.display = canSlide ? 'flex' : 'none';
            Array.from(dotsWrap.children).forEach((dot, i) => {
                dot.classList.toggle('active', i === activeIdx);
            });
        }
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => scrollToIndex(getCurrentIndex() - 1));
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => scrollToIndex(getCurrentIndex() + 1));
    }

    // Keyboard arrow support
    track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            scrollToIndex(getCurrentIndex() + 1);
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            scrollToIndex(getCurrentIndex() - 1);
        }
    });

    // Mouse drag-to-slide support (seperti geser postingan IG di desktop)
    let isDown = false;
    let startX = 0;
    let startScroll = 0;
    let hasDragged = false;

    track.addEventListener('mousedown', (e) => {
        if (e.target.closest('a, button')) return;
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
            scrollToIndex(getCurrentIndex());
        }
    });

    track.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        const x = e.pageX - track.offsetLeft;
        const walk = (x - startX) * 1.25;
        if (Math.abs(walk) > 6) hasDragged = true;
        track.scrollLeft = startScroll - walk;
    });

    let scrollTimer = null;
    track.addEventListener('scroll', () => {
        if (scrollTimer) cancelAnimationFrame(scrollTimer);
        scrollTimer = requestAnimationFrame(updateControls);
    }, { passive: true });

    window.addEventListener('resize', () => {
        buildDots();
        updateControls();
    });

    buildDots();
    updateControls();
})();