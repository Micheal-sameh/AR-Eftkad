    // Custom dropdowns. The browser's own <select> list can't be themed (white popup on the
    // dark theme, huge font on phones), so every `.input-shell select` gets a themed trigger
    // and menu. The real <select> stays in the DOM and stays the source of truth: reading or
    // setting .value, `change` listeners and form code all keep working untouched.
    Eftkad.enhanceSelects = function () {
        var menu = null;
        var openFor = null;

        function closeMenu() {
            if (!menu) return;
            menu.remove();
            menu = null;
            if (openFor) { openFor.shell.classList.remove('is-open'); openFor.trigger.setAttribute('aria-expanded', 'false'); }
            openFor = null;
        }

        function labelOf(select) {
            var opt = select.options[select.selectedIndex];
            return opt ? opt.textContent : '';
        }

        function sync(c) {
            var opt = c.select.options[c.select.selectedIndex];
            var empty = !opt || opt.value === '';
            c.trigger.textContent = labelOf(c.select);
            c.trigger.classList.toggle('is-placeholder', empty);
        }

        // Sits under the field (or above it when there is no room); re-run on scroll/resize so it follows the field.
        function place() {
            if (!menu || !openFor) return;
            var r = openFor.shell.getBoundingClientRect();
            var below = window.innerHeight - r.bottom - 12;
            var h = Math.min(menu.scrollHeight, 256);
            var up = below < h && r.top > below;
            menu.style.minWidth = r.width + 'px';
            menu.style.maxWidth = Math.max(r.width, 280) + 'px';
            menu.style.maxHeight = Math.max(120, Math.min(256, up ? r.top - 12 : below)) + 'px';
            var left = document.documentElement.dir === 'rtl' ? r.right - menu.offsetWidth : r.left;
            menu.style.left = Math.max(8, Math.min(left, window.innerWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = up ? (r.top - menu.offsetHeight - 6) + 'px' : (r.bottom + 6) + 'px';
        }

        function openMenu(c) {
            closeMenu();
            if (c.select.disabled) return;
            menu = document.createElement('div');
            menu.className = 'select-menu';
            menu.setAttribute('role', 'listbox');
            Array.prototype.forEach.call(c.select.options, function (o, i) {
                var item = document.createElement('div');
                var chosen = i === c.select.selectedIndex;
                item.className = 'select-option' + (chosen ? ' selected' : '') + (o.disabled ? ' disabled' : '') + (o.value === '' ? ' is-placeholder' : '');
                item.setAttribute('role', 'option');
                item.dataset.index = i;
                item.innerHTML = '<span></span>' + (chosen ? Eftkad.icon('check', 16) : '');
                item.firstChild.textContent = o.textContent;
                item.dataset.search = normalize(o.textContent + ' ' + o.value);
                menu.appendChild(item);
            });
            document.body.appendChild(menu);

            openFor = c;
            var search = c.select.hasAttribute('data-searchable') ? addSearch(c) : null;
            place();

            var sel = menu.querySelector('.selected');
            // Scroll inside the menu only; scrollIntoView would scroll the page and trip the close-on-scroll rule below.
            if (sel) menu.scrollTop = Math.max(0, sel.offsetTop - menu.clientHeight / 2 + sel.offsetHeight / 2);
            if (search) search.focus({ preventScroll: true });

            // Keeps focus on the trigger when picking an option, but lets the search box take focus.
            menu.addEventListener('mousedown', function (e) { if (e.target !== search) e.preventDefault(); });
            menu.addEventListener('click', function (e) {
                var item = e.target.closest('.select-option');
                if (!item || item.classList.contains('disabled')) return;
                c.select.selectedIndex = parseInt(item.dataset.index, 10);
                c.select.dispatchEvent(new Event('change', { bubbles: true }));
                sync(c);
                closeMenu();
                c.trigger.focus();
            });

            c.shell.classList.add('is-open');
            c.trigger.setAttribute('aria-expanded', 'true');
        }

        // Case-insensitive, and Arabic letter variants match each other (أ/إ/آ = ا, ة = ه, ى = ي, no diacritics).
        function normalize(text) {
            return String(text).toLowerCase()
                .replace(/[ً-ْـ]/g, '')
                .replace(/[أإآ]/g, 'ا')
                .replace(/ة/g, 'ه')
                .replace(/ى/g, 'ي')
                .trim();
        }

        // A search box pinned to the top of the menu (selects marked data-searchable): typing narrows
        // the options by name or code; Enter picks the first match.
        function addSearch(c) {
            var T = (window.UI_TEXT && UI_TEXT.common) || {};
            var box = document.createElement('div');
            box.className = 'select-search';
            // type=text + inputmode: phones still show a search key, without the forms plugin's
            // blue focus ring and the native clear button that type=search brings.
            box.innerHTML = '<input type="text" inputmode="search" enterkeyhint="search" autocomplete="off" autocorrect="off" spellcheck="false" />';
            var input = box.firstChild;
            input.placeholder = T.search || 'Search';
            var empty = document.createElement('div');
            empty.className = 'select-empty hidden';
            empty.textContent = T.no_results || 'No results found';
            menu.insertBefore(box, menu.firstChild);
            menu.appendChild(empty);
            // Fixed size while filtering, so the menu doesn't jump around as the list shrinks.
            menu.style.height = Math.min(menu.scrollHeight, 256) + 'px';

            input.addEventListener('input', function () {
                var q = normalize(input.value);
                var shown = 0;
                menu.querySelectorAll('.select-option').forEach(function (item) {
                    // The "all / choose" placeholder only shows while nothing is typed.
                    var match = q === '' || (!item.classList.contains('is-placeholder') && item.dataset.search.indexOf(q) !== -1);
                    item.classList.toggle('hidden', !match);
                    if (match) shown++;
                });
                empty.classList.toggle('hidden', shown > 0);
                menu.scrollTop = 0;
            });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeMenu(); c.trigger.focus(); }
                else if (e.key === 'Enter') {
                    e.preventDefault();
                    var first = menu.querySelector('.select-option:not(.hidden):not(.disabled)');
                    if (first) first.click();
                }
            });

            return input;
        }

        function move(c, dir) {
            var s = c.select, i = s.selectedIndex;
            do { i += dir; } while (i >= 0 && i < s.options.length && s.options[i].disabled);
            if (i < 0 || i >= s.options.length) return;
            s.selectedIndex = i;
            s.dispatchEvent(new Event('change', { bubbles: true }));
            sync(c);
        }

        function enhance(select) {
            if (select.dataset.enhanced) return;
            var shell = select.closest('.input-shell');
            if (!shell) return;
            select.dataset.enhanced = '1';
            shell.classList.add('is-enhanced');

            var trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            select.tabIndex = -1;
            select.setAttribute('aria-hidden', 'true');
            shell.insertBefore(trigger, select);

            var c = { select: select, shell: shell, trigger: trigger };
            sync(c);

            trigger.addEventListener('click', function () { openFor === c ? closeMenu() : openMenu(c); });
            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); move(c, e.key === 'ArrowDown' ? 1 : -1); }
                else if (e.key === 'Escape') closeMenu();
            });

            // Keep the trigger in step with the real select: options added later (API data),
            // and .value set from code (which does not fire any event).
            new MutationObserver(function () { sync(c); }).observe(select, { childList: true, subtree: true, attributes: true });
            var desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            Object.defineProperty(select, 'value', {
                get: function () { return desc.get.call(this); },
                set: function (v) { desc.set.call(this, v); sync(c); },
            });
            select.addEventListener('change', function () { sync(c); });
        }

        document.querySelectorAll('.input-shell select').forEach(enhance);
        document.addEventListener('mousedown', function (e) {
            if (menu && !menu.contains(e.target) && !(openFor && openFor.shell.contains(e.target))) closeMenu();
        });
        window.addEventListener('resize', place);
        window.addEventListener('scroll', function (e) { if (menu && !menu.contains(e.target)) place(); }, true);
    };
