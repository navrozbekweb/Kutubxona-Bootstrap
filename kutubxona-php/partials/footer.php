</main>

<footer class="bg-espresso text-white mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-md-5">
                <h2 class="h4"><i class="bi bi-book-half text-gold me-2"></i>Kutubxona</h2>
                <p class="text-white-50 small mb-0">O'zbek va jahon adabiyoti durdonalari — bir joyda, istalgan qurilmada. 3-mustaqil ish: PHP, JavaScript va AJAX bilan dinamik versiya.</p>
            </div>
            <div class="col-6 col-md-3">
                <h3 class="h6 text-uppercase text-gold">Bo'limlar</h3>
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($navItems as $file => [$label]): ?>
                        <li class="mb-1"><a class="link-light link-underline-opacity-0 link-underline-opacity-75-hover" href="<?= e(url($file)) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h3 class="h6 text-uppercase text-gold">Aloqa</h3>
                <ul class="list-unstyled small text-white-50 mb-0">
                    <li class="mb-1"><i class="bi bi-geo-alt me-2"></i>Samarqand, O'zbekiston</li>
                    <li class="mb-1"><i class="bi bi-envelope me-2"></i>info@kutubxona.uz</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <p class="small text-white-50 text-center mb-0">© <?= date('Y') ?> Kutubxona — onlayn kutubxona. “Kitobsiz aql — qanotsiz qush.”</p>
    </div>
</footer>

<!-- JS #7: tepaga qaytish tugmasi -->
<button type="button" id="toTop" class="btn btn-primary rounded-circle shadow d-none" aria-label="Tepaga qaytish" title="Tepaga"><i class="bi bi-arrow-up"></i></button>

<!-- Toast xabarlar (JS/AJAX natijalari uchun) -->
<div class="toast-container position-fixed bottom-0 start-0 p-3" id="toastBox" aria-live="polite"></div>

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach (($extraScripts ?? []) as $s): ?>
<script src="<?= e(asset('js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
