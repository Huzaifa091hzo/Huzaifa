/* ============================================================
   main.js  –  Portfolio Client-Side JavaScript
   Covers: Dark mode, Navbar, Slider, DOM manipulation,
           AJAX project loading, Form Validation, Scroll Reveal
   ============================================================ */

'use strict';

/* ---- Helpers --------------------------------------------- */
const qs  = (sel, ctx = document) => ctx.querySelector(sel);
const qsa = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

//    1. DARK / LIGHT THEME TOGGLE
    
(function initTheme() {
    const btn  = qs('#theme-toggle');
    const saved = localStorage.getItem('theme');
    if (saved === 'light') document.body.classList.add('light');
    updateIcon();

    btn?.addEventListener('click', () => {
        document.body.classList.toggle('light');
        localStorage.setItem('theme', document.body.classList.contains('light') ? 'light' : 'dark');
        updateIcon();
    });

    function updateIcon() {
        if (btn) btn.textContent = document.body.classList.contains('light') ? '🌙' : '☀️';
    }
})();

//    2. STICKY NAVBAR + HAMBURGER MENU
 
(function initNavbar() {
    const navbar = qs('#navbar');
    const toggle = qs('#nav-toggle');
    const links  = qs('.nav-links');

    // Add scrolled class for blur/background
    window.addEventListener('scroll', () => {
        navbar?.classList.toggle('scrolled', window.scrollY > 40);
    }, { passive: true });

    // Hamburger
    toggle?.addEventListener('click', () => {
        links?.classList.toggle('open');
    });

    // Close mobile menu when a link is clicked
    qsa('.nav-links a').forEach(a => {
        a.addEventListener('click', () => links?.classList.remove('open'));
    });

    // Active link highlight on scroll
    const sections = qsa('section[id]');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                qsa('.nav-links a').forEach(a => {
                    a.style.color = a.getAttribute('href') === '#' + e.target.id
                        ? 'var(--text)' : '';
                });
            }
        });
    }, { threshold: 0.4 });
    sections.forEach(s => observer.observe(s));
})();

//    3. TYPED TEXT EFFECT  (hero subtitle cycles through roles)
  
(function initTyped() {
    const el = qs('#typed-text');
    if (!el) return;

    const words = ['Full-Stack Developer', 'Network Engineer', 'Database Designer', 'Problem Solver'];
    let wi = 0, ci = 0, deleting = false;

    function tick() {
        const word    = words[wi];
        const current = deleting ? word.slice(0, ci--) : word.slice(0, ci++);
        el.textContent = current;

        let delay = deleting ? 60 : 100;
        if (!deleting && ci > word.length)       { deleting = true; delay = 1400; }
        else if (deleting && ci < 0)              { deleting = false; wi = (wi + 1) % words.length; ci = 0; delay = 400; }

        setTimeout(tick, delay);
    }
    tick();
})();


//    4. IMAGE / QUOTE SLIDER

(function initSlider() {
    const track  = qs('.slider-track');
    const dots   = qsa('.slider-dot');
    const prevBtn = qs('#slider-prev');
    const nextBtn = qs('#slider-next');
    if (!track) return;

    let current = 0;
    const total = qsa('.slide').length;

    function goTo(idx) {
        current = (idx + total) % total;
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((d, i) => d.classList.toggle('active', i === current));
    }

    prevBtn?.addEventListener('click', () => goTo(current - 1));
    nextBtn?.addEventListener('click', () => goTo(current + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => goTo(i)));

    // Auto-advance every 5 s
    let timer = setInterval(() => goTo(current + 1), 5000);
    track.parentElement?.addEventListener('mouseenter', () => clearInterval(timer));
    track.parentElement?.addEventListener('mouseleave', () => {
        timer = setInterval(() => goTo(current + 1), 5000);
    });

    goTo(0);
})();

