/**
 * NeoNews Ads — public JavaScript.
 *
 * Ad-specific JS extracted from the theme's js/main.js.
 * Functions reference `neonewsData` which is already localized by the theme.
 *
 * @package NeoNews_Ads
 */

(function () {
    'use strict';

    // -----------------------------------------------------------------------
    // Consent helpers
    // -----------------------------------------------------------------------

    /**
     * Returns true when the current visitor has not opted out of marketing.
     *
     * @return {boolean}
     */
    function neonewsMarketingAllowed() {
        if (document.body.classList.contains('nn-consent-no-marketing') ||
            document.body.classList.contains('nn-consent-pending')) {
            return false;
        }
        return true;
    }

    // -----------------------------------------------------------------------
    // AdSense helpers
    // -----------------------------------------------------------------------

    /**
     * Push all pending adsbygoogle units.
     */
    function pushAdSenseUnits() {
        document.querySelectorAll('ins.adsbygoogle:not([data-adsbygoogle-status])').forEach(function () {
            try {
                (window.adsbygoogle = window.adsbygoogle || []).push({});
            } catch (e) {}
        });
    }

    /**
     * Dynamically load the AdSense script then push pending units.
     *
     * @param {Function} [callback]
     */
    function loadAdSenseScript(callback) {
        if (typeof neonewsData === 'undefined' || !neonewsData.consent) {
            if (callback) { callback(); }
            return;
        }

        var cfg = neonewsData.consent;
        if (!cfg.adsenseEnabled || !cfg.adsensePublisherId) {
            if (callback) { callback(); }
            return;
        }

        if (window.nnAdSenseLoaded) {
            pushAdSenseUnits();
            if (callback) { callback(); }
            return;
        }

        var script = document.createElement('script');
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + encodeURIComponent(cfg.adsensePublisherId);
        script.onload = function () {
            window.nnAdSenseLoaded = true;
            pushAdSenseUnits();
            if (callback) { callback(); }
        };
        document.head.appendChild(script);
    }

    // -----------------------------------------------------------------------
    // Consent scripts loader (analytics + AdSense)
    // -----------------------------------------------------------------------

    /**
     * Load all consent-gated scripts (GA + AdSense) after the user grants consent.
     */
    function loadConsentScripts() {
        if (typeof neonewsData === 'undefined' || !neonewsData.consent) {
            return;
        }

        var cfg = neonewsData.consent;
        if (cfg.analyticsEnabled && cfg.gaId && !window.nnGaLoaded) {
            var script = document.createElement('script');
            script.async = true;
            script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.gaId);
            script.onload = function () {
                window.dataLayer = window.dataLayer || [];
                function gtag() {
                    window.dataLayer.push(arguments);
                }
                window.gtag = gtag;
                gtag('js', new Date());
                gtag('config', cfg.gaId, { anonymize_ip: true });
                window.nnGaLoaded = true;
            };
            document.head.appendChild(script);
        }

        if (neonewsMarketingAllowed()) {
            loadAdSenseScript();
        }
    }

    /**
     * Show or hide consent-gated elements based on current marketing consent.
     */
    function syncMarketingVisibility() {
        var show = neonewsMarketingAllowed();

        document.querySelectorAll('.nn-consent-marketing, .nn-consent-marketing-hidden').forEach(function (el) {
            if (show) {
                el.classList.remove('nn-consent-marketing-hidden');
            } else {
                el.classList.add('nn-consent-marketing-hidden');
            }
        });
    }

    // -----------------------------------------------------------------------
    // Mobile sticky ad collapse
    // -----------------------------------------------------------------------

    /**
     * Collapsible mobile sticky ad banner.
     */
    function initMobileAdCollapse() {
        if (typeof neonewsData === 'undefined' || !neonewsData.mobileAd || !neonewsData.mobileAd.collapsible) {
            return;
        }

        var wrap = document.querySelector('.nn-ad-mobile-wrap');
        if (!wrap) {
            return;
        }

        var STORE_KEY = 'nn_mobile_ad_collapsed';
        var STORE_TTL = 30 * 60 * 1000; // 30 minutes

        function isCollapsed() {
            try {
                var item = JSON.parse(sessionStorage.getItem(STORE_KEY) || 'null');
                return item && item.collapsed && (Date.now() - item.ts < STORE_TTL);
            } catch (e) {
                return false;
            }
        }

        function saveState(collapsed) {
            try {
                sessionStorage.setItem(STORE_KEY, JSON.stringify({ collapsed: collapsed, ts: Date.now() }));
            } catch (e) {}
        }

        function updateBodyPadding() {
            var h = wrap.classList.contains('nn-ad-collapsed') ? 0 : (wrap.offsetHeight || 0);
            document.body.style.paddingBottom = h ? (h + 'px') : '';
            // also nudge floating WA icon
            var waFloat = document.querySelector('.nn-wa-float-right');
            if (waFloat) {
                waFloat.style.bottom = h ? ((h + 16) + 'px') : '';
            }
        }

        // Build toggle button
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nn-ad-mobile-collapse-btn';
        btn.setAttribute('aria-label', 'Collapse ad');

        var arrowSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="18 15 12 9 6 15"></polyline></svg>';
        var label = document.createElement('span');
        label.className = 'nn-ad-mobile-collapse-label';
        label.textContent = neonewsData.mobileAd.collapsedText || 'Ad';

        btn.innerHTML = arrowSvg;
        btn.appendChild(label);
        wrap.insertBefore(btn, wrap.firstChild);

        function setCollapsed(collapsed, animate) {
            if (animate) {
                wrap.classList.add('nn-ad-collapsing');
            }
            wrap.classList.toggle('nn-ad-collapsed', collapsed);
            btn.setAttribute('aria-label', collapsed ? 'Expand ad' : 'Collapse ad');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            label.textContent = collapsed
                ? (neonewsData.mobileAd.collapsedText || 'Ad')
                : '×';
            saveState(collapsed);
            setTimeout(function () {
                wrap.classList.remove('nn-ad-collapsing');
                updateBodyPadding();
            }, 260);
        }

        btn.addEventListener('click', function () {
            setCollapsed(!wrap.classList.contains('nn-ad-collapsed'), true);
        });

        // Restore previous state
        if (isCollapsed()) {
            setCollapsed(true, false);
        } else {
            label.textContent = '×';
            btn.setAttribute('aria-expanded', 'true');
        }

        updateBodyPadding();
        window.addEventListener('resize', updateBodyPadding);
    }

    // -----------------------------------------------------------------------
    // Expose functions globally so the theme's main.js guards can call them.
    // -----------------------------------------------------------------------
    window.initMobileAdCollapse    = initMobileAdCollapse;
    window.pushAdSenseUnits        = pushAdSenseUnits;
    window.loadAdSenseScript       = loadAdSenseScript;
    window.neonewsMarketingAllowed = neonewsMarketingAllowed;
    window.loadConsentScripts      = loadConsentScripts;
    window.syncMarketingVisibility = syncMarketingVisibility;

    // -----------------------------------------------------------------------
    // Self-init on DOMContentLoaded
    // -----------------------------------------------------------------------
    function init() {
        initMobileAdCollapse();
        syncMarketingVisibility();

        // Listen for consent changes broadcast by the theme's cookie banner.
        document.addEventListener('neonews:consent_updated', function () {
            syncMarketingVisibility();
            loadConsentScripts();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

}());
