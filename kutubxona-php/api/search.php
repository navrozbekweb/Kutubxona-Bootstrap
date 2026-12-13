<?php
/** AJAX #1: jonli qidiruv (birinchi harfdan boshlab). GET ?q=... */
require __DIR__ . '/../includes/bootstrap.php';

$q = mb_substr(clean_line(get('q')), 0, 60);
if ($q === '') {
    json_response(['ok' => true, 'items' => [], 'query' => '']);
}
[$rows] = find_books(['q' => $q, 'sort' => 'rating'], 1, 6);
$items = array_map(fn($b) => [
    'id'     => (int)$b['id'],
    'title'  => uz($b['title']),
    'author' => uz($b['author']),
    'rating' => round((float)$b['avg_rating'], 1),
    'cover'  => cover_url($b['cover']),
    'url'    => url('book.php?id=' . (int)$b['id']),
], $rows);
json_response(['ok' => true, 'items' => $items, 'query' => $q]);
