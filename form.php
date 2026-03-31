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

if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: form.php');
    exit();
}

$errors = [];
$old = [];
$values = [];
$successMessage = $_COOKIE['success_message'] ?? '';
$successId = $_COOKIE['success_id'] ?? '';
$authLogin = $_COOKIE['auth_login'] ?? '';
$authPassword = $_COOKIE['auth_password'] ?? '';
$loginError = $_COOKIE['login_error'] ?? '';

// очищаем одноразовые cookies
if (isset($_COOKIE['success_message'])) {
    setcookie('success_message', '', time() - 3600, '/');
}
if (isset($_COOKIE['success_id'])) {
    setcookie('success_id', '', time() - 3600, '/');
}
if (isset($_COOKIE['auth_login'])) {
    setcookie('auth_login', '', time() - 3600, '/');
}
if (isset($_COOKIE['auth_password'])) {
    setcookie('auth_password', '', time() - 3600, '/');
}
if (isset($_COOKIE['login_error'])) {
    setcookie('login_error', '', time() - 3600, '/');
}

if (!empty($_COOKIE['errors'])) {
    $errors = json_decode($_COOKIE['errors'], true) ?: [];
    setcookie('errors', '', time() - 3600, '/');
}

if (!empty($_COOKIE['old'])) {
    $old = json_decode($_COOKIE['old'], true) ?: [];
    setcookie('old', '', time() - 3600, '/');
}

