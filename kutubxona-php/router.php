<?php
/**
 * Mahalliy ishga tushirish uchun router:  php -S localhost:8000 router.php
 * Ichki papkalar (includes, database, storage, partials) brauzerdan ochilishini bloklaydi.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(includes|database|storage|partials)(/|$)#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
return false;   // qolgan fayllarni o'rnatilgan server o'zi beradi
