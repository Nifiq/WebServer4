<?php
session_start();

function db(): PDO
{
    $host = 'localhost';
    $dbname = 'forms_db';
    $user = 'root';
    $pass = 'Nifi753159Q*';

    return new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
        ]
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: form.php');
    exit();
}

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

if ($login === '' || $password === '') {
    setcookie('login_error', 'Введите логин и пароль', 0, '/');
    header('Location: form.php');
    exit();
}

try {
    $db = db();

    $stmt = $db->prepare("SELECT id, password_hash FROM applications WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        setcookie('login_error', '', time() - 3600, '/');
        header('Location: form.php');
        exit();
    }

    setcookie('login_error', 'Неверный логин или пароль', 0, '/');
    header('Location: form.php');
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    echo 'Ошибка базы данных: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}