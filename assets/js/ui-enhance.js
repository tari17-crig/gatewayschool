/**
 * Ernest Gateway Education Services - UI/UX enhancement layer
 *
 * Lightweight, dependency-free touches loaded on every page:
 *  - Scroll reveal for sections and cards (respects reduced motion)
 *  - Mobile navigation backdrop, close button, Escape key, focus handling and scroll lock
 *  - Sticky navbar elevation on scroll
 *  - Back-to-top button
 *  - Keyboard and touch swipe support for the homepage hero slider
 *  - Keyboard access for gallery items, lightbox close and slider dots
 *  - aria-current on the active navigation link
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        markActiveNav();
        initNavbarScroll();
        initMobileNav();
        initGalleryA11y();
        initReveal();
        initBackToTop();
        initSliderExtras();
    });

    function isTyping(e) {
        var t = e.target;
        return !!(t && t.closest && t.closest('input, textarea, select, [contenteditable="true"]'));
    }

    /* ---------------- Active navigation state (a11y) ---------------- */
    function markActiveNav() {
        document.querySelectorAll('.nav-links a.active').forEach(function (link) {
            link.setAttribute('aria-current', 'page');
        });
    }

    /* ---------------- Navbar elevation on scroll ---------------- */
    function initNavbarScroll() {
        var navbar = document.querySelector('.navbar');
        if (!navbar) return;

        var ticking = false;
        function update() {
            navbar.classList.toggle('scrolled', window.scrollY > 8);
            // Compact the sticky header once the user scrolls down
            document.body.classList.toggle('is-scrolled', window.scrollY > 140);
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    /* ---------------- Mobile navigation ---------------- */
    function initMobileNav() {
        var navLinks = document.querySelector('.nav-links');
        var toggle = document.querySelector('.menu-toggle');
        if (!navLinks || !toggle) return;

        var mq = window.matchMedia('(max-width: 768px)');
        if (!navLinks.id) navLinks.id = 'primary-nav';
        toggle.setAttribute('aria-controls', navLinks.id);

        var backdrop = document.createElement('div');
        backdrop.className = 'nav-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.appendChild(backdrop);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'nav-close';
        closeBtn.setAttribute('aria-label', 'Close navigation menu');
        closeBtn.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
        navLinks.insertBefore(closeBtn, navLinks.firstChild);

        var wasOpen = false;

        function syncState() {
            var mobile = mq.matches;
            if (!mobile && navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
            }
            var open = mobile && navLinks.classList.contains('active');

            backdrop.classList.toggle('show', open);
            document.body.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            var icon = toggle.querySelector('i');
            if (icon) {
                icon.className = open ? 'fas fa-times' : 'fas fa-bars';
            }
            if ('inert' in navLinks) {
                navLinks.inert = mobile && !open;
            }
            if (open && !wasOpen) {
                closeBtn.focus({ preventScroll: true });
            }
            wasOpen = open;
        }

        function closeNav(returnFocus) {
            if (navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
            }
            syncState();
            if (returnFocus) toggle.focus();
        }

        closeBtn.addEventListener('click', function () { closeNav(true); });
        backdrop.addEventListener('click', function () { closeNav(true); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && navLinks.classList.contains('active')) {
                closeNav(true);
            }
        });
        if (mq.addEventListener) {
            mq.addEventListener('change', syncState);
        } else if (mq.addListener) {
            mq.addListener(syncState);
        }

        // Keep UI in sync when the existing toggleMenu() opens the drawer
        var observer = new MutationObserver(syncState);
        observer.observe(navLinks, { attributes: true, attributeFilter: ['class'] });
        syncState();
    }

    /* ---------------- Gallery & lightbox keyboard access ---------------- */
    function initGalleryA11y() {
        document.querySelectorAll('.gallery-item').forEach(function (item) {
            var title = item.querySelector('.gallery-overlay h3');
            item.setAttribute('tabindex', '0');
            item.setAttribute('role', 'button');
            item.setAttribute('aria-label', 'View photo: ' + (title ? title.textContent.trim() : 'gallery image'));
            item.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    item.click();
                }
            });
        });

        var closeLb = document.querySelector('.close-lightbox');
        if (closeLb) {
            closeLb.setAttribute('role', 'button');
            closeLb.setAttribute('tabindex', '0');
            closeLb.setAttribute('aria-label', 'Close photo viewer');
            closeLb.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    closeLb.click();
                }
            });
        }
    }

    /* ---------------- Scroll reveal ---------------- */
    function initReveal() {
        if (reduceMotion || !('IntersectionObserver' in window)) return;

        var selectors = [
            '.section-header',
            '.about-content > p',
            '.feature-card',
            '.holistic-image',
            '.holistic-text',
            '.service-card',
            '.admin-card',
            '.vh-large',
            '.vh-small',
            '.vh-card',
            '.why-image',
            '.why-text',
            '.testimonial-card',
            '.cta-content',
            '.story-image',
            '.story-text',
            '.empowering-content',
            '.mvo-card',
            '.values-image',
            '.values-text',
            '.sports-text',
            '.sports-image',
            '.mdd-image',
            '.mdd-text',
            '.step-card',
            '.requirements-list',
            '.requirements-image',
            '.fees-table',
            '.admission-form',
            '.form-container',
            '.info-container',
            '.map-container',
            '.hours-card',
            '.gallery-item',
            '.thank-you-content'
        ].join(', ');

        var targets = Array.prototype.slice.call(document.querySelectorAll(selectors));
        if (!targets.length) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

        targets.forEach(function (el) {
            // Skip anything already fixed/absolutely positioned (lightbox etc.)
            var pos = window.getComputedStyle(el).position;
            if (pos === 'fixed' || pos === 'absolute') return;

            el.classList.add('reveal');

            // Stagger siblings inside the same grid/list for a calm cascade
            if (el.parentElement) {
                var siblings = Array.prototype.filter.call(el.parentElement.children, function (c) {
                    return c.classList.contains('reveal');
                });
                var idx = siblings.indexOf(el);
                if (idx > 0) {
                    el.style.setProperty('--reveal-delay', Math.min(idx, 5) * 70 + 'ms');
                }
            }

            var rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                // Already in the first viewport: show shortly after paint
                window.requestAnimationFrame(function () {
                    el.classList.add('is-visible');
                });
            } else {
                observer.observe(el);
            }
        });
    }

    /* ---------------- Back to top ---------------- */
    function initBackToTop() {
        if (document.querySelector('.back-to-top')) return;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'back-to-top';
        btn.setAttribute('aria-label', 'Back to top');
        btn.innerHTML = '<i class="fas fa-arrow-up" aria-hidden="true"></i>';
        document.body.appendChild(btn);

        function toggle() {
            btn.classList.toggle('show', window.scrollY > 520);
        }
        window.addEventListener('scroll', toggle, { passive: true });
        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
        toggle();
    }

    /* ---------------- Hero slider keyboard + swipe ---------------- */
    function initSliderExtras() {
        var slider = document.querySelector('.hero-slider');
        if (!slider || typeof window.plusSlides !== 'function') return;

        document.querySelectorAll('.slider-controls .dot').forEach(function (dot, i) {
            dot.setAttribute('role', 'button');
            dot.setAttribute('tabindex', '0');
            dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
            dot.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    dot.click();
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.altKey || e.ctrlKey || e.metaKey || isTyping(e)) return;
            if (e.key === 'ArrowLeft') window.plusSlides(-1);
            if (e.key === 'ArrowRight') window.plusSlides(1);
        });

        var startX = null;
        slider.addEventListener('touchstart', function (e) {
            if (e.touches && e.touches.length === 1) {
                startX = e.touches[0].clientX;
            }
        }, { passive: true });
        slider.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var endX = e.changedTouches && e.changedTouches[0] ? e.changedTouches[0].clientX : startX;
            var delta = endX - startX;
            if (Math.abs(delta) > 48) {
                window.plusSlides(delta < 0 ? 1 : -1);
            }
            startX = null;
        }, { passive: true });
    }
})();
