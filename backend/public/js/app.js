/* JobPortal — global frontend helpers */
(function () {
    'use strict';

    window.App = {
        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.content || '';
        },

        async fetch(url, options = {}) {
            const defaults = {
                headers: {
                    'X-CSRF-TOKEN': App.csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            };
            const opts = { ...defaults, ...options };
            if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(opts.body);
            }
            const res = await fetch(url, opts);
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const err = new Error(data.message || 'Request failed');
                err.status = res.status;
                err.data = data;
                throw err;
            }
            return data;
        },

        toast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            if (!container) { alert(message); return; }
            const colors = { success: '#22C55E', error: '#EF4444', warning: '#F59E0B', info: '#3B82F6' };
            const el = document.createElement('div');
            el.className = 'toast align-items-center text-white border-0 show mb-2';
            el.style.background = colors[type] || colors.info;
            el.setAttribute('role', 'alert');
            el.innerHTML = `<div class="d-flex"><div class="toast-body">${App.escape(message)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
            container.appendChild(el);
            setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, 4000);
        },

        escape(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        },

        confirmModal({ title = 'Are you sure?', message = '', confirmText = 'Confirm', danger = false }) {
            return new Promise(resolve => {
                const id = 'confirmModal' + Date.now();
                const html = `
                <div class="modal fade" id="${id}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">${App.escape(title)}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">${App.escape(message)}</div>
                            <div class="modal-footer">
                                <button class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" id="${id}-ok">${App.escape(confirmText)}</button>
                            </div>
                        </div>
                    </div>
                </div>`;
                document.body.insertAdjacentHTML('beforeend', html);
                const el = document.getElementById(id);
                const modal = new bootstrap.Modal(el);
                el.querySelector(`#${id}-ok`).addEventListener('click', () => { resolve(true); modal.hide(); });
                el.addEventListener('hidden.bs.modal', () => { resolve(false); el.remove(); });
                modal.show();
            });
        },

        debounce(fn, delay = 350) {
            let t;
            return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
        },
    };

    // Legacy alias used by some views
    window.JP = {
        fetch: (...a) => App.fetch(...a),
        toast: (...a) => App.toast(...a),
        escape: (...a) => App.escape(...a),
        csrf: () => App.csrfToken(),
        confirmModal: (...a) => App.confirmModal(...a),
        debounce: (...a) => App.debounce(...a),
    };

    // data-confirm: intercept clicks on links/buttons/forms marked for confirmation
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-confirm]');
        if (!el || el.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopImmediatePropagation();
        App.confirmModal({
            title: el.dataset.confirmTitle || 'Please confirm',
            message: el.dataset.confirm,
            confirmText: el.dataset.confirmText || 'Yes, continue',
            danger: el.dataset.confirmDanger !== undefined,
        }).then(ok => {
            if (!ok) return;
            el.dataset.confirmed = '1';
            if (el.tagName === 'A') {
                window.location.href = el.href;
            } else if (el.form) {
                el.form.requestSubmit ? el.form.requestSubmit(el) : el.form.submit();
            } else {
                el.click();
            }
        });
    }, true);

    // Sidebar mobile toggler (class-based, no inline styles)
    document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('appSidebar');
        const toggle = document.getElementById('sidebarToggle');
        const backdrop = document.getElementById('sidebarBackdrop');
        const setSidebar = (open) => {
            sidebar?.classList.toggle('show', open);
            backdrop?.classList.toggle('show', open);
            toggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        if (toggle && sidebar) {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.addEventListener('click', () => setSidebar(!sidebar.classList.contains('show')));
            backdrop?.addEventListener('click', () => setSidebar(false));
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && sidebar.classList.contains('show')) setSidebar(false);
            });
        }

        // Auto-submit filter forms
        document.querySelectorAll('[data-autosubmit]').forEach(el => {
            el.addEventListener('change', () => el.closest('form')?.submit());
        });

        // Bulk select-all checkbox
        document.querySelectorAll('[data-select-all]').forEach(master => {
            master.addEventListener('change', () => {
                document.querySelectorAll(master.dataset.selectAll || '.row-check')
                    .forEach(cb => cb.checked = master.checked);
            });
        });

        // Save / unsave job buttons
        document.querySelectorAll('.save-btn[data-save-url]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const saved = btn.dataset.saved === 'true';
                const url = saved ? btn.dataset.unsaveUrl : btn.dataset.saveUrl;
                const icon = btn.querySelector('i');
                btn.disabled = true;
                try {
                    await App.fetch(url, { method: saved ? 'DELETE' : 'POST' });
                    btn.dataset.saved = saved ? 'false' : 'true';
                    btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop');
                    if (icon) {
                        icon.className = saved ? 'bi bi-bookmark' : 'bi bi-bookmark-fill';
                        icon.style.color = saved ? '' : '#2447F5';
                    }
                    App.toast(saved ? 'Removed from saved jobs' : 'Job saved', 'success');
                } catch (err) {
                    App.toast(err.message || 'Could not update saved jobs', 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        });

        // Follow / unfollow company buttons (POST toggle endpoint)
        document.querySelectorAll('.follow-btn[data-url]').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                try {
                    const json = await App.fetch(btn.dataset.url, { method: 'POST' });
                    if (json.following !== undefined) {
                        btn.dataset.following = json.following ? 'true' : 'false';
                        btn.classList.toggle('btn-primary', !!json.following);
                        btn.classList.toggle('btn-outline-primary', !json.following);
                        btn.innerHTML = `<i class="bi ${json.following ? 'bi-check' : 'bi-plus'}"></i> ${json.following ? 'Following' : 'Follow'}`;
                    }
                    App.toast(json.message || 'Done', 'success');
                } catch (err) {
                    App.toast(err.message || 'Could not update follow', 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        });

        // Job search autocomplete (public API, real data only)
        document.querySelectorAll('input[data-autocomplete="jobs"]').forEach(input => {
            const wrap = input.closest('.search-field') || input.parentElement;
            wrap.classList.add('ac-wrap');
            const box = document.createElement('div');
            box.className = 'ac-dropdown';
            wrap.appendChild(box);
            let timer = null, lastQ = '';

            const hide = () => { box.classList.remove('show'); };
            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2 || q === lastQ) { if (q.length < 2) hide(); return; }
                lastQ = q;
                timer = setTimeout(async () => {
                    try {
                        const res = await fetch(`/api/v1/jobs?q=${encodeURIComponent(q)}&per_page=6`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const json = await res.json();
                        const items = json.data?.items || json.data || json.jobs || [];
                        if (!items.length) { hide(); return; }
                        box.innerHTML = items.map(j => `
                            <a class="ac-item" href="/jobs/${encodeURIComponent(j.slug || j.id)}">
                                <div class="ac-title">${App.escape(j.title)}</div>
                                <div class="ac-sub">${App.escape(j.company?.name || '')}${j.location ? ' · ' + App.escape(j.location) : ''}</div>
                            </a>`).join('') + `<a class="ac-all" href="/jobs?q=${encodeURIComponent(q)}">See all results for “${App.escape(q)}”</a>`;
                        box.classList.add('show');
                    } catch (e) { /* silent — autocomplete is progressive enhancement */ }
                }, 280);
            });
            input.addEventListener('blur', () => setTimeout(hide, 200));
            input.addEventListener('focus', () => { if (box.children.length) box.classList.add('show'); });
            document.addEventListener('click', e => { if (!wrap.contains(e.target)) hide(); });
        });

        // AJAX forms with data-ajax attribute
        document.querySelectorAll('form[data-ajax]').forEach(form => {
            form.addEventListener('submit', async e => {
                e.preventDefault();
                const btn = form.querySelector('[type="submit"]');
                const original = btn?.innerHTML;
                if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
                try {
                    // Respect the form's declared method. Laravel method-spoofing
                    // (_method hidden input) rides along inside FormData on POST.
                    const method = (form.method || 'POST').toUpperCase();
                    let url = form.action;
                    let body;
                    if (method === 'GET') {
                        const qs = new URLSearchParams(new FormData(form)).toString();
                        url += (url.includes('?') ? '&' : '?') + qs;
                    } else {
                        body = new FormData(form);
                    }
                    const data = await App.fetch(url, { method: method === 'GET' ? 'GET' : 'POST', body });
                    App.toast(data.message || 'Done', 'success');
                    if (form.dataset.redirect) window.location = form.dataset.redirect;
                    else if (form.dataset.reload !== 'false') location.reload();
                } catch (err) {
                    App.toast(err.message || 'Something went wrong', 'error');
                } finally {
                    if (btn) { btn.disabled = false; btn.innerHTML = original; }
                }
            });
        });
    });
})();
