// wenyinos 认证中心 · 日间 / 夜间主题切换（与主页共用 wenyin-theme 偏好）
(function() {
    var THEME_KEY = 'wenyin-theme';
    var toggle = document.getElementById('themeToggle');
    var systemQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function currentTheme() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function updateUI() {
        if (!toggle) return;
        var isDark = currentTheme() === 'dark';
        var icon = toggle.querySelector('i');
        if (icon) icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        var label = isDark ? '切换亮色模式' : '切换暗色模式';
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
        toggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    }

    function applyTheme(theme, persist) {
        var next = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        document.documentElement.setAttribute('data-bs-theme', next);
        if (persist) {
            try {
                localStorage.setItem(THEME_KEY, next);
            } catch (e) { /* ignore */ }
        }
        updateUI();
    }

    var saved = null;
    try {
        saved = localStorage.getItem(THEME_KEY);
    } catch (e) { /* ignore */ }
    var init = saved || (systemQuery && systemQuery.matches ? 'dark' : 'light');
    applyTheme(init, false);

    if (toggle) {
        toggle.addEventListener('click', function() {
            applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
        });
    }

    if (systemQuery && systemQuery.addEventListener) {
        systemQuery.addEventListener('change', function(e) {
            try {
                if (localStorage.getItem(THEME_KEY)) return;
            } catch (err) { /* ignore */ }
            applyTheme(e.matches ? 'dark' : 'light', false);
        });
    }
})();
