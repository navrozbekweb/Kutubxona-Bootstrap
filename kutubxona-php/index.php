<?php
require __DIR__ . '/includes/bootstrap.php';

// SELECT turli shartlar bilan: eng yaxshi, yangi qo'shilgan, statistik sonlar
[$top]    = find_books(['sort' => 'rating'], 1, 4);
[$newest] = find_books(['sort' => 'new'], 1, 6);
$publishers = get_publishers();
$genres     = db_all('SELECT genre, COUNT(*) AS n FROM books GROUP BY genre ORDER BY n DESC, genre LIMIT 8');
$stats      = site_stats();
$favIds     = user_favorite_ids(current_user()['id'] ?? null);

$title = 'Sizning shaxsiy ma\'rifat maskaningiz';
include __DIR__ . '/partials/header.php';
?>
<section class="row align-items-center g-4 py-3 py-lg-4">
    <div class="col-12 col-lg-6">
        <p class="eyebrow">Onlayn kutubxona</p>
        <h1 class="display-5 fw-bold lh-sm">Sizning shaxsiy <em class="text-primary">ma'rifat maskaningiz</em></h1>
        <p class="lead text-body-secondary mt-3">O'zbek va jahon adabiyoti durdonalari — <mark>bir joyda, istalgan qurilmada</mark>.</p>

        <form class="input-group input-group-lg mt-4" role="search" action="<?= e(url('books.php')) ?>" method="get">
            <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
            <input class="form-control" name="q" placeholder="Kitob, muallif yoki nashriyot..." aria-label="Qidiruv" maxlength="60">
            <button class="btn btn-primary" type="submit">Qidirish</button>
        </form>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <?php foreach ($genres as $g): ?>
                <a class="badge rounded-pill text-bg-light border text-decoration-none py-2 px-3" href="<?= e(url('books.php?genre=' . rawurlencode($g['genre']))) ?>">
                    <?= eu($g['genre']) ?> <span class="text-body-secondary">· <?= (int)$g['n'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="rounded overflow-hidden shadow-book position-relative">
            <img class="hero-img d-block w-100" src="<?= e(asset('img/hero.jpg')) ?>" alt="Qadimiy kutubxona zali" width="1280" height="896">
            <div class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-50 text-white p-3">
                <h2 class="h5 mb-0">Qadimiy kutubxona sukunati</h2>
                <small>Minglab sahifalar sizni kutmoqda.</small>
            </div>
        </div>
    </div>
</section>

<!-- Statistika: bazadan SELECT COUNT(*) — AJAX #8 admin panelda ham yangilanadi -->
<section class="row row-cols-2 row-cols-md-4 g-3 my-2 text-center">
    <?php foreach ([['books', 'Kitob', 'bi-journal-bookmark'], ['publishers', 'Nashriyot', 'bi-building'], ['users', 'O\'quvchi', 'bi-people'], ['reviews', 'Sharh', 'bi-chat-quote']] as [$k, $label, $icon]): ?>
        <div class="col"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
            <i class="bi <?= $icon ?> fs-3 text-primary"></i>
            <div class="display-6 fw-bold"><?= (int)$stats[$k] ?></div>
            <div class="small text-body-secondary"><?= e($label) ?></div>
        </div></div></div>
    <?php endforeach; ?>
</section>

<section class="py-4">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h3 mb-0">Eng yuqori reytingli asarlar</h2>
        <a href="<?= e(url('top.php')) ?>" class="small">Reyting <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row row-cols-2 row-cols-md-4 g-3">
        <?php foreach ($top as $b): ?><div class="col"><?= book_card($b, $favIds) ?></div><?php endforeach; ?>
    </div>
</section>

<section class="bg-body-tertiary border rounded p-4 p-md-5 my-4 text-center">
    <figure class="mb-0">
        <blockquote class="blockquote font-serif fs-3 fst-italic">“Kitobsiz aql — qanotsiz qush.”</blockquote>
        <figcaption class="blockquote-footer mb-0 mt-2">Alisher <cite title="Mutafakkir shoir">Navoiy</cite></figcaption>
    </figure>
</section>

<section class="py-4">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h3 mb-0">Yangi qo'shilgan kitoblar</h2>
        <a href="<?= e(url('books.php?sort=new')) ?>" class="small">Barchasi <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
        <?php foreach ($newest as $b): ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm book-card position-relative">
                    <div class="card-body d-flex gap-3">
                        <div class="flex-shrink-0" style="width:72px"><?= book_cover($b['cover'], $b['title']) ?></div>
                        <div class="min-w-0">
                            <h3 class="h6 text-truncate mb-1"><a class="stretched-link text-decoration-none text-body" href="<?= e(url('book.php?id=' . (int)$b['id'])) ?>"><?= eu($b['title']) ?></a></h3>
                            <p class="small text-body-secondary mb-2"><?= eu($b['author']) ?></p>
                            <span class="badge text-bg-light border"><?= eu($b['genre']) ?></span>
                            <div class="mt-2"><?= stars_html((float)$b['avg_rating']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="py-4">
    <h2 class="h3 mb-3">Mashhur nashriyotlar</h2>
    <div class="row row-cols-2 row-cols-md-4 g-3">
        <?php foreach ($publishers as $p): ?>
            <div class="col">
                <div class="card h-100 text-center border-0 shadow-sm book-card">
                    <div class="card-body">
                        <i class="bi bi-building fs-2 text-primary"></i>
                        <a href="<?= e(url('publisher.php?id=' . (int)$p['id'])) ?>" class="d-block font-serif fs-5 mt-2 text-decoration-none text-body stretched-link"><?= eu($p['name']) ?></a>
                        <small class="text-body-secondary"><?= (int)$p['books_count'] ?> ta kitob</small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/partials/footer.php'; ?>
