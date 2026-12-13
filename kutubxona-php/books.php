<?php
require __DIR__ . '/includes/bootstrap.php';

// Filtrlar GET orqali keladi va tekshiriladi (whitelist + turlarni majburlash)
$filters = read_book_filters($_GET);
$perPage = (int)app_config('app.per_page', 8);
$page    = max(1, get_int('page', 1));

[$books, $total] = find_books($filters, $page, $perPage);
$favIds     = user_favorite_ids(current_user()['id'] ?? null);
$genres     = get_genres();
$publishers = get_publishers();

$title = 'Kitoblar katalogi';
$extraScripts = ['catalog.js'];
include __DIR__ . '/partials/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Bosh sahifa</a></li>
        <li class="breadcrumb-item active" aria-current="page">Kitoblar</li>
    </ol>
</nav>
<h1 class="display-6 fw-bold mb-4">Kitoblar katalogi</h1>

<!-- AJAX #2: filtrlar o'zgarganda sahifa yangilanmasdan natijalar almashadi (JS o'chiq bo'lsa oddiy GET ishlaydi) -->
<form class="card border-0 shadow-sm mb-4" id="filterForm" method="get" action="<?= e(url('books.php')) ?>" data-api="<?= e(url('api/books.php')) ?>">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-5">
                <label for="f-q" class="form-label">Qidiruv</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input id="f-q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Kitob, muallif yoki nashriyot..." maxlength="60">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="f-genre" class="form-label">Janr</label>
                <select id="f-genre" name="genre" class="form-select">
                    <option value="">Barcha janrlar</option>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?= e($g) ?>" <?= $filters['genre'] === $g ? 'selected' : '' ?>><?= eu($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-4">
                <label for="f-pub" class="form-label">Nashriyot</label>
                <select id="f-pub" name="publisher" class="form-select">
                    <option value="">Barcha nashriyotlar</option>
                    <?php foreach ($publishers as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= (int)$filters['publisher'] === (int)$p['id'] ? 'selected' : '' ?>><?= eu($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="f-rating" class="form-label">Minimal reyting: <strong id="ratingOut"><?= number_format((float)$filters['min_rating'], 1) ?></strong></label>
                <input id="f-rating" name="min_rating" type="range" class="form-range" min="0" max="5" step="0.1" value="<?= e((string)$filters['min_rating']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="f-yf" class="form-label">Yil (dan)</label>
                <input id="f-yf" name="year_from" type="number" class="form-control" min="1" max="2100" value="<?= $filters['year_from'] ?: '' ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="f-yt" class="form-label">Yil (gacha)</label>
                <input id="f-yt" name="year_to" type="number" class="form-control" min="1" max="2100" value="<?= $filters['year_to'] ?: '' ?>">
            </div>
            <div class="col-12 col-md-4 d-flex flex-wrap gap-2 justify-content-md-end">
                <select name="sort" class="form-select w-auto" aria-label="Saralash">
                    <?php foreach (BOOK_SORTS as $key => $s): ?>
                        <option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($s['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <!-- JS #6: kartalar / ro'yxat ko'rinishi -->
                <div class="btn-group" role="group" aria-label="Ko'rinish">
                    <input type="radio" class="btn-check" name="view" id="view-grid" value="grid" checked>
                    <label class="btn btn-outline-secondary" for="view-grid" title="Kartalar"><i class="bi bi-grid-3x3-gap"></i></label>
                    <input type="radio" class="btn-check" name="view" id="view-list" value="list">
                    <label class="btn btn-outline-secondary" for="view-list" title="Ro'yxat"><i class="bi bi-list-ul"></i></label>
                </div>
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Qo'llash</button>
                <a class="btn btn-link text-decoration-none" id="filterReset" href="<?= e(url('books.php')) ?>"><i class="bi bi-arrow-counterclockwise me-1"></i>Tozalash</a>
                <span class="spinner-border spinner-border-sm text-primary align-self-center d-none" id="filterSpinner" role="status"></span>
            </div>
        </div>
    </div>
</form>

<div id="results" aria-live="polite"><?= book_results_html($books, $total, $page, $perPage, book_query_params($filters), $favIds) ?></div>
<?php include __DIR__ . '/partials/footer.php'; ?>
