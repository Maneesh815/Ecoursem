<?php
require __DIR__ . '/bootstrap.php';
require_method('POST');

$user = require_login();
$iid  = int_field('instructor_id');
$pdo  = db();

$st = $pdo->prepare('SELECT id FROM instructors WHERE id = ?');
$st->execute([$iid]);
if (!$st->fetch()) {
    fail('Instructor not found.', 404);
}

$st = $pdo->prepare('DELETE FROM follows WHERE user_id = ? AND instructor_id = ?');
$st->execute([$user['id'], $iid]);
if ($st->rowCount() === 0) {
    $pdo->prepare('INSERT INTO follows (user_id, instructor_id) VALUES (?, ?)')->execute([$user['id'], $iid]);
    out(['ok' => true, 'followed' => true]);
}
out(['ok' => true, 'followed' => false]);
