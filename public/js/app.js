(function () {
    var root = document.documentElement;
    function store(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }

    // ---- Collapse / expand the sidebar ----
    var toggle = document.getElementById('sbToggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var collapsed = root.classList.toggle('sb-collapsed');
            store('sumbong-sidebar', collapsed ? 'collapsed' : 'expanded');
        });
    }

    // ---- Night mode ----
    var themeSwitch = document.getElementById('themeSwitch');
    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        if (themeSwitch) { themeSwitch.setAttribute('aria-checked', theme === 'dark' ? 'true' : 'false'); }
    }
    applyTheme(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');
    if (themeSwitch) {
        themeSwitch.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            store('sumbong-theme', next);
        });
    }

    // ---- User menu (profile / sign out) ----
    var userCard = document.getElementById('userCard');
    var userMenu = document.getElementById('userMenu');
    if (userCard && userMenu) {
        userCard.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = userMenu.classList.toggle('is-open');
            userCard.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!userMenu.contains(e.target)) {
                userMenu.classList.remove('is-open');
                userCard.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // ---- File a complaint: show chosen file names + description counter ----
    var files = document.getElementById('attachments');
    var names = document.getElementById('fileNames');
    if (files && names) {
        files.addEventListener('change', function () {
            names.textContent = Array.prototype.map.call(files.files, function (f) { return f.name; }).join(', ');
        });
    }
    var desc = document.getElementById('description');
    var count = document.getElementById('descCount');
    if (desc && count) {
        var update = function () { count.textContent = desc.value.length; };
        desc.addEventListener('input', update);
        update();
    }
})();
