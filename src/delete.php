<?php
use Random\RandomException;

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверка метода запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'][] = ['type' => 'warning', 'message' => 'Некорректный метод запроса.'];
    header('Location: index.php');
    exit;
}

// Проверка CSRF-токена
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недействительный CSRF-токен.'];
    header('Location: index.php');
    exit;
}

// Валидация ID сотрудника
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Недействительный идентификатор сотрудника.'];
    header('Location: index.php');
    exit;
}

/** @var mysqli $mysqli */
// Проверка существования сотрудника
$stmt = $mysqli->prepare("SELECT id FROM employees WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Сотрудник не найден.'];
        header('Location: index.php');
        exit;
    }
    $stmt->close();
} else {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Ошибка подготовки запроса.'];
    error_log('DB prepare error in delete.php: ' . $mysqli->error);
    header('Location: index.php');
    exit;
}

// Удаление сотрудника
$stmt = $mysqli->prepare("DELETE FROM employees WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['flash'][] = ['type' => 'success', 'message' => 'Сотрудник успешно удалён.'];
    } else {
        $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Ошибка при удалении сотрудника: ' . $stmt->error];
        error_log('DB error in delete.php: ' . $stmt->error);
    }
    $stmt->close();
} else {
    $_SESSION['flash'][] = ['type' => 'danger', 'message' => 'Ошибка подготовки запроса.'];
    error_log('DB prepare error in delete.php: ' . $mysqli->error);
}

header('Location: index.php');
exit;
?>