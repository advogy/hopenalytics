function initThemeToggle() {
    const toggle = document.getElementById('theme-toggle');
    if (!toggle) return;

    toggle.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
}

function initSidebarToggle() {
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebarToggle || !sidebar) return;

    const applyState = (collapsed) => {
        sidebar.classList.toggle('lg:hidden', collapsed);
        sidebar.classList.toggle('lg:block', !collapsed);
        sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    };

    if (localStorage.getItem('sidebar-collapsed') === 'true') {
        applyState(true);
    }

    sidebarToggle.addEventListener('click', () => {
        const nextCollapsed = !sidebar.classList.contains('lg:hidden');
        applyState(nextCollapsed);
        localStorage.setItem('sidebar-collapsed', nextCollapsed ? 'true' : 'false');
    });
}

function initMobileMenu() {
    const toggle = document.getElementById('mobile-menu-toggle');
    const menu = document.getElementById('mobile-menu');
    if (!toggle || !menu) return;

    const iconOpen = toggle.querySelector('[data-menu-icon-open]');
    const iconClose = toggle.querySelector('[data-menu-icon-close]');
    let savedScrollY = 0;

    const updateMaxHeight = () => {
        menu.style.maxHeight = `${window.innerHeight - menu.getBoundingClientRect().top}px`;
    };

    const lockBodyScroll = () => {
        savedScrollY = window.scrollY;
        document.body.style.position = 'fixed';
        document.body.style.top = `-${savedScrollY}px`;
        document.body.style.left = '0';
        document.body.style.right = '0';
    };

    const unlockBodyScroll = () => {
        document.body.style.position = '';
        document.body.style.top = '';
        document.body.style.left = '';
        document.body.style.right = '';
        window.scrollTo(0, savedScrollY);
    };

    toggle.addEventListener('click', () => {
        const isOpen = menu.classList.toggle('hidden') === false;
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        iconOpen?.classList.toggle('hidden', isOpen);
        iconOpen?.classList.toggle('block', !isOpen);
        iconClose?.classList.toggle('hidden', !isOpen);
        iconClose?.classList.toggle('block', isOpen);

        if (isOpen) {
            updateMaxHeight();
            lockBodyScroll();
        } else {
            menu.style.maxHeight = '';
            unlockBodyScroll();
        }
    });

    window.addEventListener('resize', () => {
        if (!menu.classList.contains('hidden')) updateMaxHeight();
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
        if (e.matches && !menu.classList.contains('hidden')) {
            toggle.click();
        }
    });
}

