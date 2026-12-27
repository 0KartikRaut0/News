/**
 * NeoNews Privacy — Cookie consent JavaScript
 * Extracted from wp-content/themes/neonews-theme/js/main.js
 *
 * @package NeoNews_Privacy
 */
(function () {
    'use strict';

    // ------------------------------------------------------------------
    // Helper — is marketing allowed right now?
    // ------------------------------------------------------------------
    function neonewsMarketingAllowed() {
        if (typeof neonewsData === 'undefined' || !neonewsData.consent) {
            return true;
        }
        var cfg = neonewsData.consent;
        if (!cfg.bannerEnabled) {
            return true;
        }
        if (!cfg.gateAds) {
            return true;
        }
        return cfg.level === 'all';
    }

    // ------------------------------------------------------------------
    // Load consent scripts (GA, custom snippets) dynamically after consent
    // ------------------------------------------------------------------
    function loadConsentScripts() {
        if (typeof neonewsData === 'undefined' || !neonewsData.consent) {
            return;
        }
        var cfg = neonewsData.consent;

        // Google Analytics
        if (cfg.analyticsEnabled && cfg.gaId && !window.nnGaLoaded) {
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.gaId);
            document.head.appendChild(s);
            s.onload = function () {
                window.dataLayer = window.dataLayer || [];
                function gtag() { dataLayer.push(arguments); }
                gtag('js', new Date());
                gtag('config', cfg.gaId, { anonymize_ip: true });
                window.nnGaLoaded = true;

                // Update consent signals now that GA is loaded.
                gtag('consent', 'update', {
                    'analytics_storage': 'granted',
                    'ad_storage': neonewsMarketingAllowed() ? 'granted' : 'denied',
                    'ad_user_data': neonewsMarketingAllowed() ? 'granted' : 'denied',
                    'ad_personalization': neonewsMarketingAllowed() ? 'granted' : 'denied'
                });
            };
        }

        // AdSense / Auto Ads
        if (typeof loadAdSenseScript === 'function') {
            loadAdSenseScript();
        }
    }

    // ------------------------------------------------------------------
    // syncMarketingVisibility — show/hide gated marketing elements
    // ------------------------------------------------------------------
    function syncMarketingVisibility() {
        // Allow external override.
        if (typeof window.syncMarketingVisibility === 'function' && window.syncMarketingVisibility !== syncMarketingVisibility) {
            return window.syncMarketingVisibility();
        }
        var show = neonewsMarketingAllowed();

        document.querySelectorAll('.nn-consent-marketing, .nn-consent-marketing-hidden').forEach(function (el) {
            if (show) {
                el.classList.remove('nn-consent-marketing-hidden');
            } else {
                el.classList.add('nn-consent-marketing-hidden');
            }
        });
    }

    // ------------------------------------------------------------------
    // applyCookieConsent — update body classes & consent signals
    // ------------------------------------------------------------------
    function applyCookieConsent(level) {
        var consentClasses = [
            'nn-consent-all',
            'nn-consent-essential',
            'nn-consent-pending',
            'nn-consent-no-marketing',
            'nn-consent-no-analytics',
            'nn-consent-no-statistics'
        ];

        consentClasses.forEach(function (className) {
            document.body.classList.remove(className);
        });

        if (level === 'all' || level === 'essential') {
            document.body.classList.add('nn-consent-' + level);
        } else {
            document.body.classList.add('nn-consent-pending');
        }

        if (typeof neonewsData !== 'undefined' && neonewsData.consent) {
            neonewsData.consent.level = level;

            var cfg = neonewsData.consent;
            if (cfg.bannerEnabled && cfg.gateAds && level !== 'all') {
                document.body.classList.add('nn-consent-no-marketing');
            }
            if (cfg.bannerEnabled && cfg.analyticsEnabled && level !== 'all') {
                document.body.classList.add('nn-consent-no-analytics');
            }
            if (cfg.bannerEnabled && cfg.gateStatistics && level !== 'all') {
                document.body.classList.add('nn-consent-no-statistics');
            }
        }

        syncMarketingVisibility();

        // Google Consent Mode v2 — update signal when user makes a choice.
        if (typeof gtag === 'function') {
            var analyticsVal = (level === 'all') ? 'granted' : 'denied';
            var marketingVal = (level === 'all') ? 'granted' : 'denied';
            gtag('consent', 'update', {
                'analytics_storage':  analyticsVal,
                'ad_storage':         marketingVal,
                'ad_user_data':       marketingVal,
                'ad_personalization': marketingVal
            });
        }

        if (level === 'all') {
            loadConsentScripts();
        }

        try {
            window.dispatchEvent(new Event('resize'));
        } catch (e) {}
    }

    // ------------------------------------------------------------------
    // initCookieConsent — banner UI + persistence
    // ------------------------------------------------------------------
    function initCookieConsent() {
        var banner = document.getElementById('nn-cookie-banner');
        if (!banner || typeof neonewsData === 'undefined') {
            return;
        }

        function setConsentCookie(value) {
            var maxAge = 365 * 24 * 60 * 60;
            document.cookie = 'neonews_cookie_consent=' + value + '; path=/; max-age=' + maxAge + '; SameSite=Lax';
            try {
                localStorage.setItem('neonews_cookie_consent', value);
            } catch (e) {}
        }

        function syncCookiePadding() {
            var extra = 0;
            var adBar = document.querySelector('.nn-ad-mobile-wrap');
            if (adBar && window.getComputedStyle(adBar).display !== 'none') {
                extra += adBar.offsetHeight || 0;
            }

            if (banner.classList.contains('nn-cookie-hidden')) {
                document.body.style.paddingBottom = extra ? extra + 'px' : '';
                return;
            }

            var bannerHeight = banner.offsetHeight || 0;
            document.body.style.paddingBottom = (bannerHeight + extra + 8) + 'px';
        }

        function hideBanner() {
            banner.classList.add('nn-cookie-hidden');
            banner.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('nn-cookie-visible');
            syncCookiePadding();
        }

        function showBanner() {
            banner.classList.remove('nn-cookie-hidden');
            banner.setAttribute('aria-hidden', 'false');
            document.body.classList.add('nn-cookie-visible');
            syncCookiePadding();
        }

        function saveConsent(value) {
            setConsentCookie(value);
            hideBanner();
            applyCookieConsent(value);

            var formData = new FormData();
            formData.append('action', 'neonews_cookie_consent');
            formData.append('nonce', neonewsData.nonce);
            formData.append('consent', value);

            fetch(neonewsData.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (data && data.success && data.data && data.data.config && neonewsData.consent) {
                        neonewsData.consent = data.data.config;
                        applyCookieConsent(value);
                    }
                })
                .catch(function () {});
        }

        // Read stored consent from localStorage / cookie.
        var stored = '';
        try {
            stored = localStorage.getItem('neonews_cookie_consent') || '';
        } catch (e) {}
        if (!stored && document.cookie.indexOf('neonews_cookie_consent=') !== -1) {
            var match = document.cookie.match(/neonews_cookie_consent=([^;]+)/);
            stored = match ? match[1] : '';
        }

        if (stored === 'all' || stored === 'essential') {
            hideBanner();
            applyCookieConsent(stored);
        } else {
            applyCookieConsent('');
            showBanner();
        }

        // Button listeners.
        banner.querySelectorAll('[data-consent]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                saveConsent(this.getAttribute('data-consent'));
            });
        });

        // Re-open banner from privacy page links.
        document.querySelectorAll('.nn-cookie-reopen').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                showBanner();
            });
        });

        window.addEventListener('resize', syncCookiePadding);
        syncCookiePadding();
    }

    // ------------------------------------------------------------------
    // Expose globally so the theme's main.js guard can call initCookieConsent
    // if it needs to, and so the ads plugin can call syncMarketingVisibility.
    // ------------------------------------------------------------------
    window.applyCookieConsent    = applyCookieConsent;
    window.syncMarketingVisibility = syncMarketingVisibility;

    // ------------------------------------------------------------------
    // Auto-init on DOMContentLoaded
    // ------------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        initCookieConsent();
    });

})();
