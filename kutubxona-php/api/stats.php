<?php
/** AJAX #8: admin panel statistikasini davriy yangilash. */
require __DIR__ . '/../includes/bootstrap.php';
require_admin_json();
json_response(['ok' => true, 'stats' => site_stats(), 'time' => date('H:i:s')]);
