<?php
require __DIR__ . '/bootstrap.php';
require_method('POST');

$user = require_login();
$cid  = int_field('course_id');

$st = db()->prepare('SELECT id FROM courses WHERE id = ?');
$st->execute([$cid]);
if (!$st->fetch()) {
    fail('Course not found.', 404);
}

$st = db()->prepare('INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)');
$st->execute([$user['id'], $cid]);

out(['ok' => true]);
