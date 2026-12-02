<?php
require __DIR__ . '/bootstrap.php';

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'me':
        out(['user' => current_user()]);

    case 'register':
        require_method('POST');
        $name  = str_field('name', 100);
        $email = strtolower(str_field('email', 150));
        $pass  = (string)(input()['password'] ?? '');
        $role  = str_field('role', 20);
        if (!in_array($role, ['Student', 'Instructor'], true)) {
            $role = 'Student';                       // Admin accounts cannot be self-registered
        }
        if (mb_strlen($name) < 2)                          fail('Enter your full name.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))    fail('Enter a valid email address.');
        if (strlen($pass) < 6 || strlen($pass) > 72)       fail('Password must be 6 to 72 characters.');

        try {
            $st = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                fail('An account with this email already exists.', 409);
            }
            throw $e;
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        out(['user' => current_user()], 201);

    case 'login':
        require_method('POST');
        $email = strtolower(str_field('email', 150));
        $pass  = (string)(input()['password'] ?? '');
        $role  = str_field('role', 20);

        // simple brute-force guard: 5 failures per 5 minutes per session
        $now = time();
        $_SESSION['fails'] = array_values(array_filter($_SESSION['fails'] ?? [], fn($t) => $t > $now - 300));
        if (count($_SESSION['fails']) >= 5) {
            fail('Too many failed attempts. Try again in a few minutes.', 429);
        }

        $st = db()->prepare('SELECT id, name, email, role, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            $_SESSION['fails'][] = $now;
            fail('Incorrect email or password.', 401);
        }
        if ($role !== '' && $role !== $u['role']) {
            fail('This account is registered as ' . $u['role'] . ', not ' . $role . '.', 403);
        }
        session_regenerate_id(true);
        $_SESSION['uid']   = (int)$u['id'];
        $_SESSION['fails'] = [];
        out(['user' => current_user()]);

    case 'logout':
        require_method('POST');
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    default:
        fail('Unknown action.', 404);
}
