// Toast: Eftkad.toast('message') shows the green confirmation pill for a moment.
Eftkad.toast = function (message) {
    var root = document.getElementById('toast-root');
    var toast = document.createElement('div');
    toast.className = 'toast';
    var icon = document.createElement('span');
    // Icon markup comes from the fixed resources/icons.php registry, never from data.
    icon.insertAdjacentHTML('beforeend', Eftkad.icon('check', 17));
    toast.appendChild(icon);
    toast.appendChild(document.createTextNode(message == null ? '' : String(message)));
    root.replaceChildren(toast);
    setTimeout(function () { root.replaceChildren(); }, 2400);
};
