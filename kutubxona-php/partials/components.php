<?php
/* Qayta ishlatiladigan HTML komponentlar (funksiyalar) */

function book_cover(string $cover, string $title, string $extra = ''): string
{
    return '<div class="ratio bg-espresso rounded shadow-book overflow-hidden ' . e($extra) . '" style="--bs-aspect-ratio:150%">'
        . '<img src="' . e(cover_url($cover)) . '" alt="' . eu($title) . '" width="480" height="709" loading="lazy" class="img-fluid object-fit-cover"></div>';
}

/** Sevimlilar tugmasi (yurakcha). AJAX orqali almashtiriladi. */
function fav_button(int $bookId, bool $isFav, string $class = ''): string
{
    return '<button type="button" class="btn btn-light btn-sm rounded-circle shadow-sm fav-btn ' . e($class) . ($isFav ? ' is-fav' : '') . '"'
        . ' data-book-id="' . $bookId . '" aria-pressed="' . ($isFav ? 'true' : 'false') . '"'
        . ' title="' . ($isFav ? 'Sevimlilardan olib tashlash' : 'Sevimlilarga qo\'shish') . '">'
        . '<i class="bi ' . ($isFav ? 'bi-heart-fill text-danger' : 'bi-heart') . '"></i></button>';
}

function book_card(array $b, array $favIds = []): string
{
    $id = (int)$b['id'];
    return '<div class="card h-100 border-0 shadow-sm book-card position-relative">'
        . '<div class="position-relative">' . book_cover($b['cover'], $b['title'], 'rounded-0 rounded-top')
        . fav_button($id, in_array($id, $favIds, true), 'position-absolute top-0 end-0 m-2 z-2') . '</div>'
        . '<div class="card-body p-3">'
        . '<p class="eyebrow mb-1">' . eu($b['publisher_name']) . '</p>'
        . '<h3 class="h6 mb-1"><a class="stretched-link text-decoration-none text-body" href="' . e(url('book.php?id=' . $id)) . '">' . eu($b['title']) . '</a></h3>'
        . '<p class="small text-body-secondary mb-2">' . eu($b['author']) . '</p>'
        . stars_html((float)$b['avg_rating'])
        . '</div></div>';
}

function pagination_html(int $page, int $pages, array $query, string $basePath = 'books.php'): string
{
    if ($pages <= 1) return '';
    $link = function (int $p, string $label, bool $active = false, bool $disabled = false) use ($query, $basePath) {
        $q = $query; $q['page'] = $p;
        $href = url($basePath) . '?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
        return '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '">'
            . '<a class="page-link" href="' . e($href) . '" data-page="' . $p . '">' . $label . '</a></li>';
    };
    $html = '<nav aria-label="Sahifalar" class="mt-4"><ul class="pagination justify-content-center flex-wrap">';
    $html .= $link(max(1, $page - 1), '&laquo;', false, $page <= 1);
    for ($p = 1; $p <= $pages; $p++) {
        $html .= $link($p, (string)$p, $p === $page);
    }
    $html .= $link(min($pages, $page + 1), '&raquo;', false, $page >= $pages);
    return $html . '</ul></nav>';
}

/** Katalog natijalari bloki (sahifa ham, AJAX ham shu funksiyadan foydalanadi). */
function book_results_html(array $books, int $total, int $page, int $perPage, array $query, array $favIds): string
{
    $pages = max(1, (int)ceil($total / $perPage));
    $html = '<p class="text-body-secondary mb-3"><span class="badge text-bg-primary" id="resultCount">' . $total . '</span> ta kitob topildi'
        . ($pages > 1 ? ' · ' . $page . '/' . $pages . '-sahifa' : '') . '</p>';
    if (!$books) {
        return $html . '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Hech narsa topilmadi. Filtrlarni o\'zgartirib ko\'ring.</div>';
    }
    $html .= '<div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-3 g-md-4 books-grid">';
    foreach ($books as $b) {
        $html .= '<div class="col">' . book_card($b, $favIds) . '</div>';
    }
    return $html . '</div>' . pagination_html($page, $pages, $query);
}

/** Bitta sharh (AJAX javobida ham ishlatiladi). */
function review_item(array $r, ?array $viewer): string
{
    $mine  = $viewer && (int)$viewer['id'] === (int)$r['user_id'];
    $admin = $viewer && $viewer['role'] === 'admin';
    $html  = '<div class="list-group-item review-item" id="review-' . (int)$r['id'] . '" data-review-id="' . (int)$r['id'] . '">'
        . '<div class="d-flex justify-content-between align-items-start gap-2">'
        . '<div><strong>' . e($r['full_name']) . '</strong> <small class="text-body-secondary">@' . e($r['username']) . '</small><br>'
        . stars_html((float)$r['rating'], false)
        . ' <small class="text-body-secondary ms-2">' . e(fmt_date($r['created_at'])) . ($r['updated_at'] ? ' (tahrirlangan)' : '') . '</small></div>';
    if ($mine || $admin) {
        $html .= '<div class="btn-group btn-group-sm">';
        if ($mine) {
            $html .= '<button type="button" class="btn btn-outline-secondary review-edit" data-rating="' . (int)$r['rating'] . '" title="Tahrirlash"><i class="bi bi-pencil"></i></button>';
        }
        $html .= '<button type="button" class="btn btn-outline-danger review-delete" data-id="' . (int)$r['id'] . '" title="O\'chirish"><i class="bi bi-trash"></i></button></div>';
    }
    $html .= '</div><p class="mb-0 mt-2 review-text">' . nl2br(e($r['comment'])) . '</p></div>';
    return $html;
}
