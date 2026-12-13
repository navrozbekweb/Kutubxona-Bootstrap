<?php
require __DIR__ . '/includes/bootstrap.php';

$id   = get_int('id');
$book = $id > 0 ? get_book($id) : null;
if (!$book) {
    http_response_code(404);
    $title = 'Kitob topilmadi';
    include __DIR__ . '/partials/header.php';
    echo '<div class="text-center py-5"><h1 class="display-1 fw-bold">404</h1><p class="text-body-secondary">Bunday kitob mavjud emas.</p>'
       . '<a class="btn btn-primary" href="' . e(url('books.php')) . '">Katalogga qaytish</a></div>';
    include __DIR__ . '/partials/footer.php';
    exit;
}

$me       = current_user();
$reviews  = get_reviews($id);
$favIds   = user_favorite_ids($me['id'] ?? null);
$isFav    = in_array($id, $favIds, true);
$myReview = null;
foreach ($reviews as $r) {
    if ($me && (int)$r['user_id'] === (int)$me['id']) { $myReview = $r; }
}
// Shu nashriyotning boshqa kitoblari (SELECT ... WHERE publisher AND id <> ...)
[$related] = find_books(['publisher' => $book['publisher_id'], 'sort' => 'rating'], 1, 5);
$related = array_values(array_filter($related, fn($r) => (int)$r['id'] !== $id));

$title = uz($book['title']);
$extraScripts = ['book.js'];
include __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Bosh sahifa</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('books.php')) ?>">Kitoblar</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= eu($book['title']) ?></li>
    </ol>
</nav>

<div class="row g-4" id="bookPage" data-book-id="<?= $id ?>">
    <div class="col-8 col-sm-6 col-md-4 col-lg-3 mx-auto mx-md-0">
        <?= book_cover($book['cover'], $book['title']) ?>
    </div>
    <div class="col-12 col-md-8 col-lg-9">
        <p class="eyebrow mb-1"><?= eu($book['publisher_name']) ?></p>
        <h1 class="display-6 fw-bold"><?= eu($book['title']) ?></h1>
        <p class="lead text-body-secondary mb-2"><?= eu($book['author']) ?></p>
        <div class="d-flex align-items-center gap-3 mb-3">
            <span id="bookRating"><?= stars_html((float)$book['avg_rating']) ?></span>
            <small class="text-body-secondary"><span id="reviewsCount"><?= (int)$book['reviews_count'] ?></span> ta baho</small>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-secondary"><?= eu($book['genre']) ?></span>
            <span class="badge text-bg-light border"><?= (int)$book['year'] ?>-yil</span>
            <span class="badge text-bg-light border"><?= eu($book['language']) ?></span>
        </div>
        <p><?= nl2br(eu($book['description'])) ?></p>

        <div class="d-flex flex-wrap gap-2">
            <?= fav_button($id, $isFav, 'btn-lg px-3') ?>
            <!-- JS #11: havolani nusxalash -->
            <div class="btn-group">
                <button type="button" class="btn btn-outline-primary" id="copyLink"><i class="bi bi-share me-1"></i>Ulashish</button>
                <button type="button" class="btn btn-outline-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false"><span class="visually-hidden">Ulashish menyusi</span></button>
                <ul class="dropdown-menu">
                    <li><button type="button" class="dropdown-item" id="copyLink2"><i class="bi bi-clipboard me-2"></i>Havolani nusxalash</button></li>
                    <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://t.me/share/url?url=<?= rawurlencode((is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('book.php?id=' . $id)) ?>"><i class="bi bi-telegram me-2"></i>Telegram</a></li>
                </ul>
            </div>
            <?php if ($me && $me['role'] === 'admin'): ?>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/book_edit.php?id=' . $id)) ?>"><i class="bi bi-pencil-square me-1"></i>Tahrirlash</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<ul class="nav nav-tabs mt-5" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab">Ma'lumot</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reviews" type="button" role="tab">Sharhlar <span class="badge text-bg-secondary" id="reviewsBadge"><?= count($reviews) ?></span></button></li>
