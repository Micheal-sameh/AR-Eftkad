import './bootstrap';

// Layout behaviour for layouts/app.blade.php. These extend window.Eftkad and read window.UI_TEXT,
// both set by inline scripts earlier in the page; module scripts are deferred, so they run after
// those and before DOMContentLoaded (where chrome.blade.php wires everything up).
import './layout/select-menus.js';
import './layout/pull-to-refresh.js';
import './layout/toast.js';
import './layout/install.js';
