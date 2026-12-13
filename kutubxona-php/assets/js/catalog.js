/* Katalog: AJAX #2 — filtr, saralash va sahifalash sahifani yangilamasdan; JS #6 — ko'rinish almashtirish */
(function () {
    'use strict';
    var form = document.getElementById('filterForm');
    var results = document.getElementById('results');
    if (!form || !results) { return; }
    var spinner = document.getElementById('filterSpinner');
    var rangeOut = document.getElementById('ratingOut');
    var range = document.getElementById('f-rating');
    var seq = 0;

    function params(page) {
        var p = new URLSearchParams();
        new FormData(form).forEach(function (v, k) {
            if (k !== 'view' && String(v).trim() !== '' && !(k === 'min_rating' && parseFloat(v) === 0)) { p.set(k, v); }
        });
        if (page && page > 1) { p.set('page', page); }
        return p;
    }

    function applyView() {
        var view = 'grid';
        try { view = localStorage.getItem('kt-view') || 'grid'; } catch (e) { /* ignore */ }
        var radio = document.getElementById(view === 'list' ? 'view-list' : 'view-grid');
        if (radio) { radio.checked = true; }
        var grid = results.querySelector('.books-grid');
        if (grid) { grid.classList.toggle('list-view', view === 'list'); }
    }

    function load(page) {
        var my = ++seq;
        var p = params(page);
        results.classList.add('loading');
        if (spinner) { spinner.classList.remove('d-none'); }
        KT.ajax('GET', form.getAttribute('data-api'), p.toString() ? Object.fromEntries(p) : null).then(function (res) {
            if (my !== seq) { return; }
            results.classList.remove('loading');
            if (spinner) { spinner.classList.add('d-none'); }
            if (!res.ok) { KT.toast(res.message || 'Natijalarni yuklab bo\'lmadi.', 'danger'); return; }
            results.innerHTML = res.html;          // HTML serverda e() bilan ekranlangan
            applyView();
            var qs = p.toString();
            history.replaceState(null, '', form.getAttribute('action') + (qs ? '?' + qs : ''));
        });
    }

    var debounced = KT.debounce(function () { load(1); }, 250);
    form.addEventListener('submit', function (ev) { ev.preventDefault(); load(1); });
    form.addEventListener('input', function (ev) {
        if (ev.target.name === 'view') { return; }
        if (ev.target === range && rangeOut) { rangeOut.textContent = parseFloat(range.value).toFixed(1); }
        debounced();
    });
    form.addEventListener('change', function (ev) {
        if (ev.target.name === 'view') {
            try { localStorage.setItem('kt-view', ev.target.value); } catch (e) { /* ignore */ }
            applyView();
        } else if (ev.target.tagName === 'SELECT') { load(1); }
    });
    document.getElementById('filterReset').addEventListener('click', function (ev) {
        ev.preventDefault();
        form.reset();
        form.querySelectorAll('input[type=text],input[type=number],input[type=search]').forEach(function (i) { i.value = ''; });
        form.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
        if (range) { range.value = 0; }
        if (rangeOut) { rangeOut.textContent = '0.0'; }
        load(1);
    });
    results.addEventListener('click', function (ev) {
        var a = ev.target.closest('a[data-page]');
        if (!a) { return; }
        ev.preventDefault();
        load(parseInt(a.getAttribute('data-page'), 10));
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    applyView();
})();
