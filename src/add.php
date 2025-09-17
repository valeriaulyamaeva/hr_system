<?php
use Random\RandomException;

require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$errors = [];
$values = ['name' => '', 'department' => '', 'date_of_birth' => '', 'status' => ''];
/** @var mysqli $mysqli */
$valid_statuses = getEnumValues($mysqli, 'employees', 'status') ?: ['работает', 'уволен'];
$values['status'] = $valid_statuses[0];
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (RandomException $e) {
        error_log('CSRF token generation failed: ' . $e->getMessage());
        die('Ошибка генерации CSRF-токена.');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Недействительный CSRF-токен.';
    } else {
        $values['name'] = trim($_POST['name'] ?? '');
        $values['department'] = trim($_POST['department'] ?? '');
        $values['date_of_birth'] = trim($_POST['date_of_birth'] ?? '');
        if (!isset($_POST['status']) || !in_array($_POST['status'], $valid_statuses, true)) {
            $errors[] = 'Недопустимое значение статуса.';
            $values['status'] = $valid_statuses[0];
        } else {
            $values['status'] = $_POST['status'];
        }
        if ($values['name'] === '') {
            $errors[] = 'Поле "ФИО" обязательно.';
        } elseif (mb_strlen($values['name']) > 255) {
            $errors[] = 'ФИО слишком длинное (макс. 255 символов).';
        }
        if ($values['department'] === '') {
            $errors[] = 'Поле "Отдел" обязательно.';
        } elseif (mb_strlen($values['department']) > 100) {
            $errors[] = 'Название отдела слишком длинное (макс. 100 символов).';
        }
        $d = DateTime::createFromFormat('Y-m-d', $values['date_of_birth']);
        if (!$d || $d->format('Y-m-d') !== $values['date_of_birth']) {
            $errors[] = 'Неверный формат даты рождения. Используйте ГГГГ-ММ-ДД.';
        } else {
            $today = new DateTime();
            $age = $today->diff($d)->y;
            if ($age < 16 || $age > 100) {
                $errors[] = 'Возраст сотрудника должен быть от 16 до 100 лет.';
            }
        }
        if (empty($errors)) {
            $stmt = $mysqli->prepare("INSERT INTO employees (name, department, date_of_birth, status) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $values['name'], $values['department'], $values['date_of_birth'], $values['status']);
                if ($stmt->execute()) {
                    $_SESSION['flash'][] = ['type' => 'success', 'message' => 'Сотрудник успешно добавлен.'];
                    header('Location: index.php');
                    exit;
                } else {
                    $errors[] = 'Ошибка при сохранении данных: ' . $stmt->error;
                    error_log('DB error in add.php: ' . $stmt->error);
                }
                $stmt->close();
            } else {
                $errors[] = 'Ошибка подготовки запроса.';
                error_log('DB prepare error in add.php: ' . $mysqli->error);
            }
        }
    }
}
?>

<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="HR Manager - система управления сотрудниками">
    <meta name="robots" content="noindex, nofollow">
    <title>HR Manager - Добавить сотрудника</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="container py-4">
        <div class="toast-container">
            <?php if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])): ?>
                <?php foreach ($_SESSION['flash'] as $index => $flash):
                    $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info']) ? $flash['type'] : 'info';
                    $msg = htmlspecialchars($flash['message']);
                    ?>
                    <div class="toast align-items-center text-bg-<?= $type ?> border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="3000" id="toast-<?= $index ?>">
                        <div class="d-flex">
                            <div class="toast-body">
                                <?= $msg ?>
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="card-title mb-4">Добавить сотрудника</h3>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="post" novalidate class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <div class="col-md-6">
                        <label class="form-label">ФИО</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($values['name']) ?>" required maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Отдел</label>
                        <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($values['department']) ?>" required maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Дата рождения</label>
                        <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($values['date_of_birth']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Статус</label>
                        <select name="status" class="form-select" required>
                            <?php foreach ($valid_statuses as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" <?= $values['status'] === $status ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 mt-4">
                        <a href="index.php" class="btn btn-outline-secondary me-2">Отмена</a>
                        <button type="submit" class="btn btn-primary">Сохранить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toasts = document.querySelectorAll('.toast');
        toasts.forEach((toast, index) => {
            const bsToast = new bootstrap.Toast(toast, {
                delay: 3000 + index * 500
            });
            bsToast.show();
        });
    });
</script>
</body>
</html>