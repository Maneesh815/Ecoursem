<?php
/* Printable certificate page (use the browser's Print > Save as PDF to download). */
require __DIR__ . '/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo 'Please sign in first.';
    exit;
}

$cid = filter_var($_GET['course_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$st = db()->prepare(
    "SELECT ce.cert_code, DATE_FORMAT(ce.issued_at, '%d %M %Y') AS issued, c.title, u.name
       FROM certificates ce
       JOIN courses c ON c.id = ce.course_id
       JOIN users u   ON u.id = ce.user_id
      WHERE ce.user_id = ? AND ce.course_id = ?"
);
$st->execute([$user['id'], $cid]);
$c = $st->fetch();
if (!$c) {
    http_response_code(404);
    echo 'Certificate not found. Complete the course first.';
    exit;
}
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Certificate – <?= $e($c['title']) ?></title>
<style>
  body{margin:0;background:#f6f5fb;font-family:"Segoe UI",system-ui,sans-serif;color:#1f1b2e;display:grid;place-items:center;min-height:100vh}
  .cert{width:900px;max-width:94vw;background:#fff;border:10px solid #7c3aed;outline:2px solid #c4b5fd;outline-offset:-22px;padding:60px 50px;text-align:center}
  .cert h1{font-size:38px;color:#5b21b6;margin:0 0 6px;letter-spacing:.04em}
  .cert small{color:#7a7590;letter-spacing:.2em}
  .name{font-size:34px;font-weight:700;margin:26px 0 10px;border-bottom:2px solid #ede9fe;display:inline-block;padding:0 30px 6px}
  .course{font-size:22px;font-weight:600;color:#7c3aed;margin:10px 0 30px}
  .foot{display:flex;justify-content:space-between;margin-top:40px;font-size:13px;color:#7a7590}
  button{margin:20px;padding:10px 22px;border:0;border-radius:14px;background:#7c3aed;color:#fff;font:inherit;font-weight:600;cursor:pointer}
  @media print{body{background:#fff}button{display:none}}
</style>
</head>
<body>
<div>
  <div class="cert">
    <small>E-COURSES MANAGEMENT SYSTEM</small>
    <h1>Certificate of Completion</h1>
    <p>This is to certify that</p>
    <div class="name"><?= $e($c['name']) ?></div>
    <p>has successfully completed the course</p>
    <div class="course"><?= $e($c['title']) ?></div>
    <p>Issued by RV University</p>
    <div class="foot"><span>Issued on <?= $e($c['issued']) ?></span><span>Certificate ID: <?= $e($c['cert_code']) ?></span></div>
  </div>
  <div style="text-align:center"><button onclick="window.print()">Print / Save as PDF</button></div>
</div>
</body>
</html>
