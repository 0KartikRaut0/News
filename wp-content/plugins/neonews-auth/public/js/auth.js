/**
 * NeoNews Auth Plugin — Modal JS
 *
 * Extracted from wp-content/themes/neonews-theme/js/main.js
 * Covers: initAuthModal(), initUserMenu(), initLogoutConfirm(), showLogoutToast()
 *
 * Relies on `neonewsData` localized by the theme (nonce, ajaxUrl, i18n, captcha).
 *
 * @package NeoNewsAuth
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initUserMenu();
        initLogoutConfirm();
        initAuthModal();
        showLogoutToast();
    });

    /**
     * User dropdown menu (logged-in state).
     */
    function initUserMenu() {
        var menu = document.querySelector('.nn-user-menu');
        if (!menu) {
            return;
        }

        var toggle = menu.querySelector('.nn-user-toggle');
        if (!toggle) {
            return;
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = menu.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function () {
            menu.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        });
    }

    /**
     * Confirm before logging out.
     */
    function initLogoutConfirm() {
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a.nn-logout-link, a.nn-mobile-logout');
            if (!link) {
                return;
            }

            e.preventDefault();

            var message = (typeof neonewsData !== 'undefined' && neonewsData.i18n && neonewsData.i18n.logoutConfirm)
                ? neonewsData.i18n.logoutConfirm
                : 'Are you sure you want to log out?';

            if (window.confirm(message)) {
                window.location.href = link.getAttribute('href');
            }
        });
    }

    /**
     * Auth modal (login / register / forgot-password).
     */
    function initAuthModal() {
        var modal = document.getElementById('nn-auth-modal');
        if (!modal) {
            return;
        }

        // Pre-fill login form with saved credentials (Credential Management API).
        if (window.PasswordCredential && navigator.credentials && navigator.credentials.get) {
            navigator.credentials.get({ password: true, mediation: 'optional' })
                .then(function (cred) {
                    if (!cred) return;
                    var uEl = document.getElementById('nn-login-user');
                    var pEl = document.getElementById('nn-login-pass');
                    if (uEl && cred.id)       uEl.value = cred.id;
                    if (pEl && cred.password) pEl.value = cred.password;
                })
                .catch(function () {});
        }

        var loginForm    = document.getElementById('nn-login-form');
        var registerForm = document.getElementById('nn-register-form');
        var forgotForm   = document.getElementById('nn-forgot-form');
        var loginPanel   = document.getElementById('nn-auth-panel-login');
        var registerPanel = document.getElementById('nn-auth-panel-register');
        var forgotPanel  = document.getElementById('nn-auth-panel-forgot');
        var authTabs     = modal.querySelector('.nn-auth-tabs');
        var cfg          = typeof neonewsData !== 'undefined' ? neonewsData.captcha : null;
        var captchaScriptsLoaded = false;

        function loadScript(url) {
            return new Promise(function (resolve, reject) {
                if (!url) { resolve(); return; }
                var existing = document.querySelector('script[src="' + url + '"]');
                if (existing) { resolve(); return; }
                var script = document.createElement('script');
                script.src   = url;
                script.async = true;
                script.defer = true;
                script.onload  = resolve;
                script.onerror = reject;
                document.body.appendChild(script);
            });
        }

        function ensureCaptchaAssets() {
            if (!cfg || !cfg.enabled || !cfg.lazyLoad || captchaScriptsLoaded) {
                return Promise.resolve();
            }
            var chain = Promise.resolve();
            if (cfg.helperUrl && typeof window.nnInitCaptcha === 'undefined') {
                chain = loadScript(cfg.helperUrl);
            }
            return chain.then(function () {
                return loadScript(cfg.scriptUrl);
            }).then(function () {
                captchaScriptsLoaded = true;
            });
        }

        function panelError(panel) {
            return panel ? panel.querySelector('.nn-auth-error') : null;
        }

        function panelSuccess(panel) {
            return panel ? panel.querySelector('.nn-auth-success') : null;
        }

        function clearPanelMessages(panel) {
            var errorEl   = panelError(panel);
            var successEl = panelSuccess(panel);
            if (errorEl)   errorEl.hidden   = true;
            if (successEl) successEl.hidden = true;
        }

        function mountCaptcha(attempt) {
            attempt = attempt || 0;
            if (!window.nnInitCaptcha || !cfg || !cfg.enabled) { return; }
            window.nnInitCaptcha(cfg);
            if (!cfg.isInvisible && attempt < 12) {
                var pending = ['login', 'register'].some(function (ctx) {
                    var el = document.getElementById('nn-captcha-' + ctx);
                    return el && el.dataset.mounted !== '1';
                });
                if (pending) {
                    setTimeout(function () { mountCaptcha(attempt + 1); }, 250);
                }
            }
        }

        function switchTab(tab) {
            if (authTabs) {
                authTabs.hidden = tab === 'forgot';
            }
            modal.querySelectorAll('.nn-auth-tab').forEach(function (btn) {
                var active = btn.getAttribute('data-auth-tab') === tab;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            [loginPanel, registerPanel, forgotPanel].forEach(function (panel) {
                if (!panel) return;
                var name = panel.getAttribute('data-auth-panel');
                var show = name === tab;
                panel.classList.toggle('is-active', show);
                panel.hidden = !show;
                if (show) clearPanelMessages(panel);
            });

            mountCaptcha();
            var panelMap   = { login: loginPanel, register: registerPanel, forgot: forgotPanel };
            var activePanel = panelMap[tab] || loginPanel;
            var input = activePanel ? activePanel.querySelector('input:not([type="hidden"])') : null;
            if (input) {
                setTimeout(function () { input.focus(); }, 100);
            }
        }

        function openModal(tab) {
            modal.classList.add('active');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            var gt = document.getElementById('nn-guest-like-toast');
            if (gt) gt.remove();
            ensureCaptchaAssets().finally(function () {
                switchTab(tab || 'login');
            });
        }

        function closeModal() {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        function submitAuthForm(form, action, context) {
            var panel   = form.closest('.nn-auth-panel');
            var errorEl = panelError(panel);
            if (errorEl) errorEl.hidden = true;

            var runSubmit = function () {
                var formData = new FormData(form);
                formData.append('action', action);
                formData.append('nonce', neonewsData.nonce);

                fetch(neonewsData.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(function (r) {
                    var ct = r.headers.get('content-type') || '';
                    if (ct.indexOf('json') === -1) {
                        window.location.reload();
                        return Promise.reject('non-json');
                    }
                    return r.json();
                })
                .then(function (data) {
                    if (!data) return;
                    if (!data.success && data.data && data.data.code === 'nonce_fail' && data.data.fresh_nonce) {
                        neonewsData.nonce = data.data.fresh_nonce;
                        runSubmit();
                        return;
                    }
                    if (data.success) {
                        if (action === 'neonews_ajax_login' && window.PasswordCredential) {
                            var usernameEl = form.querySelector('[name="log"]');
                            var passwordEl = form.querySelector('[name="pwd"]');
                            if (usernameEl && passwordEl) {
                                var cred = new PasswordCredential({
                                    id:       usernameEl.value,
                                    password: passwordEl.value,
                                    name:     usernameEl.value
                                });
                                navigator.credentials.store(cred).catch(function () {});
                            }
                        }
                        window.location.href = data.data.redirect || neonewsData.homeUrl;
                        return;
                    }
                    if (errorEl) {
                        errorEl.textContent = data.data && data.data.message ? data.data.message : neonewsData.i18n.error;
                        errorEl.hidden = false;
                    }
                    if (window.nnResetCaptcha && cfg) {
                        window.nnResetCaptcha(cfg, context);
                    }
                })
                .catch(function (e) {
                    if (e === 'non-json') return;
                    if (errorEl) {
                        errorEl.textContent = neonewsData.i18n.error;
                        errorEl.hidden = false;
                    }
                });
            };

            if (window.nnGetCaptchaToken && cfg && cfg.enabled) {
                window.nnGetCaptchaToken(context, cfg).then(function (token) {
                    var tokenField = form.querySelector('.nn-captcha-token');
                    if (tokenField) tokenField.value = token;
                    runSubmit();
                }).catch(function () {
                    if (errorEl) {
                        errorEl.textContent = neonewsData.i18n.captcha || 'Please complete the CAPTCHA verification.';
                        errorEl.hidden = false;
                    }
                });
                return;
            }

            runSubmit();
        }

        // Event delegation — also catches dynamically-added open-login buttons (e.g. guest toast).
        document.addEventListener('click', function (e) {
            if (e.target.closest('.nn-open-login')) {
                e.preventDefault();
                openModal('login');
            } else if (e.target.closest('.nn-open-signup')) {
                e.preventDefault();
                openModal('register');
            }
        });

        modal.querySelectorAll('.nn-auth-tab, [data-auth-tab]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                switchTab(btn.getAttribute('data-auth-tab'));
            });
        });

        modal.querySelectorAll('[data-close-modal]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('active')) {
                closeModal();
            }
        });

        if (loginForm && typeof neonewsData !== 'undefined') {
            loginForm.addEventListener('submit', function (e) {
                e.preventDefault();
                submitAuthForm(loginForm, 'neonews_ajax_login', 'login');
            });
        }

        if (registerForm && typeof neonewsData !== 'undefined') {
            registerForm.addEventListener('submit', function (e) {
                e.preventDefault();
                submitAuthForm(registerForm, 'neonews_ajax_register', 'register');
            });
        }

        if (forgotForm && typeof neonewsData !== 'undefined') {
            forgotForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var panel     = forgotForm.closest('.nn-auth-panel');
                var errorEl   = panelError(panel);
                var successEl = panelSuccess(panel);
                clearPanelMessages(panel);

                var formData = new FormData(forgotForm);
                formData.append('action', 'neonews_ajax_lost_password');
                formData.append('nonce', neonewsData.nonce);

                fetch(neonewsData.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        if (successEl) {
                            successEl.textContent = data.data && data.data.message ? data.data.message : '';
                            successEl.hidden = false;
                        }
                        forgotForm.reset();
                        return;
                    }
                    if (errorEl) {
                        errorEl.textContent = data.data && data.data.message ? data.data.message : neonewsData.i18n.error;
                        errorEl.hidden = false;
                        if (data.data && data.data.code === 'not_found' && registerPanel) {
                            errorEl.innerHTML = errorEl.textContent + ' <button type="button" class="nn-auth-link-btn" data-auth-tab="register">' + (neonewsData.i18n.signUp || 'Sign up') + '</button>';
                            errorEl.querySelector('[data-auth-tab="register"]').addEventListener('click', function (ev) {
                                ev.preventDefault();
                                switchTab('register');
                            });
                        }
                    }
                })
                .catch(function () {
                    if (errorEl) {
                        errorEl.textContent = neonewsData.i18n.error;
                        errorEl.hidden = false;
                    }
                });
            });
        }

        /* ── Show / hide password toggle ── */
        modal.addEventListener('click', function (e) {
            var btn = e.target.closest('.nn-pass-toggle');
            if (!btn) return;
            var targetId = btn.getAttribute('data-target');
            var input    = targetId ? document.getElementById(targetId) : btn.closest('.nn-pass-wrap').querySelector('input');
            if (!input) return;
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            var showIcon = btn.querySelector('.nn-pass-show');
            var hideIcon = btn.querySelector('.nn-pass-hide');
            if (showIcon) showIcon.hidden = isHidden;
            if (hideIcon) hideIcon.hidden = !isHidden;
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });

        /* ── Real-time username availability check ── */
        var usernameInput    = modal.querySelector('#nn-register-username');
        var usernameFeedback = modal.querySelector('#nn-username-feedback');
        if (usernameInput && usernameFeedback && typeof neonewsData !== 'undefined') {
            var usernameTimer = null;
            usernameInput.addEventListener('input', function () {
                clearTimeout(usernameTimer);
                var val = usernameInput.value.trim();
                usernameFeedback.textContent = '';
                usernameFeedback.className   = 'nn-username-feedback';
                if (val.length < 3) return;
                usernameFeedback.textContent = '…';
                usernameTimer = setTimeout(function () {
                    var fd = new FormData();
                    fd.append('action',   'neonews_ajax_check_username');
                    fd.append('nonce',    neonewsData.nonce);
                    fd.append('username', val);
                    fetch(neonewsData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (usernameInput.value.trim() !== val) return;
                            if (data.success) {
                                usernameFeedback.textContent = '✓ ' + (data.data.message || 'Available');
                                usernameFeedback.className   = 'nn-username-feedback nn-uf-ok';
                            } else {
                                usernameFeedback.textContent = '✗ ' + (data.data && data.data.message ? data.data.message : 'Unavailable');
                                usernameFeedback.className   = 'nn-username-feedback nn-uf-err';
                            }
                        })
                        .catch(function () {});
                }, 500);
            });
        }

        mountCaptcha();

        if (window.location.search.indexOf('logged_out=1') !== -1) {
            setTimeout(function () { openModal('login'); }, 800);
        }
    }

    /**
     * Auto-dismiss the logout success toast.
     */
    function showLogoutToast() {
        var toast = document.getElementById('nn-toast');
        if (!toast || !toast.classList.contains('nn-toast-visible')) {
            return;
        }
        setTimeout(function () {
            toast.classList.remove('nn-toast-visible');
        }, 5000);
    }

})();
