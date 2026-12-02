<?php
/* Marks one lesson as completed (+25%). At 100% a certificate is issued automatically. */
require __DIR__ . '/bootstrap.php';
require_method('POST');

$user = require_login();
$cid  = int_field('course_id');
$pdo  = db();

$pdo->beginTransaction();
$st = $pdo->prepare('SELECT progress FROM enrollments WHERE user_id = ? AND course_id = ? FOR UPDATE');
$st->execute([$user['id'], $cid]);
$row = $st->fetch();

if (!$row) {
    $pdo->rollBack();
    fail('Enrol in this course first.', 403);
}

$old = (int)$row['progress'];
if ($old >= 100) {
    $pdo->rollBack();
    out(['ok' => true, 'progress' => 100, 'message' => 'You have already completed this course.']);
}

$new = min(100, $old + 25);
$pdo->prepare('UPDATE enrollments SET progress = ? WHERE user_id = ? AND course_id = ?')
    ->execute([$new, $user['id'], $cid]);

$message = 'Lesson completed · progress ' . $new . '%';
if ($new === 100) {
    $code = sprintf('ECMS-%04d-%04d-%s', $user['id'], $cid, strtoupper(bin2hex(random_bytes(2))));
    $pdo->prepare('INSERT IGNORE INTO certificates (user_id, course_id, cert_code) VALUES (?, ?, ?)')
        ->execute([$user['id'], $cid, $code]);
    $message = 'Course completed! Your certificate is ready.';
}
$pdo->commit();

out(['ok' => true, 'progress' => $new, 'message' => $message]);
