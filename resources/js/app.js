import './bootstrap';

import $ from 'jquery';

window.$ = $;
window.jQuery = $;

import 'admin-lte/plugins/bootstrap/js/bootstrap.bundle.min.js';
import 'admin-lte/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js';
import 'admin-lte/dist/js/adminlte.min.js';

const applyDarkMode = (enabled) => {
    document.body.classList.toggle('dark-mode', enabled);
    try {
        localStorage.setItem('crm_dark', enabled ? '1' : '0');
    } catch {}
};

const readDarkMode = () => {
    try {
        const stored = localStorage.getItem('crm_dark');
        if (stored === '1' || stored === '0') {
            return stored === '1';
        }
    } catch {
    }

    const theme = document.body?.dataset?.userTheme || 'system';
    if (theme === 'dark') {
        return true;
    }
    if (theme === 'light') {
        return false;
    }

    return window.matchMedia?.('(prefers-color-scheme: dark)')?.matches ?? false;
};

const applySidebarState = (state) => {
    if (!document.body) return;
    if (state === 'collapsed') {
        document.body.classList.add('sidebar-collapse');
        return;
    }
    if (state === 'expanded') {
        document.body.classList.remove('sidebar-collapse');
    }
};

const readSidebarState = () => {
    try {
        const stored = localStorage.getItem('crm_sidebar');
        if (stored === 'collapsed' || stored === 'expanded') {
            return stored;
        }
    } catch {}

    return document.body?.dataset?.userSidebar || null;
};

const initUiPrefs = () => {
    applyDarkMode(readDarkMode());
    applySidebarState(readSidebarState());
    applyDarkMode(readDarkMode());

    document.querySelectorAll('[data-crm-dark-toggle]').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            applyDarkMode(!document.body.classList.contains('dark-mode'));
        });
    });

    document.querySelectorAll('[data-widget="pushmenu"]').forEach((el) => {
        el.addEventListener('click', () => {
            setTimeout(() => {
                const collapsed = document.body.classList.contains('sidebar-collapse');
                try {
                    localStorage.setItem('crm_sidebar', collapsed ? 'collapsed' : 'expanded');
                } catch {}
            }, 50);
        });
    });
};

const getToastContainer = () => {
    let container = document.getElementById('crm-toast-container');
    if (container) return container;

    container = document.createElement('div');
    container.id = 'crm-toast-container';
    container.className = 'crm-toast-container';
    document.body.appendChild(container);
    return container;
};

const showToast = (message, type = 'success') => {
    if (!message) return;

    const container = getToastContainer();
    const toast = document.createElement('div');
    toast.className = `crm-toast crm-toast--${type}`;
    toast.setAttribute('role', 'status');

    const body = document.createElement('div');
    body.className = 'crm-toast__body';
    body.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'crm-toast__close';
    close.textContent = '×';
    close.addEventListener('click', () => toast.remove());

    toast.appendChild(body);
    toast.appendChild(close);
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('crm-toast--show');
    }, 10);

    setTimeout(() => {
        toast.remove();
    }, 6000);
};

window.crmShowToast = showToast;

const initLivewireNotifications = () => {
    const Livewire = window.Livewire;
    if (!Livewire?.on) return;

    Livewire.on('crm-notify', (payload) => {
        const message = payload?.message ?? payload?.[0]?.message ?? payload?.[0] ?? null;
        const type = payload?.type ?? payload?.[0]?.type ?? 'success';
        showToast(message, type);
    });
};

document.addEventListener('DOMContentLoaded', initUiPrefs);
document.addEventListener('livewire:navigated', initUiPrefs);
document.addEventListener('livewire:init', initLivewireNotifications);
