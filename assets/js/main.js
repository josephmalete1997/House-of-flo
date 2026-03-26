(function () {
    'use strict';

    var header = document.querySelector('.hof-header');
    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 24);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    var toggle = document.querySelector('.hof-nav-toggle');
    var menu = document.querySelector('.hof-nav');

    if (header && toggle && menu) {
        toggle.addEventListener('click', function () {
            var open = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            var ic = toggle.querySelector('i');
            if (ic) {
                ic.className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
            }
        });

        menu.querySelectorAll('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function () {
                menu.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduce && 'IntersectionObserver' in window) {
        var reveal = document.querySelectorAll('.hof-reveal');
        var io = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) {
                        e.target.classList.add('is-visible');
                        io.unobserve(e.target);
                    }
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
        );
        reveal.forEach(function (el) {
            io.observe(el);
        });
    } else {
        document.querySelectorAll('.hof-reveal').forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    var y = document.getElementById('hof-year');
    if (y) {
        y.textContent = String(new Date().getFullYear());
    }

    var CONSENT_KEY = 'hof_cookie_consent';
    var consentRoot = document.getElementById('hof-consent');
    var consentAccept = document.getElementById('hof-consent-accept');
    var consentReject = document.getElementById('hof-consent-reject');
    var cookieSettingsBtn = document.getElementById('hof-cookie-settings');

    function consentDismiss(choice) {
        try {
            localStorage.setItem(CONSENT_KEY, choice);
        } catch (e) {}
        document.documentElement.classList.add('hof-cookie-dismissed');
    }

    function consentOpen() {
        try {
            localStorage.removeItem(CONSENT_KEY);
        } catch (e) {}
        document.documentElement.classList.remove('hof-cookie-dismissed');
        if (consentAccept) {
            consentAccept.focus();
        }
    }

    if (consentRoot && consentAccept && consentReject) {
        consentAccept.addEventListener('click', function () {
            consentDismiss('accepted');
        });
        consentReject.addEventListener('click', function () {
            consentDismiss('rejected');
        });
    }

    if (cookieSettingsBtn) {
        cookieSettingsBtn.addEventListener('click', function () {
            consentOpen();
        });
    }

    if (
        consentRoot &&
        consentAccept &&
        !document.documentElement.classList.contains('hof-cookie-dismissed')
    ) {
        consentAccept.focus();
    }
})();
