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

try {
    $db = db();

    $name      = trim($_POST['name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $gender    = $_POST['gender'] ?? '';
    $bio       = trim($_POST['bio'] ?? '');
    $contract  = isset($_POST['contract']) ? 1 : 0;
    $languages = $_POST['languages'] ?? [];

    $errors = [];

    if (!preg_match("/^[a-zA-Zа-яА-ЯёЁ\s]{2,150}$/u", $name)) {
        $errors['name'] = 'Только буквы и пробелы (2-150 символов)';
    }

    if (!preg_match("/^\+?[0-9\s\-]{7,20}$/", $phone)) {
        $errors['phone'] = 'Допустимы цифры, пробелы, + и -';
    }

    if (!preg_match("/^[^@\s]+@[^@\s]+\.[^@\s]+$/", $email)) {
        $errors['email'] = 'Некорректный email';
    }

    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $birthdate)) {
        $errors['birthdate'] = 'Некорректная дата';
    }

    if (!in_array($gender, ['male', 'female'], true)) {
        $errors['gender'] = 'Выберите пол';
    }

    if (empty($languages) || !is_array($languages)) {
        $errors['languages'] = 'Выберите хотя бы один язык';
    }

    if (!$contract) {
        $errors['contract'] = 'Необходимо согласие';
    }

    if (!empty($errors)) {
        $oldData = $_POST;
        $oldData['contract'] = $contract ? '1' : '0';

        setcookie('errors', json_encode($errors, JSON_UNESCAPED_UNICODE), 0, '/');
        setcookie('old', json_encode($oldData, JSON_UNESCAPED_UNICODE), 0, '/');

        header('Location: form.php');
        exit();
    }

    if (!empty($_SESSION['user_id'])) {
        $stmt = $db->prepare("
            UPDATE applications
            SET name = ?, phone = ?, email = ?, birthdate = ?, gender = ?, bio = ?, contract = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $name,
            $phone,
            $email,
            $birthdate,
            $gender,
            $bio,
            $contract,
            $_SESSION['user_id']
        ]);

        $db->prepare("DELETE FROM application_languages WHERE application_id = ?")
           ->execute([$_SESSION['user_id']]);

        $stmtLang = $db->prepare("
            INSERT INTO application_languages (application_id, language_id)
            VALUES (?, ?)
        ");

        foreach ($languages as $lang) {
            $stmtLang->execute([$_SESSION['user_id'], (int)$lang]);
        }

        setcookie('success_message', 'Данные успешно обновлены', time() + 10, '/');
        setcookie('success_id', (string)$_SESSION['user_id'], time() + 10, '/');
    } else {
        $stmt = $db->prepare("
            INSERT INTO applications (name, phone, email, birthdate, gender, bio, contract)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $name,
            $phone,
            $email,
            $birthdate,
            $gender,
            $bio,
            $contract
        ]);

        $appId = (int)$db->lastInsertId();

        $login = 'user' . $appId;
        $password = substr(bin2hex(random_bytes(4)), 0, 8);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("UPDATE applications SET login = ?, password_hash = ? WHERE id = ?");
        $stmt->execute([$login, $passwordHash, $appId]);

        $stmtLang = $db->prepare("
            INSERT INTO application_languages (application_id, language_id)
            VALUES (?, ?)
        ");

        foreach ($languages as $lang) {
            $stmtLang->execute([$appId, (int)$lang]);
        }

        setcookie('auth_login', $login, time() + 20, '/');
        setcookie('auth_password', $password, time() + 20, '/');
        setcookie('success_message', 'Данные успешно сохранены', time() + 10, '/');
        setcookie('success_id', (string)$appId, time() + 10, '/');
    }

    setcookie('errors', '', time() - 3600, '/');
    setcookie('old', '', time() - 3600, '/');

    header('Location: form.php');
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    echo 'Ошибка базы данных: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}