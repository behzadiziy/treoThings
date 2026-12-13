import './bootstrap';

import '@wotz/livewire-sortablejs';

function applyTheme() {
    const stored = localStorage.getItem('theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = stored ? stored === 'dark' : prefersDark;

    document.documentElement.classList.toggle('dark', isDark);
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { isDark } }));
}

window.toggleTheme = function toggleTheme() {
    const isCurrentlyDark = document.documentElement.classList.contains('dark');
    const next = isCurrentlyDark ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    applyTheme();
};

applyTheme();
document.addEventListener('livewire:navigated', applyTheme);