function initAccountMenu() {
    const wrapper = document.querySelector('[data-account-menu]');
    if (!wrapper) return;

    const toggle = wrapper.querySelector('[data-account-menu-toggle]');
    const panel = wrapper.querySelector('[data-account-menu-panel]');
    if (!toggle || !panel) return;

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = panel.classList.toggle('hidden') === false;
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
        if (!panel.classList.contains('hidden') && !wrapper.contains(e.target)) {
            panel.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
            panel.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
}

function initRefreshProgress(config) {
    const widget = document.getElementById('refresh-progress-widget');
    if (!widget || !config) return;

    const STORAGE_KEY = 'hopenalytics.refreshBatch';
    const titleEl = widget.querySelector('[data-progress-title]');
    const textEl = widget.querySelector('[data-progress-text]');
    const fillEl = widget.querySelector('[data-progress-fill]');
    const { i18n, refreshStatusUrlTemplate, refreshActiveUrl } = config;
    let pollTimer = null;

    const setPercent = (percent) => {
        fillEl.style.width = `${percent}%`;
        textEl.textContent = `${percent}%`;
    };

    const setButtonLocked = (locked) => {
        const button = document.querySelector('[data-progress-button]');
        if (button) button.disabled = locked;
    };

    const stopPolling = () => {
        if (pollTimer) clearTimeout(pollTimer);
        pollTimer = null;
    };

    const startPolling = (batchId) => {
        const url = refreshStatusUrlTemplate.replace('__BATCH__', batchId);

        const poll = () => {
            fetch(url, { headers: { Accept: 'application/json' } })
                .then((res) => res.json())
                .then((status) => {
                    setPercent(status.percent);

                    if (status.finished) {
                        const successCount = status.processed - status.failed;

                        titleEl.textContent =
                            status.failed > 0
                                ? i18n.refreshDoneWithFailures
                                      .replace(':success', successCount)
                                      .replace(':failed', status.failed)
                                      .replace(':total', status.total)
                                : i18n.refreshDoneAllSuccess
                                      .replace(':success', successCount)
                                      .replace(':total', status.total);

                        localStorage.removeItem(STORAGE_KEY);
                        stopPolling();
                        setButtonLocked(false);
                        setTimeout(() => widget.classList.add('hidden'), status.failed > 0 ? 6000 : 2000);
                        return;
                    }

                    pollTimer = setTimeout(poll, 1500);
                })
                .catch(() => {
                    pollTimer = setTimeout(poll, 3000);
                });
        };

        poll();
    };

    const beginTracking = (batchId) => {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ batchId }));
        titleEl.textContent = i18n.refreshInProgress;
        setPercent(0);
        widget.classList.remove('hidden');
        setButtonLocked(true);
        startPolling(batchId);
    };

    fetch(refreshActiveUrl, { headers: { Accept: 'application/json' } })
        .then((res) => res.json())
        .then((data) => {
            if (data.batchId) {
                beginTracking(data.batchId);
                return;
            }
            localStorage.removeItem(STORAGE_KEY);
        })
        .catch(() => {
            const stored = localStorage.getItem(STORAGE_KEY);
            if (!stored) return;
            try {
                const data = JSON.parse(stored);
                if (data?.batchId) beginTracking(data.batchId);
            } catch {
                localStorage.removeItem(STORAGE_KEY);
            }
        });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.hasAttribute?.('data-progress-form')) return;
        if (form.hasAttribute('data-confirm') && !form.dataset.confirmed) return;

        e.preventDefault();
        setButtonLocked(true);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                Accept: 'application/json',
            },
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.batchId) {
                    beginTracking(data.batchId);
                } else {
                    setButtonLocked(false);
                }
            })
            .catch(() => {
                setButtonLocked(false);
                titleEl.textContent = i18n.refreshFailed;
                widget.classList.remove('hidden');
                setTimeout(() => widget.classList.add('hidden'), 3000);
            });
    });
}

function initInlineRefreshForms() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.hasAttribute?.('data-inline-refresh-form')) return;
        if (form.hasAttribute('data-confirm') && !form.dataset.confirmed) return;

        e.preventDefault();
        const button = form.querySelector('[data-inline-refresh-button]');
        const bar = form.parentElement?.querySelector('[data-inline-refresh-bar]');

        if (button) button.disabled = true;
        bar?.classList.remove('hidden');

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                Accept: 'application/json',
            },
        })
            .then(() => window.location.reload())
            .catch(() => {
                if (button) button.disabled = false;
                bar?.classList.add('hidden');
            });
    });
}

function initExportDialog(config) {
    const dialog = document.getElementById('export-dialog');
    if (!dialog || !config) return;

    const content = document.getElementById('export-dialog-content');
    const closeBtn = dialog.querySelector('[data-export-close]');
    const { i18n } = config;

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-export-trigger]');
        if (!trigger) return;

        e.preventDefault();
        let url = trigger.getAttribute('href');
        url += (url.includes('?') ? '&' : '?') + 'partial=1';

        content.innerHTML = `<p class="py-12 text-center text-sm text-slate-400">${i18n.exportPreviewLoading}</p>`;
        dialog.showModal();

        fetch(url)
            .then((response) => response.text())
            .then((html) => {
                content.innerHTML = html;
            })
            .catch(() => {
                content.innerHTML = `<p class="py-12 text-center text-sm text-red-500">${i18n.exportPreviewFailed}</p>`;
            });
    });

    closeBtn?.addEventListener('click', () => dialog.close());
}

document.addEventListener('DOMContentLoaded', () => {
    const config = window.hopenalyticsConfig ?? null;

    [
        ['theme-toggle', initThemeToggle],
        ['sidebar-toggle', initSidebarToggle],
        ['mobile-menu', initMobileMenu],
        ['account-menu', initAccountMenu],
        ['refresh-progress-widget', () => initRefreshProgress(config)],
        ['inline-refresh-form', initInlineRefreshForms],
        ['export-dialog', () => initExportDialog(config)],
    ].forEach(([name, fn]) => {
        try {
            fn();
        } catch (e) {
            console.error(`${name} init failed`, e);
        }
    });
});
