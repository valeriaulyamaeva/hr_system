<?php
use Random\RandomException;

require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недопустимый метод запроса.'];
    header('Location: index.php');
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недействительный CSRF-токен.'];
    header('Location: index.php');
    exit;
}

if (!isset($_POST['id']) || !is_numeric($_POST['id']) || !isset($_POST['status'])) {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недействительные данные.'];
    header('Location: index.php');
    exit;
}

/** @var mysqli $mysqli */
$valid_statuses = getEnumValues($mysqli, 'employees', 'status') ?: ['работает', 'уволен'];
$employee_id = (int)$_POST['id'];
$new_status = $_POST['status'];

if (!in_array($new_status, $valid_statuses, true)) {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недопустимое значение статуса.'];
    header('Location: index.php');
    exit;
}

$stmt = $mysqli->prepare("UPDATE employees SET status = ? WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("si", $new_status, $employee_id);
    if ($stmt->execute()) {
        $_SESSION['flash'][] = ['type' => 'success', 'message' => 'Статус сотрудника успешно обновлен.'];
    } else {
        $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Ошибка при обновлении статуса: ' . $stmt->error];
        error_log('DB error in update_status.php: ' . $stmt->error);
    }
    $stmt->close();
} else {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Ошибка подготовки запроса.'];
    error_log('DB prepare error in update_status.php: ' . $mysqli->error);
}

header('Location: index.php');
exit;
?>