if (!empty($_SESSION['user_id'])) {
    $db = db();

    $stmt = $db->prepare("SELECT * FROM applications WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch();

    if ($userData) {
        $values = $userData;

        $stmtLang = $db->prepare("SELECT language_id FROM application_languages WHERE application_id = ?");
        $stmtLang->execute([$_SESSION['user_id']]);
        $values['languages'] = $stmtLang->fetchAll(PDO::FETCH_COLUMN);
    }
}

function val(string $name): string
{
    global $old, $values;
    return htmlspecialchars((string)($old[$name] ?? $values[$name] ?? ''), ENT_QUOTES, 'UTF-8');
}

function checkedValue(string $name, string $value): string
{
    global $old, $values;

    $current = $old[$name] ?? $values[$name] ?? null;

    if (is_array($current)) {
        $current = array_map('strval', $current);
        return in_array((string)$value, $current, true) ? 'checked' : '';
    }

    return ((string)$current === (string)$value) ? 'checked' : '';
}

function checkedBool(string $name): string
{
    global $old, $values;

    $current = $old[$name] ?? $values[$name] ?? null;

    if ($current === 1 || $current === '1' || $current === 'on' || $current === true) {
        return 'checked';
    }

    return '';
}

function selectedOption(string $name, string $value): string
{
    global $old, $values;

    $arr = $old[$name] ?? $values[$name] ?? [];
    $arr = array_map('strval', (array)$arr);

    return in_array((string)$value, $arr, true) ? 'selected' : '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Форма</title>
<style>
* {
  box-sizing: border-box;
}

body {
  margin: 0;
  font-family: 'Segoe UI', Arial, sans-serif;
  background: linear-gradient(135deg, #74ebd5, #ACB6E5);
}

.container {
  max-width: 560px;
  margin: 50px auto;
  background: #ffffff;
  padding: 30px;
  border-radius: 15px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

h2 {
  text-align: center;
  margin-bottom: 20px;
}

label {
  display: block;
  margin-top: 15px;
  font-weight: 600;
}

input, select, textarea {
  width: 100%;
  margin-top: 5px;
  padding: 10px;
  border-radius: 8px;
  border: 1px solid #ccc;
  transition: 0.3s;
  font-size: 14px;
}

input:focus, select:focus, textarea:focus {
  border-color: #4CAF50;
  outline: none;
  box-shadow: 0 0 5px rgba(76,175,80,0.5);
}

.radio-group, .checkbox-group {
  margin-top: 10px;
}

.radio-group label,
.checkbox-group label {
  display: inline-block;
  margin-right: 15px;
  font-weight: normal;
}

select[multiple] {
  height: 120px;
}

button {
  width: 100%;
  margin-top: 20px;
  padding: 12px;
  border: none;
  border-radius: 8px;
  background: linear-gradient(135deg, #4CAF50, #2e7d32);
  color: white;
  font-size: 16px;
  cursor: pointer;
  transition: 0.3s;
}

button:hover {
  background: linear-gradient(135deg, #45a049, #1b5e20);
  transform: scale(1.02);
}

.error {
  border: 2px solid red !important;
}

.error-text {
  color: red;
  font-size: 13px;
  margin-top: 3px;
}

.success {
  background: #d4edda;
  color: #155724;
  padding: 12px;
  border-radius: 8px;
  margin-bottom: 15px;
  border: 1px solid #c3e6cb;
  font-weight: bold;
  text-align: center;
}

.credentials {
  max-width: 350px;
  margin: 20px auto;
  background: #fffaf0;
  border: 1px solid #ffeeba;
  padding: 16px;
  border-radius: 12px;
}

.cred-title {
  font-weight: bold;
  text-align: center;
  margin-bottom: 12px;
  font-size: 18px;
}

.cred-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
  gap: 8px;
}

.cred-label {
  flex: 0 0 80px;
  font-weight: 600;
}

.cred-value {
  flex: 1;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8f9fa;
  padding: 6px 10px;
  border-radius: 8px;
  border: 1px solid #ccc;
  font-family: monospace;
  gap: 8px;
}

.copy-btn {
  width: auto;
  margin-top: 0;
  background: #4CAF50;
  color: white;
  border: none;
  border-radius: 6px;
  padding: 4px 8px;
  cursor: pointer;
}

.copy-btn:hover {
  background: #45a049;
  transform: none;
}

.cred-note {
  display: block;
  text-align: center;
  margin-top: 8px;
  font-size: 13px;
  color: #555;
}

.login-box {
  margin-bottom: 25px;
  padding: 18px;
  border-radius: 12px;
  background: #f8f9ff;
  border: 1px solid #dce3ff;
}

.login-box h3 {
  margin-top: 0;
  margin-bottom: 10px;
  text-align: center;
}

.separator {
  margin: 25px 0;
  border: 0;
  border-top: 1px solid #e5e5e5;
}
</style>
</head>
<body>

<div class="container">
  <h2>Форма регистрации</h2>

  <?php if ($successMessage): ?>
    <div class="success">
      <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
      <?php if ($successId): ?><br>ID заявки: <?= htmlspecialchars($successId, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($authLogin): ?>
    <div class="credentials">
      <div class="cred-title">🔐 Данные для входа</div>

      <div class="cred-row">
        <div class="cred-label">Логин:</div>
        <div class="cred-value">
          <span><?= htmlspecialchars($authLogin, ENT_QUOTES, 'UTF-8') ?></span>
          <button type="button" class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($authLogin, ENT_QUOTES, 'UTF-8') ?>')">📋</button>
        </div>
      </div>

      <div class="cred-row">
        <div class="cred-label">Пароль:</div>
        <div class="cred-value">
          <span><?= htmlspecialchars($authPassword, ENT_QUOTES, 'UTF-8') ?></span>
          <button type="button" class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($authPassword, ENT_QUOTES, 'UTF-8') ?>')">📋</button>
        </div>
      </div>

      <small class="cred-note">Сохраните эти данные. Они показываются один раз.</small>
    </div>
  <?php endif; ?>

  <?php if (empty($_SESSION['user_id'])): ?>
    <div class="login-box">
      <h3>Вход для редактирования сохранённой формы</h3>

      <?php if ($loginError): ?>
        <div class="error-text"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <form action="login.php" method="POST">
        <label>Логин:</label>
        <input type="text" name="login" placeholder="Логин">

        <label>Пароль:</label>
        <input type="password" name="password" placeholder="Пароль">

        <button type="submit">Войти</button>
      </form>
    </div>

    <hr class="separator">
  <?php endif; ?>

  <form action="index.php" method="POST">
    <label>ФИО:</label>
    <input type="text" name="name" value="<?= val('name') ?>" class="<?= isset($errors['name']) ? 'error' : '' ?>">
    <?php if (isset($errors['name'])): ?><div class="error-text"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Телефон:</label>
    <input type="tel" name="phone" value="<?= val('phone') ?>" class="<?= isset($errors['phone']) ? 'error' : '' ?>">
    <?php if (isset($errors['phone'])): ?><div class="error-text"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Email:</label>
    <input type="text" name="email" value="<?= val('email') ?>" class="<?= isset($errors['email']) ? 'error' : '' ?>">
    <?php if (isset($errors['email'])): ?><div class="error-text"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Дата рождения:</label>
    <input type="date" name="birthdate" value="<?= val('birthdate') ?>" class="<?= isset($errors['birthdate']) ? 'error' : '' ?>">
    <?php if (isset($errors['birthdate'])): ?><div class="error-text"><?= htmlspecialchars($errors['birthdate'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Пол:</label>
    <div class="radio-group">
      <label><input type="radio" name="gender" value="male" <?= checkedValue('gender', 'male') ?>> Муж</label>
      <label><input type="radio" name="gender" value="female" <?= checkedValue('gender', 'female') ?>> Жен</label>
    </div>
    <?php if (isset($errors['gender'])): ?><div class="error-text"><?= htmlspecialchars($errors['gender'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Любимый язык программирования:</label>
    <select name="languages[]" multiple class="<?= isset($errors['languages']) ? 'error' : '' ?>">
      <option value="1" <?= selectedOption('languages', '1') ?>>Pascal</option>
      <option value="2" <?= selectedOption('languages', '2') ?>>C</option>
      <option value="3" <?= selectedOption('languages', '3') ?>>C++</option>
      <option value="4" <?= selectedOption('languages', '4') ?>>JavaScript</option>
      <option value="5" <?= selectedOption('languages', '5') ?>>PHP</option>
      <option value="6" <?= selectedOption('languages', '6') ?>>Python</option>
      <option value="7" <?= selectedOption('languages', '7') ?>>Java</option>
      <option value="8" <?= selectedOption('languages', '8') ?>>Haskel</option>
      <option value="9" <?= selectedOption('languages', '9') ?>>Clojure</option>
      <option value="10" <?= selectedOption('languages', '10') ?>>Prolog</option>
      <option value="11" <?= selectedOption('languages', '11') ?>>Scala</option>
      <option value="12" <?= selectedOption('languages', '12') ?>>Go</option>
    </select>
    <?php if (isset($errors['languages'])): ?><div class="error-text"><?= htmlspecialchars($errors['languages'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <label>Биография:</label>
    <textarea name="bio"><?= val('bio') ?></textarea>

    <div class="checkbox-group">
      <label>
        <input type="checkbox" name="contract" value="1" <?= checkedBool('contract') ?>> С контрактом ознакомлен
      </label>
    </div>
    <?php if (isset($errors['contract'])): ?><div class="error-text"><?= htmlspecialchars($errors['contract'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <button type="submit"><?= !empty($_SESSION['user_id']) ? 'Обновить данные' : 'Сохранить' ?></button>
  </form>

  <?php if (!empty($_SESSION['user_id'])): ?>
    <form method="POST">
      <button type="submit" name="logout">Выйти</button>
    </form>
  <?php endif; ?>
</div>

<script>
function copyToClipboard(text) {
  navigator.clipboard.writeText(text)
    .then(() => alert('Скопировано: ' + text))
    .catch(() => alert('Не удалось скопировать'));
}
</script>

</body>
</html>