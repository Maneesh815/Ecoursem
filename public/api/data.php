<?php
require __DIR__ . '/bootstrap.php';
require_method('GET');

$user = require_login();
$uid  = $user['id'];
$pdo  = db();

$st = $pdo->prepare(
    'SELECT c.id, c.title, c.category, c.icon, c.gradient,
            i.id AS instructor_id, i.name AS instructor,
            COALESCE(e.progress, 0) AS progress,
            (e.course_id IS NOT NULL) AS enrolled
       FROM courses c
       JOIN instructors i ON i.id = c.instructor_id
  LEFT JOIN enrollments e ON e.course_id = c.id AND e.user_id = ?
   ORDER BY c.id'
);
$st->execute([$uid]);
$courses = array_map(function ($r) {
    $r['id'] = (int)$r['id'];
    $r['instructor_id'] = (int)$r['instructor_id'];
    $r['progress'] = (int)$r['progress'];
    $r['enrolled'] = (bool)$r['enrolled'];
    return $r;
}, $st->fetchAll());

$st = $pdo->prepare(
    'SELECT t.id, t.title, t.subject, t.type, t.detail, t.due_date,
            (s.id IS NOT NULL) AS submitted
       FROM tasks t
  LEFT JOIN submissions s ON s.task_id = t.id AND s.user_id = ?
   ORDER BY t.due_date, t.id'
);
$st->execute([$uid]);
$tasks = array_map(function ($r) {
    $r['id'] = (int)$r['id'];
    $r['submitted'] = (bool)$r['submitted'];
    return $r;
}, $st->fetchAll());

$books = $pdo->query('SELECT id, title, format FROM books ORDER BY id')->fetchAll();

$st = $pdo->prepare(
    'SELECT i.id, i.name, i.designation, (f.user_id IS NOT NULL) AS followed
       FROM instructors i
  LEFT JOIN follows f ON f.instructor_id = i.id AND f.user_id = ?
   ORDER BY i.id'
);
$st->execute([$uid]);
$mentors = array_map(function ($r) {
    $r['id'] = (int)$r['id'];
    $r['followed'] = (bool)$r['followed'];
    return $r;
}, $st->fetchAll());

$st = $pdo->prepare(
    'SELECT c.id AS course_id, c.title, ce.cert_code, DATE(ce.issued_at) AS issued
       FROM certificates ce
       JOIN courses c ON c.id = ce.course_id
      WHERE ce.user_id = ?
   ORDER BY ce.issued_at DESC'
);
$st->execute([$uid]);
$certs = array_map(function ($r) {
    $r['course_id'] = (int)$r['course_id'];
    return $r;
}, $st->fetchAll());

$enrolled = array_values(array_filter($courses, fn($c) => $c['enrolled']));
$stats = [
    'enrolled'     => count($enrolled),
    'submitted'    => count(array_filter($tasks, fn($t) => $t['submitted'])),
    'certificates' => count($certs),
    'avg'          => $enrolled ? (int)round(array_sum(array_column($enrolled, 'progress')) / count($enrolled)) : 0,
];

out(compact('user', 'courses', 'tasks', 'books', 'mentors', 'certs', 'stats'));
