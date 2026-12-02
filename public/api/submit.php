<?php
require __DIR__ . '/bootstrap.php';
require_method('POST');

$user = require_login();
$tid  = int_field('task_id');

$st = db()->prepare('SELECT id FROM tasks WHERE id = ?');
$st->execute([$tid]);
if (!$st->fetch()) {
    fail('Task not found.', 404);
}

db()->prepare('INSERT IGNORE INTO submissions (task_id, user_id) VALUES (?, ?)')
    ->execute([$tid, $user['id']]);

out(['ok' => true]);
