    // Toast: Eftkad.toast('message') shows the green confirmation pill for a moment.
    Eftkad.toast = function (message) {
        var root = document.getElementById('toast-root');
        root.innerHTML = '<div class="toast"><span>' + Eftkad.icon('check', 17) + '</span>' + Eftkad.esc(message) + '</div>';
        setTimeout(function () { root.innerHTML = ''; }, 2400);
    };
