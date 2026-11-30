document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('input[type="password"]').forEach(function (input) {
    var wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'pw-toggle';
    toggle.textContent = 'Show';
    toggle.setAttribute('aria-label', 'Show password');
    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        toggle.textContent = hidden ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
        input.focus();
    });
    wrap.appendChild(toggle);
});

document.querySelectorAll('[data-flash]').forEach(function (alert) {
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'alert-close';
    close.setAttribute('aria-label', 'Dismiss message');
    close.innerHTML = '&times;';

    function dismiss() {
        alert.classList.add('is-hiding');
        setTimeout(function () { alert.remove(); }, 300);
    }

    close.addEventListener('click', dismiss);
    alert.appendChild(close);

    if (alert.classList.contains('alert-success')) {
        setTimeout(dismiss, 6000);
    }
});

var searchBox = document.querySelector('.toolbar input[type="search"]');
if (searchBox) {
    searchBox.title = 'Press / to search';
    document.addEventListener('keydown', function (event) {
        var tag = document.activeElement ? document.activeElement.tagName : '';
        if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
            event.preventDefault();
            searchBox.focus();
            searchBox.select();
        }
    });
}

document.querySelectorAll('[data-proof-form]').forEach(function (form) {
    var input = form.querySelector('input[type="file"]');
    var zone = form.querySelector('.drop-zone');
    var list = form.querySelector('[data-file-list]');
    var button = form.querySelector('button[type="submit"]');
    var maxFiles = parseInt(input.getAttribute('data-max-files'), 10) || 5;

    function rebuildList(files) {
        list.innerHTML = '';
        Array.prototype.forEach.call(files, function (file, idx) {
            var pill = document.createElement('span');
            pill.className = 'file-pill';
            pill.textContent = file.name + ' (' + (file.size / 1048576).toFixed(1) + ' MB)';
            var rm = document.createElement('button');
            rm.type = 'button';
            rm.className = 'file-pill-rm';
            rm.setAttribute('aria-label', 'Remove ' + file.name);
            rm.textContent = '✕';
            rm.addEventListener('click', function (e) {
                e.stopPropagation();
                var dt = new DataTransfer();
                Array.prototype.forEach.call(input.files, function (f, i) {
                    if (i !== idx) dt.items.add(f);
                });
                input.files = dt.files;
                rebuildList(input.files);
                input.setCustomValidity(input.files.length > maxFiles ? 'Choose up to ' + maxFiles + ' files at a time.' : '');
            });
            pill.appendChild(rm);
            list.appendChild(pill);
        });
        input.setCustomValidity(files.length > maxFiles ? 'Choose up to ' + maxFiles + ' files at a time.' : '');
    }

    input.addEventListener('change', function () { rebuildList(input.files); });
    ['dragenter', 'dragover'].forEach(function (type) {
        zone.addEventListener(type, function () { zone.classList.add('is-dragging'); });
    });
    ['dragleave', 'drop'].forEach(function (type) {
        zone.addEventListener(type, function () { zone.classList.remove('is-dragging'); });
    });

    form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) {
            return;
        }
        if (!input.checkValidity()) {
            event.preventDefault();
            input.reportValidity();
            return;
        }
        button.disabled = true;
        button.textContent = 'Uploading…';
    });
});
