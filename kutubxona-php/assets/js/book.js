/* Kitob sahifasi: JS #4 — interaktiv yulduzchalar; AJAX #4 — sharh yuborish; JS #11 — havolani nusxalash */
(function () {
    'use strict';
    var page = document.getElementById('bookPage');
    if (!page) { return; }

    var HINTS = ['', 'Yomon', 'Qoniqarsiz', 'O\'rtacha', 'Yaxshi', 'Ajoyib!'];
    var form = document.getElementById('reviewForm');
    var list = document.getElementById('reviewList');
    var noReviews = document.getElementById('noReviews');

    function updateRating(r) {
        if (!r) { return; }
        var holder = document.getElementById('bookRating');
        if (holder && r.stars) { holder.innerHTML = r.stars; }       // server tayyorlagan (ekranlangan) HTML
        var c = document.getElementById('reviewsCount');
        if (c) { c.textContent = r.count; }
    }
    function syncBadge() {
        var n = list ? list.querySelectorAll('.review-item').length : 0;
        var b = document.getElementById('reviewsBadge');
        if (b) { b.textContent = n; }
        if (noReviews) { noReviews.classList.toggle('d-none', n > 0); }
    }

    if (form) {
        var hint = document.getElementById('starHint');
        var stars = form.querySelectorAll('.star-input input');
        var labels = form.querySelectorAll('.star-input label');
        function showHint(v) { if (hint) { hint.textContent = HINTS[v] || ''; } }
        function checked() { var c = form.querySelector('.star-input input:checked'); return c ? parseInt(c.value, 10) : 0; }
        stars.forEach(function (s) { s.addEventListener('change', function () { showHint(checked()); }); });
        labels.forEach(function (l) {
            l.addEventListener('mouseenter', function () { showHint(parseInt(l.getAttribute('for').replace('star', ''), 10)); });
            l.addEventListener('mouseleave', function () { showHint(checked()); });
        });
        showHint(checked());

        function setErrors(errors) {
            form.querySelectorAll('[data-error-for]').forEach(function (el) {
                el.textContent = (errors && errors[el.getAttribute('data-error-for')]) || '';
            });
        }

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var errors = {};
            var rating = checked(), comment = form.comment.value.trim();
            if (!rating) { errors.rating = 'Iltimos, baho bering.'; }
            if (comment.length < 5) { errors.comment = 'Fikr kamida 5 ta belgidan iborat bo\'lishi kerak.'; }
            setErrors(errors);
            if (Object.keys(errors).length) { return; }

            var btn = document.getElementById('reviewSubmit');
            btn.disabled = true;
            KT.ajax('POST', form.getAttribute('action'), new FormData(form)).then(function (res) {
                btn.disabled = false;
                if (!res.ok) {
                    setErrors(res.errors);
                    KT.toast(res.message || 'Xatolik yuz berdi.', 'danger');
                    return;
                }
                var tmp = document.createElement('div');
                tmp.innerHTML = res.html;
                var item = tmp.firstElementChild;
                var old = document.getElementById('review-' + res.review_id);
                if (old) { old.replaceWith(item); } else { list.insertBefore(item, list.firstChild); }
                item.classList.add('flash');
                updateRating(res.rating);
                syncBadge();
                document.getElementById('reviewFormTitle').textContent = 'Sizning sharhingiz';
                btn.querySelector('span').textContent = 'Yangilash';
                KT.toast(res.message, 'success');
            });
        });
    }

    // Tahrirlash tugmasi: forma tomon o'tadi
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('.review-edit');
        if (!b || !form) { return; }
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.comment.focus();
    });

    // Sharh o'chirilganda (app.js dan keladigan hodisa)
    document.addEventListener('kt:review-deleted', function (ev) {
        updateRating(ev.detail.rating);
        syncBadge();
        if (form && !list.querySelector('.review-item .review-edit')) {      // o'zimizning sharh o'chdi
            form.comment.value = '';
            form.querySelectorAll('.star-input input').forEach(function (i) { i.checked = false; });
            document.getElementById('starHint').textContent = '';
            document.getElementById('reviewFormTitle').textContent = 'Sharh qoldiring';
            document.querySelector('#reviewSubmit span').textContent = 'Yuborish';
            form.comment.dispatchEvent(new Event('input'));
        }
    });

    // Havolani nusxalash
    function copy() {
        var url = window.location.href;
        var done = function () { KT.toast('Havola nusxalandi.', 'success'); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(done, function () { KT.toast('Nusxalab bo\'lmadi.', 'danger'); });
        } else {
            var ta = document.createElement('textarea');
            ta.value = url; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (e) { KT.toast('Nusxalab bo\'lmadi.', 'danger'); }
            ta.remove();
        }
    }
    ['copyLink', 'copyLink2'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) { el.addEventListener('click', copy); }
    });
})();