//    5. PROJECTS — AJAX LOAD WITH CATEGORY FILTER
(function initProjects() {
    const grid    = qs('#projects-grid');
    const filters = qsa('.filter-btn');
    if (!grid) return;

    function loadProjects(category = 'all') {
        grid.innerHTML = '<p class="loading-msg">Loading projects…</p>';

        fetch(`php/get_projects.php?category=${encodeURIComponent(category)}`)
            .then(res => {
                if (!res.ok) throw new Error('Network error');
                return res.json();
            })
            .then(data => renderProjects(data.projects))
            .catch(() => {
                grid.innerHTML = '<p class="loading-msg">Could not load projects. Check PHP/DB setup.</p>';
            });
    }

    function renderProjects(projects) {
        if (!projects || projects.length === 0) {
            grid.innerHTML = '<p class="loading-msg">No projects found.</p>';
            return;
        }

        grid.innerHTML = projects.map((p, i) => `
            <article class="project-card" style="animation-delay:${i * 0.07}s">
                ${p.featured == 1 ? '<span class="featured-badge">★ Featured</span>' : ''}
                <h3>${escHtml(p.title)}</h3>
                <p>${escHtml(p.description)}</p>
                <div class="project-tech">
                    ${p.tech_stack ? p.tech_stack.split(',').map(t => `<span class="tech-tag">${escHtml(t.trim())}</span>`).join('') : ''}
                </div>
                <div class="project-links">
                    ${p.github_url ? `<a href="${escHtml(p.github_url)}" target="_blank" rel="noopener" class="project-link">GitHub →</a>` : ''}
                    ${p.live_url   ? `<a href="${escHtml(p.live_url)}"   target="_blank" rel="noopener" class="project-link">Live Demo →</a>` : ''}
                </div>
            </article>
        `).join('');
    }

    filters.forEach(btn => {
        btn.addEventListener('click', () => {
            filters.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            loadProjects(btn.dataset.filter);
        });
    });

    // Initial load
    loadProjects('all');
})();

//    6. CONTACT FORM — CLIENT-SIDE VALIDATION + AJAX SUBMIT
(function initContactForm() {
    const form   = qs('#contact-form');
    const status = qs('#form-status');
    if (!form) return;

    // ---- Validation rules --------------------------------
    const rules = {
        name:    { min: 2,   msg: 'Name must be at least 2 characters.' },
        email:   { pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, msg: 'Please enter a valid email.' },
        message: { min: 10,  msg: 'Message must be at least 10 characters.' },
    };

    function showError(field, msg) {
        const input = form.elements[field];
        const errEl = form.querySelector(`[data-error="${field}"]`);
        input?.classList.add('error');
        if (errEl) { errEl.textContent = msg; errEl.classList.add('show'); }
    }

    function clearError(field) {
        const input = form.elements[field];
        const errEl = form.querySelector(`[data-error="${field}"]`);
        input?.classList.remove('error');
        errEl?.classList.remove('show');
    }

    function validateAll() {
        let valid = true;
        Object.keys(rules).forEach(field => {
            clearError(field);
            const val  = form.elements[field]?.value.trim() ?? '';
            const rule = rules[field];
            let ok = true;
            if (rule.min    && val.length < rule.min)      ok = false;
            if (rule.pattern && !rule.pattern.test(val))   ok = false;
            if (!ok) { showError(field, rule.msg); valid = false; }
        });
        return valid;
    }

    // Real-time validation on blur
    Object.keys(rules).forEach(field => {
        form.elements[field]?.addEventListener('blur', () => {
            clearError(field);
            const val  = form.elements[field].value.trim();
            const rule = rules[field];
            let ok = true;
            if (rule.min     && val.length < rule.min)    ok = false;
            if (rule.pattern && !rule.pattern.test(val))  ok = false;
            if (!ok) showError(field, rule.msg);
        });
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        status.className = 'form-status';

        if (!validateAll()) return;

        const btn = form.querySelector('[type=submit]');
        btn.disabled = true;
        btn.textContent = 'Sending…';

        const data = new FormData(form);

        fetch('php/contact.php', { method: 'POST', body: data })
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    status.className   = 'form-status success';
                    status.textContent = json.message;
                    form.reset();
                } else {
                    const errs = json.errors?.join(' ') ?? 'Something went wrong.';
                    status.className   = 'form-status error';
                    status.textContent = errs;
                }
            })
            .catch(() => {
                status.className   = 'form-status error';
                status.textContent = 'Network error. Please try again.';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = 'Send Message';
            });
    });
})();


//    7. SCROLL REVEAL ANIMATION
(function initReveal() {
    const targets = qsa('.reveal');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.classList.add('visible');
                observer.unobserve(e.target);
            }
        });
    }, { threshold: 0.15 });
    targets.forEach(t => observer.observe(t));
})();

//    8. SKILL BAR ANIMATION (triggers when section visible)
(function initSkillBars() {
    const bars = qsa('.skill-bar-fill');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.style.width = e.target.dataset.width + '%';
                observer.unobserve(e.target);
            }
        });
    }, { threshold: 0.3 });
    bars.forEach(b => observer.observe(b));
})();

/*  Utility: escape HTML  */
function escHtml(str) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(str ?? ''));
    return d.innerHTML;
}