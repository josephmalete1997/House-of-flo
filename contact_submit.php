<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/routes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . hof_url('contact'));
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . hof_url('contact', ['err' => 'Please enter a valid name and email.']));
    exit;
}

try {
    $pdo = hof_db();
    $stmt = $pdo->prepare(
        'INSERT INTO enquiries (name, email, phone, message) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        mb_substr($name, 0, 120),
        mb_substr($email, 0, 180),
        $phone !== '' ? mb_substr($phone, 0, 40) : null,
        $message !== '' ? mb_substr($message, 0, 4000) : null,
    ]);
} catch (Throwable $e) {
    header('Location: ' . hof_url('contact', ['err' => 'Could not save your message. Try again later.']));
    exit;
}

header('Location: ' . hof_url('contact', ['sent' => '1']));
exit;
