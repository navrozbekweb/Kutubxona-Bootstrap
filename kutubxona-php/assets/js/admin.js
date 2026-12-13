/* Admin panel: AJAX #7 — o'chirish/rol, AJAX #8 — statistika; JS #8 — jadval filtri va saralash; JS #10 — muqova ko'rinishi */
(function () {
    'use strict';

    /* AJAX #7: o'chirish tugmalari (tasdiqlash oynasi + sahifa yangilanmaydi) */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.admin-action');
        if (!btn) { return; }
        KT.confirm(btn.getAttribute('data-confirm') || 'Davom etasizmi?').then(function (yes) {
            if (!yes) { return; }
            btn.disabled = true;
            KT.ajax('POST', KT.base + 'api/admin_action.php', { action: btn.getAttribute('data-action'), id: btn.getAttribute('data-id') }).then(function (res) {
                btn.disabled = false;
                if (!res.ok) { KT.toast(res.message || 'Xatolik', 'danger'); return; }
                var row = document.querySelector(btn.getAttribute('data-row'));
                if (row) {
                    row.classList.add('fade-out');
                    setTimeout(function () { row.remove(); var rc = document.getElementById('rowCount'); if (rc) { rc.textContent = document.querySelectorAll('#booksTable tbody tr').length; } }, 350);
                }
                KT.toast(res.message, 'success');
            });
        });
    });

    /* Rolni o'zgartirish */
    document.querySelectorAll('.role-select').forEach(function (sel) {
        sel.setAttribute('data-prev', sel.value);
        sel.addEventListener('change', function () {
            KT.ajax('POST', KT.base + 'api/admin_action.php', { action: 'set_role', id: sel.getAttribute('data-id'), role: sel.value }).then(function (res) {
                if (!res.ok) { sel.value = sel.getAttribute('data-prev'); KT.toast(res.message || 'Xatolik', 'danger'); return; }
                sel.setAttribute('data-prev', sel.value);
                KT.toast(res.message, 'success');
            });
        });
    });

    /* AJAX #8: statistikani har 15 soniyada yangilash */
    var statsRow = document.getElementById('statsRow');
    if (statsRow) {
        var refresh = function () {
            KT.ajax('GET', statsRow.getAttribute('data-url')).then(function (res) {
                if (!res.ok) { return; }
                Object.keys(res.stats).forEach(function (k) {
                    var el = statsRow.querySelector('[data-stat="' + k + '"]');
                    if (el) { el.textContent = res.stats[k]; }
                });
                var t = document.getElementById('statsTime');
                if (t) { t.textContent = res.time; }
            });
        };
        refresh();
        setInterval(refresh, 15000);
    }

    /* JS #8: jadval ichida jonli filtr */
    var filter = document.getElementById('tableFilter');
    if (filter) {
        var table = document.querySelector(filter.getAttribute('data-table'));
        filter.addEventListener('input', function () {
            var q = filter.value.trim().toLowerCase(), n = 0;
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                var show = !q || tr.textContent.toLowerCase().indexOf(q) > -1;
                tr.classList.toggle('d-none', !show);
                if (show) { n++; }
            });
            var rc = document.getElementById('rowCount');
            if (rc) { rc.textContent = n; }
        });
    }

    /* JS #8: ustun sarlavhasini bosib saralash */
    document.querySelectorAll('th[data-sort]').forEach(function (th) {
        th.addEventListener('click', function () {
            var table = th.closest('table'), idx = Array.prototype.indexOf.call(th.parentNode.children, th);
            var asc = th.getAttribute('data-dir') !== 'asc';
            th.parentNode.querySelectorAll('th').forEach(function (h) { h.removeAttribute('data-dir'); });
            th.setAttribute('data-dir', asc ? 'asc' : 'desc');
            var rows = Array.prototype.slice.call(table.tBodies[0].rows);
            var num = th.getAttribute('data-sort') === 'num';
            var val = function (tr) {
                var c = tr.cells[idx], v = c.getAttribute('data-value') || c.textContent.trim();
                return num ? parseFloat(v) || 0 : v.toLowerCase();
            };
            rows.sort(function (a, b) {
                var x = val(a), y = val(b);
                return (x > y ? 1 : x < y ? -1 : 0) * (asc ? 1 : -1);
            });
            rows.forEach(function (r) { table.tBodies[0].appendChild(r); });
        });
    });

    /* JS #10: muqova oldindan ko'rinishi (tanlangan fayl yoki ro'yxatdagi rasm) */
    var sel = document.getElementById('coverSelect'), file = document.getElementById('cover_file'), box = document.getElementById('coverPreviewBox');
    if (sel && box) {
        var img = box.querySelector('img');
        sel.addEventListener('change', function () { if (img) { img.src = sel.getAttribute('data-base') + sel.value; } });
        if (file) {
            file.addEventListener('change', function () {
                if (file.files && file.files[0] && img) { img.src = URL.createObjectURL(file.files[0]); }
            });
        }
    }
})();
