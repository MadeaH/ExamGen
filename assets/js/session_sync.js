(function () {
    const tag = document.getElementById('sessionSync');
    const userId = tag.dataset.user;
    const base = tag.dataset.base;
    let checking = false;

    function check() {
        if (checking) return;
        checking = true;
        fetch(base + '/session_check.php', { cache: 'no-store', credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (session) {
                if (String(session.user) === userId) return;
                if (session.user === null) {
                    location.replace(base + '/login.php');
                } else {
                    location.replace(base + (session.role === 'admin' ? '/admin/dashboard.php' : '/student/dashboard.php'));
                }
            })
            .catch(function () {})
            .finally(function () { checking = false; });
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) check();
    });
    window.addEventListener('focus', check);
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) check();
    });
    setInterval(function () {
        if (!document.hidden) check();
    }, 5000);
})();
