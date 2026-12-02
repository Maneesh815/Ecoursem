<?php
/* Instructors and Admins can add new courses. */
require __DIR__ . '/bootstrap.php';
require_method('POST');

$user = require_login();
require_role($user, ['Instructor', 'Admin']);

$title    = str_field('title', 150);
$category = str_field('category', 20);
$iid      = int_field('instructor_id');

if (mb_strlen($title) < 3) {
    fail('Course title must be at least 3 characters.');
}
if (!in_array($category, ['Frontend', 'Backend', 'Database', 'AI/ML'], true)) {
    fail('Choose a valid category.');
}

$st = db()->prepare('SELECT id FROM instructors WHERE id = ?');
$st->execute([$iid]);
if (!$st->fetch()) {
    fail('Choose a valid instructor.');
}

$gradients = ['#7c3aed,#4c1d95', '#6366f1,#312e81', '#0ea5e9,#075985', '#f59e0b,#b45309', '#10b981,#065f46', '#ec4899,#831843'];
$icon = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $title), 0, 2)) ?: 'C';

db()->prepare('INSERT INTO courses (title, category, instructor_id, icon, gradient) VALUES (?, ?, ?, ?, ?)')
    ->execute([$title, $category, $iid, $icon, $gradients[array_rand($gradients)]]);

out(['ok' => true], 201);
