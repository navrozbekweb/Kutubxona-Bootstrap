<?php
/**
 * Kutubxona — sozlamalar.
 * Standart holatda SQLite ishlatiladi (qo'shimcha o'rnatish talab qilinmaydi).
 * MySQL (XAMPP) ishlatish uchun 'driver' => 'mysql' qiling va 'mysql' bo'limini to'ldiring.
 */
return [
    'app' => [
        'name'     => 'Kutubxona',
        'per_page' => 8,          // katalogda bir sahifadagi kitoblar soni
        'debug'    => false,      // true bo'lsa xato matnlari ko'rsatiladi
        'timezone' => 'Asia/Tashkent',
    ],
    'db' => [
        'driver' => getenv('KT_DB_DRIVER') ?: 'sqlite',   // 'sqlite' yoki 'mysql'
        'sqlite_path' => __DIR__ . '/../storage/kutubxona.sqlite',
        'mysql' => [
            'host'    => '127.0.0.1',
            'port'    => 3306,
            'name'    => 'kutubxona',
            'user'    => 'root',
            'pass'    => '',
            'charset' => 'utf8mb4',
        ],
    ],
    // Birinchi ishga tushirishda yaratiladigan hisoblar (parollarni keyin o'zgartiring!)
    'seed_users' => [
        ['username' => 'admin', 'email' => 'admin@kutubxona.uz', 'full_name' => 'Tizim administratori', 'password' => 'Admin#2026', 'role' => 'admin'],
        ['username' => 'demo',  'email' => 'demo@kutubxona.uz',  'full_name' => 'Demo Foydalanuvchi',   'password' => 'Demo#2026',  'role' => 'user'],
    ],
];
