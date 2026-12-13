/* Ro'yxatdan o'tish / profil: JS #3 — parol kuchi; AJAX #6 — login va email bandligi */
(function () {
    'use strict';
    var pw = document.getElementById('password');
    var bar = document.getElementById('pwBar');
    var rules = document.getElementById('pwRules');

    function score(v) {
        var r = {
            len: v.length >= 8,
            alpha: /[A-Za-z]/.test(v),
            digit: /\d/.test(v),
            mix: (/[a-z]/.test(v) && /[A-Z]/.test(v)) || /[^A-Za-z0-9]/.test(v)
        };
        var s = (r.len ? 1 : 0) + (r.alpha ? 1 : 0) + (r.digit ? 1 : 0) + (r.mix ? 1 : 0) + (v.length >= 12 ? 1 : 0);
        return { rules: r, score: s };
    }
    if (pw && bar) {
        pw.addEventListener('input', function () {
            var res = score(pw.value);
            var pct = pw.value ? res.score * 20 : 0;
            bar.style.width = pct + '%';
            bar.className = 'progress-bar ' + (res.score <= 2 ? 'bg-danger' : res.score === 3 ? 'bg-warning' : res.score === 4 ? 'bg-info' : 'bg-success');
            if (rules) {
                rules.querySelectorAll('li').forEach(function (li) {
                    var ok = res.rules[li.getAttribute('data-rule')];
                    li.classList.toggle('ok', !!ok);
                    li.querySelector('i').className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-circle') + ' me-1';
                });
            }
        });
    }

    // Parollar mosligi (jonli)
    var pw2 = document.getElementById('password2') || document.getElementById('new_password2');
    if (pw && pw2) {
        var check = function () {
            pw2.setCustomValidity(pw2.value && pw2.value !== pw.value ? 'Parollar mos kelmadi.' : '');
            pw2.classList.toggle('is-invalid', !!pw2.value && pw2.value !== pw.value);
            pw2.classList.toggle('is-valid', !!pw2.value && pw2.value === pw.value);
        };
        pw.addEventListener('input', check); pw2.addEventListener('input', check);
    }

    // AJAX #6: login / email bandligini fonda tekshirish
    var form = document.getElementById('registerForm');
    if (form) {
        var url = form.getAttribute('data-check-url');
        [['username', 'usernameHint'], ['email', 'emailHint']].forEach(function (pair) {
            var input = document.getElementById(pair[0]), hint = document.getElementById(pair[1]);
            if (!input || !hint) { return; }
            var seq = 0;
            input.addEventListener('input', KT.debounce(function () {
                var v = input.value.trim();
                hint.className = 'form-text'; hint.textContent = '';
                input.classList.remove('is-valid', 'is-invalid'); input.setCustomValidity('');
                if (v.length < 3) { return; }
                var my = ++seq;
                hint.textContent = 'Tekshirilmoqda...';
                KT.ajax('GET', url, { field: pair[0], value: v }).then(function (res) {
                    if (my !== seq || !res.ok) { return; }
                    var good = res.valid && res.available;
                    hint.textContent = res.message;
                    hint.className = 'form-text ' + (good ? 'text-success' : 'text-danger');
                    input.classList.toggle('is-valid', good);
                    input.classList.toggle('is-invalid', !good);
                    input.setCustomValidity(good ? '' : res.message);
                });
            }, 350));
        });
    }
})();