</ul>
<div class="tab-content border border-top-0 rounded-bottom p-3 p-md-4 bg-body">
    <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <tbody>
                <tr><th scope="row" style="width:35%">Muallif</th><td><?= eu($book['author']) ?></td></tr>
                <tr><th scope="row">Nashriyot</th><td><a href="<?= e(url('publisher.php?id=' . (int)$book['publisher_id'])) ?>"><?= eu($book['publisher_name']) ?></a></td></tr>
                <tr><th scope="row">Janr</th><td><a href="<?= e(url('books.php?genre=' . rawurlencode($book['genre']))) ?>"><?= eu($book['genre']) ?></a></td></tr>
                <tr><th scope="row">Nashr yili</th><td><?= (int)$book['year'] ?></td></tr>
                <tr><th scope="row">Til</th><td><?= eu($book['language']) ?></td></tr>
                <tr><th scope="row">Muharrir bahosi</th><td><?= number_format((float)$book['base_rating'], 1) ?> / 5</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-reviews" role="tabpanel">
        <?php if ($me): ?>
            <!-- AJAX #4: sharh yuborish/tahrirlash — sahifa yangilanmaydi -->
            <form id="reviewForm" class="card card-body bg-body-tertiary border-0 mb-4" action="<?= e(url('api/review.php')) ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="book_id" value="<?= $id ?>">
                <h2 class="h5" id="reviewFormTitle"><?= $myReview ? 'Sizning sharhingiz' : 'Sharh qoldiring' ?></h2>
                <div class="mb-3">
                    <label class="form-label d-block">Bahoyingiz <span class="text-danger">*</span></label>
                    <!-- JS #4: interaktiv yulduzchalar -->
                    <div class="star-input" role="radiogroup" aria-label="Baho">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= $myReview && (int)$myReview['rating'] === $i ? 'checked' : '' ?>>
                            <label for="star<?= $i ?>" title="<?= $i ?> yulduz"><i class="bi bi-star-fill"></i></label>
                        <?php endfor; ?>
                    </div>
                    <span class="ms-2 small text-body-secondary" id="starHint"></span>
                    <div class="invalid-feedback d-block" data-error-for="rating"></div>
                </div>
                <div class="mb-2">
                    <label for="comment" class="form-label">Fikringiz <span class="text-danger">*</span></label>
                    <textarea id="comment" name="comment" class="form-control" rows="3" maxlength="500" minlength="5" required
                              placeholder="Kitob haqida fikringizni yozing (kamida 5 ta belgi)..."><?= $myReview ? e($myReview['comment']) : '' ?></textarea>
                    <div class="d-flex justify-content-between">
                        <div class="invalid-feedback d-block" data-error-for="comment"></div>
                        <small class="text-body-secondary ms-auto"><span id="charCount">0</span>/500</small>
                    </div>
                </div>
                <div><button type="submit" class="btn btn-primary" id="reviewSubmit"><i class="bi bi-send me-1"></i><span><?= $myReview ? 'Yangilash' : 'Yuborish' ?></span></button></div>
            </form>
        <?php else: ?>
            <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Sharh yozish uchun <a href="<?= e(url('login.php')) ?>">tizimga kiring</a> yoki <a href="<?= e(url('register.php')) ?>">ro'yxatdan o'ting</a>.</div>
        <?php endif; ?>

        <div class="list-group list-group-flush" id="reviewList" data-delete-url="<?= e(url('api/review_delete.php')) ?>">
            <?php foreach ($reviews as $r) echo review_item($r, $me); ?>
        </div>
        <p class="text-body-secondary mb-0 <?= $reviews ? 'd-none' : '' ?>" id="noReviews">Hozircha sharhlar yo'q. Birinchi bo'lib yozing!</p>
    </div>
</div>

<?php if ($related): ?>
<section class="py-4 mt-3">
    <h2 class="h4 mb-3">“<?= eu($book['publisher_name']) ?>” nashriyotidan yana</h2>
    <div class="row row-cols-2 row-cols-md-4 g-3">
        <?php foreach (array_slice($related, 0, 4) as $b): ?><div class="col"><?= book_card($b, $favIds) ?></div><?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
