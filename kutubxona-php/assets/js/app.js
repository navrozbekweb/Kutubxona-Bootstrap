/* =====================================================================
   Kutubxona — umumiy JavaScript (barcha sahifalarda)
   Ichida: AJAX yordamchisi (XMLHttpRequest), toast, tasdiqlash oynasi va
   interaktiv elementlar: mavzu almashtirish, parolni ko'rsatish, jonli qidiruv,
   sevimlilar, tepaga qaytish, belgilar sanagichi, forma tekshiruvi.
   ===================================================================== */
(function () {
    'use strict';

    var body = document.body;
    var BASE = body.getAttribute('data-base') || '/';
    var meta = document.querySelector('meta[name="csrf-token"]');
    var CSRF = meta ? meta.getAttribute('content') : '';

    var KT = window.KT = { base: BASE };

    /* ---------- AJAX: XMLHttpRequest asosidagi yordamchi (Promise qaytaradi) ---------- */
    KT.ajax = function (method, url, data) {
        return new Promise(function (resolve) {
            var xhr = new XMLHttpRequest();
            var u = url, payload = null;
            if (data && method === 'GET') {
                u += (u.indexOf('?') > -1 ? '&' : '?') + new URLSearchParams(data).toString();
            } else if (data) {
                payload = (data instanceof FormData) ? data : new URLSearchParams(data);
            }
            xhr.open(method, u, true);
            xhr.timeout = 15000;
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', CSRF);
            xhr.onload = function () {
                var json;
                try { json = JSON.parse(xhr.responseText); }
                catch (e) { json = { ok: false, message: 'Server javobi noto\'g\'ri.' }; }
                json.status = xhr.status;
                resolve(json);
            };
            xhr.onerror = xhr.ontimeout = function () {
                resolve({ ok: false, status: 0, message: 'Tarmoq xatosi. Internet aloqasini tekshiring.' });
            };
            xhr.send(payload);
        });
    };

    KT.debounce = function (fn, ms) {
        var t;
        return function () {
            var a = arguments, self = this;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(self, a); }, ms);
        };
    };

    /* ---------- Toast xabar ---------- */
    KT.toast = function (message, type) {
        var box = document.getElementById('toastBox');
        if (!box || !window.bootstrap) { return; }
        var el = document.createElement('div');
        el.className = 'toast align-items-center text-bg-' + (type || 'dark') + ' border-0';
        el.setAttribute('role', 'status');
        var wrap = document.createElement('div');
        wrap.className = 'd-flex';
        var txt = document.createElement('div');
        txt.className = 'toast-body';
        txt.textContent = message;                       // textContent: XSS xavfi yo'q
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close btn-close-white me-2 m-auto';
        close.setAttribute('data-bs-dismiss', 'toast');
        close.setAttribute('aria-label', 'Yopish');
        wrap.appendChild(txt); wrap.appendChild(close); el.appendChild(wrap);
        box.appendChild(el);
        var t = new bootstrap.Toast(el, { delay: 3500 });
        el.addEventListener('hidden.bs.toast', function () { el.remove(); });
        t.show();
    };

    /* ---------- Tasdiqlash oynasi (Bootstrap modal) ---------- */
    KT.confirm = function (message) {
        return new Promise(function (resolve) {
            var m = document.createElement('div');
            m.className = 'modal fade';
            m.tabIndex = -1;
            m.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
                '<div class="modal-header"><h5 class="modal-title"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Tasdiqlang</h5>' +
                '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Yopish"></button></div>' +
                '<div class="modal-body"></div>' +
                '<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Bekor qilish</button>' +
                '<button type="button" class="btn btn-danger" data-ok>Ha, davom etish</button></div></div></div>';
            m.querySelector('.modal-body').textContent = message;
            document.body.appendChild(m);
            var modal = new bootstrap.Modal(m);
            var answered = false;
            m.querySelector('[data-ok]').addEventListener('click', function () { answered = true; modal.hide(); });
            m.addEventListener('hidden.bs.modal', function () { m.remove(); resolve(answered); });
            modal.show();
        });
    };

    /* ---------- JS #1: yorug' / qorong'i rejim ---------- */
    var themeBtn = document.getElementById('themeToggle');
    function paintThemeIcon() {
        if (!themeBtn) { return; }
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        themeBtn.innerHTML = '<i class="bi ' + (dark ? 'bi-sun' : 'bi-moon-stars') + '"></i>';
    }
    if (themeBtn) {
        paintThemeIcon();
        themeBtn.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('kt-theme', next); } catch (e) { /* ignore */ }
            paintThemeIcon();
        });
    }

    /* ---------- JS #2: parolni ko'rsatish / yashirish ---------- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.toggle-password');
        if (!btn) { return; }
        var input = document.querySelector(btn.getAttribute('data-target'));
        if (!input) { return; }
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
        btn.setAttribute('aria-label', show ? 'Parolni yashirish' : 'Parolni ko\'rsatish');
    });

    /* ---------- JS #7: tepaga qaytish tugmasi ---------- */
    var toTop = document.getElementById('toTop');
    if (toTop) {
        window.addEventListener('scroll', function () {
            toTop.classList.toggle('d-none', window.scrollY < 300);
        }, { passive: true });
        toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
    }

    /* ---------- JS #5: belgilar sanagichi ---------- */
    [['comment', 'charCount'], ['description', 'descCount']].forEach(function (pair) {
        var ta = document.getElementById(pair[0]), out = document.getElementById(pair[1]);
        if (!ta || !out) { return; }
        var upd = function () {
            out.textContent = ta.value.length;
            out.parentNode.classList.toggle('text-danger', ta.maxLength > 0 && ta.value.length >= ta.maxLength);
        };
        ta.addEventListener('input', upd); upd();
    });

    /* ---------- JS #9: Bootstrap uslubidagi mijoz tomonidagi forma tekshiruvi ---------- */
    document.querySelectorAll('form[novalidate]:not([data-no-validate])').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (form.checkValidity()) { return; }
            ev.preventDefault();
            ev.stopPropagation();
            form.querySelectorAll(':invalid').forEach(function (inp) {
                var fb = inp.parentNode.querySelector('.invalid-feedback');
                if (!fb && inp.parentNode.parentNode) { fb = inp.parentNode.parentNode.querySelector('.invalid-feedback'); }
                if (fb && !fb.textContent.trim()) { fb.textContent = inp.validationMessage; }
            });
            form.classList.add('was-validated');
            var first = form.querySelector(':invalid');
            if (first) { first.focus(); }
        });
    });

    /* ---------- select o'zgarganda formani avtomatik yuborish ---------- */
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    /* ---------- AJAX #1: jonli qidiruv (navbar) ---------- */
    var search = document.getElementById('navSearch');
    var box = document.getElementById('navSearchResults');
    if (search && box) {
        var reqId = 0;
        var hide = function () { box.classList.add('d-none'); box.innerHTML = ''; };
        var render = function (items, q) {
            box.innerHTML = '';
            if (!items.length) {
                var empty = document.createElement('div');
                empty.className = 'list-group-item text-body-secondary small';
                empty.textContent = 'Mos kitob topilmadi.';
                box.appendChild(empty);
            }
            items.forEach(function (it) {
                var a = document.createElement('a');
                a.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2';
                a.href = it.url;
                var img = document.createElement('img');
                img.src = it.cover; img.alt = '';
                var info = document.createElement('div');
                info.className = 'min-w-0 flex-grow-1';
                var t = document.createElement('div'); t.className = 'fw-medium text-truncate'; t.textContent = it.title;
                var au = document.createElement('small'); au.className = 'text-body-secondary'; au.textContent = it.author;
                info.appendChild(t); info.appendChild(au);
                var badge = document.createElement('span');
                badge.className = 'badge text-bg-primary rounded-pill'; badge.textContent = Number(it.rating).toFixed(1);
                a.appendChild(img); a.appendChild(info); a.appendChild(badge);
                box.appendChild(a);
            });
            box.classList.remove('d-none');
        };
        search.addEventListener('input', KT.debounce(function () {
            var q = search.value.trim();
            if (!q) { hide(); return; }
            var my = ++reqId;
            KT.ajax('GET', search.getAttribute('data-url'), { q: q }).then(function (res) {
                if (my !== reqId) { return; }              // eski javobni e'tiborsiz qoldiramiz
                if (res.ok) { render(res.items, q); }
            });
        }, 180));
        document.addEventListener('click', function (ev) { if (!box.contains(ev.target) && ev.target !== search) { hide(); } });
        search.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { hide(); } });
    }

    /* ---------- AJAX #3: sevimlilarga qo'shish / olib tashlash ---------- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.fav-btn');
        if (!btn) { return; }
        ev.preventDefault();
        if (btn.disabled) { return; }
        btn.disabled = true;
        KT.ajax('POST', BASE + 'api/favorite.php', { book_id: btn.getAttribute('data-book-id') }).then(function (res) {
            btn.disabled = false;
            if (res.status === 401) { KT.toast('Sevimlilarga qo\'shish uchun tizimga kiring.', 'warning'); return; }
            if (!res.ok) { KT.toast(res.message || 'Xatolik', 'danger'); return; }
            var icon = btn.querySelector('i');
            btn.classList.toggle('is-fav', res.fav);
            btn.setAttribute('aria-pressed', res.fav ? 'true' : 'false');
            btn.title = res.fav ? 'Sevimlilardan olib tashlash' : 'Sevimlilarga qo\'shish';
            icon.className = 'bi ' + (res.fav ? 'bi-heart-fill text-danger' : 'bi-heart');
            btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop');
            KT.toast(res.message, res.fav ? 'success' : 'secondary');
            var grid = document.getElementById('favGrid');
            if (grid && !res.fav) {                          // "Sevimlilar" sahifasida karta yo'qoladi
                var col = btn.closest('.fav-col');
                if (col) { col.remove(); }
                if (!grid.querySelector('.fav-col')) {
                    var emptyBox = document.getElementById('favEmpty');
                    if (emptyBox) { emptyBox.classList.remove('d-none'); }
                }
            }
        });
    });

    /* ---------- AJAX #5: sharhni o'chirish (kitob va profil sahifasida) ---------- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.review-delete');
        if (!btn) { return; }
        var list = btn.closest('[data-delete-url]');
        var url = list ? list.getAttribute('data-delete-url') : BASE + 'api/review_delete.php';
        KT.confirm('Sharhni o\'chirishni tasdiqlaysizmi?').then(function (yes) {
            if (!yes) { return; }
            KT.ajax('POST', url, { id: btn.getAttribute('data-id') }).then(function (res) {
                if (!res.ok) { KT.toast(res.message || 'Xatolik', 'danger'); return; }
                var item = btn.closest('.review-item');
                if (item) { item.remove(); }
                KT.toast(res.message, 'success');
                document.dispatchEvent(new CustomEvent('kt:review-deleted', { detail: res }));
            });
        });
    });
})();
