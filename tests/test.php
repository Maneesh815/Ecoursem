<?php
/* Smoke tests for the ECMS backend. Run:  php tests/test.php   (server must be running) */
$base = rtrim(getenv('BASE_URL') ?: 'http://127.0.0.1:8000', '/');
$pass = 0; $failed = 0;

function call(string $method, string $path, ?array $body, string $jar, bool $ajax = true): array
{
    global $base;
    $ch = curl_init($base . $path);
    $headers = ['Content-Type: application/json'];
    if ($ajax) $headers[] = 'X-Requested-With: XMLHttpRequest';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode((string)$raw, true), (string)$raw];
}

function check(string $name, bool $ok): void
{
    global $pass, $failed;
    echo ($ok ? "  PASS  " : "  FAIL  ") . $name . PHP_EOL;
    $ok ? $pass++ : $failed++;
}

function jar(): string { return tempnam(sys_get_temp_dir(), 'ecms'); }

echo "ECMS backend tests against $base\n";

$anon = jar();
[$c] = call('GET', '/api/data.php', null, $anon);
check('data.php requires login (401)', $c === 401);

[$c] = call('POST', '/api/auth.php?action=login', ['email' => 'student@rvu.edu.in', 'password' => 'wrong', 'role' => 'Student'], $anon);
check('wrong password rejected (401)', $c === 401);

[$c] = call('POST', '/api/auth.php?action=login', ['email' => 'student@rvu.edu.in', 'password' => 'Student@123', 'role' => 'Student'], $anon, false);
check('POST without AJAX header rejected (400)', $c === 400);

$stu = jar();
[$c] = call('POST', '/api/auth.php?action=login', ['email' => 'student@rvu.edu.in', 'password' => 'Student@123', 'role' => 'Instructor'], $stu);
check('role mismatch rejected (403)', $c === 403);

[$c, $d] = call('POST', '/api/auth.php?action=login', ['email' => 'student@rvu.edu.in', 'password' => 'Student@123', 'role' => 'Student'], $stu);
check('student login works', $c === 200 && ($d['user']['role'] ?? '') === 'Student');

[$c, $d] = call('GET', '/api/data.php', null, $stu);
check('dashboard data loads with 6 courses', $c === 200 && count($d['courses'] ?? []) >= 6);
check('seeded student has 4 enrolments', ($d['stats']['enrolled'] ?? 0) >= 4);

[$c] = call('POST', '/api/enroll.php', ['course_id' => 3], $stu);
check('enrol in course 3', $c === 200);

$progress = 0;
for ($i = 0; $i < 5 && $progress < 100; $i++) {
    [, $d] = call('POST', '/api/progress.php', ['course_id' => 3], $stu);
    $progress = (int)($d['progress'] ?? 0);
}
check('course 3 reaches 100%', $progress === 100);

[, $d] = call('GET', '/api/data.php', null, $stu);
$certCourses = array_column($d['certs'] ?? [], 'course_id');
check('certificate issued for course 3', in_array(3, $certCourses, true));

[$c, , $html] = call('GET', '/api/certificate.php?course_id=3', null, $stu);
check('certificate page renders', $c === 200 && str_contains($html, 'Certificate of Completion'));

[$c] = call('POST', '/api/submit.php', ['task_id' => 1], $stu);
check('submit task 1', $c === 200);

[$c] = call('POST', '/api/follow.php', ['instructor_id' => 1], $stu);
check('follow instructor', $c === 200);

[$c] = call('POST', '/api/course_add.php', ['title' => 'Hack', 'category' => 'Backend', 'instructor_id' => 1], $stu);
check('student cannot add course (403)', $c === 403);

$ins = jar();
call('POST', '/api/auth.php?action=login', ['email' => 'instructor@rvu.edu.in', 'password' => 'Instructor@123', 'role' => 'Instructor'], $ins);
[$c] = call('POST', '/api/course_add.php', ['title' => 'CI Test Course ' . time(), 'category' => 'Backend', 'instructor_id' => 1], $ins);
check('instructor can add course (201)', $c === 201);

$new = jar();
$email = 'ci_' . bin2hex(random_bytes(4)) . '@example.com';
[$c] = call('POST', '/api/auth.php?action=register', ['name' => 'CI User', 'email' => $email, 'password' => 'secret123', 'role' => 'Student'], $new);
check('register new user (201)', $c === 201);
[$c] = call('POST', '/api/auth.php?action=register', ['name' => 'CI User', 'email' => $email, 'password' => 'secret123', 'role' => 'Student'], jar());
check('duplicate email rejected (409)', $c === 409);

[$c] = call('POST', '/api/auth.php?action=logout', [], $stu);
[$c2] = call('GET', '/api/data.php', null, $stu);
check('logout ends session', $c === 200 && $c2 === 401);

echo PHP_EOL . "$pass passed, $failed failed" . PHP_EOL;
exit($failed ? 1 : 0);
