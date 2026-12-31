/**
 * Ernest Gateway Education Services - Dynamic Content Engine
 * 
 * Automatically synchronizes the website DOM with the latest content 
 * configured in the Admin Portal via /api/site_content.php
 */

(function () {
    'use strict';

    const CACHE_KEY = 'gateway_site_content_cache';
    const CACHE_TIME_KEY = 'gateway_site_content_time';
    const CACHE_TTL_MS = 60 * 1000; // 1 minute client cache

    // Run on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDynamicContent);
    } else {
        initDynamicContent();
    }

    async function initDynamicContent() {
        // First try to apply cached content instantly to eliminate any layout shift
        const cached = getCachedData();
        if (cached) {
            applySiteData(cached);
        }

        // Fetch fresh content in background or if no cache
        try {
            const freshData = await fetchSiteData();
            if (freshData) {
                setCachedData(freshData);
                applySiteData(freshData);
            }
        } catch (err) {
            console.warn('Gateway Dynamic Content: using fallback content', err);
        }
    }

    async function fetchSiteData() {
        const response = await fetch('api/site_content.php', {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            cache: 'no-cache'
        });

        if (!response.ok) return null;
        const result = await response.json();
        return result.success ? result.data : null;
    }

    function getCachedData() {
        try {
            const raw = localStorage.getItem(CACHE_KEY);
            const time = localStorage.getItem(CACHE_TIME_KEY);
            if (!raw || !time) return null;

            if (Date.now() - parseInt(time, 10) < CACHE_TTL_MS) {
                return JSON.parse(raw);
            }
        } catch (e) {
            return null;
        }
        return null;
    }

    function setCachedData(data) {
        try {
            localStorage.setItem(CACHE_KEY, JSON.stringify(data));
            localStorage.setItem(CACHE_TIME_KEY, Date.now().toString());
        } catch (e) {
            // Ignore quota errors
        }
    }

    function applySiteData(data) {
        if (!data) return;

        applyAnnouncementBanner(data.announcement);
        applyGeneralAndContacts(data.general);
        applySocialLinks(data.social);
        applyHeroSlides(data.hero_slides);
        applyAboutContent(data.about);
        applyAdministrators(data.administrators);
        applyServices(data.services);
        applyTestimonials(data.testimonials);
    }

    /**
     * 1. Top Announcement Bar
     */
    function applyAnnouncementBanner(announcement) {
        let existingBar = document.getElementById('gatewayAnnouncementBar');

        if (!announcement || !announcement.enabled) {
            if (existingBar) existingBar.remove();
            return;
        }

        if (!existingBar) {
            existingBar = document.createElement('div');
            existingBar.id = 'gatewayAnnouncementBar';
            existingBar.className = 'gateway-announcement-bar';
            
            // Inject styles once if needed
            if (!document.getElementById('gatewayAnnouncementStyle')) {
                const style = document.createElement('style');
                style.id = 'gatewayAnnouncementStyle';
                style.textContent = `
                    .gateway-announcement-bar {
                        background: linear-gradient(90deg, #071a10 0%, #0d3520 55%, #12452a 100%);
                        color: #ffffff;
                        padding: 9px 16px;
                        font-size: 0.84rem;
                        letter-spacing: 0.01em;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 12px;
                        text-align: center;
                        border-bottom: 1px solid rgba(200, 151, 56, 0.55);
                        position: relative;
                        z-index: 1000;
                    }
                    .gateway-announcement-bar .badge {
                        background-color: #c89738;
                        color: #071a10;
                        font-weight: 700;
                        padding: 3px 10px;
                        border-radius: 999px;
                        font-size: 0.7rem;
                        text-transform: uppercase;
                        letter-spacing: 0.08em;
                    }
                    .gateway-announcement-bar a {
                        color: #e2b04f;
                        text-decoration: underline;
                        text-underline-offset: 3px;
                        font-weight: 600;
                        margin-left: 6px;
                    }
                    .gateway-announcement-bar a:hover {
                        color: #ffffff;
                    }
                    @media (max-width: 640px) {
                        .gateway-announcement-bar {
                            font-size: 0.78rem;
                            padding: 8px 12px;
                        }
                    }
                `;
                document.head.appendChild(style);
            }

            document.body.insertBefore(existingBar, document.body.firstChild);
        }

        const badgeText = announcement.badge ? `<span class="badge">${escapeHtml(announcement.badge)}</span>` : '';
        const linkHtml = announcement.link ? `<a href="${escapeHtml(announcement.link)}">Learn more &rarr;</a>` : '';
        existingBar.innerHTML = `<div>${badgeText} <span>${escapeHtml(announcement.text || '')}</span> ${linkHtml}</div>`;
    }

    /**
     * 2. General Information & Contact Details (Phones, Emails, Address)
     */
    function applyGeneralAndContacts(general) {
        if (!general) return;

        // Top bar contacts
        const topBar = document.querySelector('.top-bar');
        if (topBar) {
            const addressSpan = topBar.querySelector('.fa-map-marker-alt')?.nextElementSibling;
            if (addressSpan && general.address_physical) {
                addressSpan.textContent = general.address_physical;
            }

            const phoneSpan = topBar.querySelector('.fa-phone-alt')?.nextElementSibling;
            if (phoneSpan && general.phone_primary) {
                phoneSpan.textContent = general.phone_primary;
            }

            const emailSpan = topBar.querySelector('.fa-envelope')?.nextElementSibling;
            if (emailSpan && general.email_primary) {
                emailSpan.textContent = general.email_primary;
            }
        }

        // Footer contacts
        const footerContact = document.querySelector('.footer .contact-info');
        if (footerContact) {
            const footerEmail = footerContact.querySelector('.fa-envelope')?.parentElement;
            if (footerEmail && general.email_secondary) {
                footerEmail.innerHTML = `<i class="fas fa-envelope"></i> ${escapeHtml(general.email_secondary)}`;
            }

            const footerAddress = footerContact.querySelector('.fa-map-marker-alt')?.parentElement;
            if (footerAddress && general.address_postal) {
                footerAddress.innerHTML = `<i class="fas fa-map-marker-alt"></i> ${escapeHtml(general.address_postal).replace(/\n/g, '<br>')}`;
            }

            const footerPhone = footerContact.querySelector('.fa-phone-alt')?.parentElement;
            if (footerPhone && general.phone_secondary) {
                const altPhones = [general.phone_secondary, general.phone_tertiary].filter(Boolean).join('<br>');
                footerPhone.innerHTML = `<i class="fas fa-phone-alt"></i> ${altPhones}`;
            }
        }

        // Footer copyright
        const footerCopy = document.querySelector('.footer-bottom p');
        if (footerCopy && general.copyright_text) {
            footerCopy.textContent = general.copyright_text;
        }

        // Motto
        const mottoElements = document.querySelectorAll('.motto');
        mottoElements.forEach(el => {
            if (general.motto) el.textContent = general.motto;
        });
    }

    /**
     * 3. Social Media Links
     */
    function applySocialLinks(social) {
        if (!social) return;

        const updateLink = (selector, url) => {
            if (!url) return;
            const links = document.querySelectorAll(selector);
            links.forEach(a => {
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            });
        };

        updateLink('a[aria-label="Facebook"], a .fa-facebook-f', social.facebook);
        updateLink('a[aria-label="Twitter"], a .fa-twitter', social.twitter);
        updateLink('a[aria-label="Instagram"], a .fa-instagram', social.instagram);
        updateLink('a[aria-label="LinkedIn"], a .fa-linkedin-in', social.linkedin);
    }

    /**
     * 4. Hero Slider Slides (index.html)
     */
    function applyHeroSlides(slides) {
        if (!slides || !Array.isArray(slides) || slides.length === 0) return;

        const slideDoms = document.querySelectorAll('.hero-slider .slide');
        if (slideDoms.length === 0) return;

        slides.forEach((slide, idx) => {
            if (idx >= slideDoms.length) return;
            const slideEl = slideDoms[idx];

            const img = slideEl.querySelector('img');
            if (img && slide.image) {
                img.src = slide.image;
            }

            const title = slideEl.querySelector('h2');
            if (title && slide.title) {
                title.textContent = slide.title;
            }

            const sub = slideEl.querySelector('p');
            if (sub && slide.subtitle) {
                sub.textContent = slide.subtitle;
            }

            const btn = slideEl.querySelector('a.btn-primary');
            if (btn) {
                if (slide.button_text) btn.textContent = slide.button_text;
                if (slide.button_link) btn.href = slide.button_link;
            }
        });
    }

    /**
     * 5. About Content & Key Stats
     */
    function applyAboutContent(about) {
        if (!about) return;

        // Homepage about summary
        const aboutSummary = document.querySelector('.about-content > p');
        if (aboutSummary && about.story_intro) {
            aboutSummary.textContent = about.story_intro;
        }

        // About us page vision
        const visionCard = document.querySelector('.vh-card.vision p, .mvo-card:nth-child(1) p');
        if (visionCard && about.vision) {
            visionCard.textContent = about.vision;
        }

        // About us page mission
        const historyCard = document.querySelector('.vh-card.history p, .mvo-card:nth-child(2) p');
        if (historyCard && about.mission) {
            historyCard.textContent = about.mission;
        }
    }

    /**
     * 6. Administrators & Leadership
     */
    function applyAdministrators(team) {
        if (!team || !Array.isArray(team) || team.length === 0) return;

        const adminCards = document.querySelectorAll('.admin-grid .admin-card');
        if (adminCards.length === 0) return;

        team.forEach((person, idx) => {
            if (idx >= adminCards.length) return;
            const card = adminCards[idx];

            const img = card.querySelector('img');
            if (img && person.image) {
                img.src = person.image;
                img.alt = person.name || 'Administrator';
            }

            const name = card.querySelector('h3');
            if (name && person.name) {
                name.textContent = person.name;
            }

            const role = card.querySelector('p');
            if (role && person.title) {
                role.textContent = person.title;
            }
        });
    }

    /**
     * 7. Services & Facilities
     */
    function applyServices(services) {
        if (!services || !Array.isArray(services) || services.length === 0) return;

        const serviceCards = document.querySelectorAll('.services-grid .service-card');
        if (serviceCards.length === 0) return;

        services.forEach((svc, idx) => {
            if (idx >= serviceCards.length) return;
            const card = serviceCards[idx];

            const img = card.querySelector('img');
            if (img && svc.image) {
                img.src = svc.image;
            }

            const title = card.querySelector('h3');
            if (title && svc.title) {
                title.textContent = svc.title;
            }

            const desc = card.querySelector('p');
            if (desc && svc.description) {
                desc.textContent = svc.description;
            }
        });
    }

    /**
     * 8. Testimonials
     */
    function applyTestimonials(testimonials) {
        if (!testimonials || !Array.isArray(testimonials) || testimonials.length === 0) return;

        const testimonialCards = document.querySelectorAll('.testimonials-grid .testimonial-card');
        if (testimonialCards.length === 0) return;

        testimonials.forEach((item, idx) => {
            if (idx >= testimonialCards.length) return;
            const card = testimonialCards[idx];

            const quote = card.querySelector('.testimonial-content p');
            if (quote && item.quote) {
                quote.textContent = item.quote;
            }

            const author = card.querySelector('.testimonial-author h4');
            if (author && item.name) {
                author.textContent = item.name;
            }

            const role = card.querySelector('.testimonial-author p');
            if (role && item.role) {
                role.textContent = item.role;
            }
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
})();
