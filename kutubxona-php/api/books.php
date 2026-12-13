<?php
/** AJAX #2: katalog natijalarini (filtr, saralash, sahifalash) HTML bo'lagi sifatida qaytaradi. */
require __DIR__ . '/../includes/bootstrap.php';

$filters = read_book_filters($_GET);
$perPage = (int)app_config('app.per_page', 8);
$page    = max(1, get_int('page', 1));
[$books, $total] = find_books($filters, $page, $perPage);
$favIds = user_favorite_ids(current_user()['id'] ?? null);

json_response([
    'ok'    => true,
    'total' => $total,
    'html'  => book_results_html($books, $total, $page, $perPage, book_query_params($filters), $favIds),
]);
