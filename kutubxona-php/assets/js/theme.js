/* Mavzu (yorug'/qorong'i) — sahifa chizilishidan oldin o'rnatiladi, shunda "yonib-o'chish" bo'lmaydi. */
(function () {
    var theme = 'light';
    try {
        theme = localStorage.getItem('kt-theme') ||
            (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    } catch (e) { /* localStorage mavjud emas */ }
    document.documentElement.setAttribute('data-bs-theme', theme);
})();
