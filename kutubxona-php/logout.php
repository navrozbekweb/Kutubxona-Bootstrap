<?php
require __DIR__ . '/includes/bootstrap.php';
if (!is_post()) redirect('index.php');
csrf_require();
logout_user();
session_start();               // flash xabar uchun yangi sessiya
flash('info', 'Siz tizimdan chiqdingiz.');
redirect('index.php');
