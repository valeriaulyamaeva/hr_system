<?php
use Random\RandomException;

require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
/** @var mysqli $mysqli */
$valid_statuses = getEnumValues($mysqli, 'employees', 'status') ?: ['работает', 'уволен'];
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (RandomException $e) {
        error_log('CSRF token generation failed: ' . $e->getMessage());
        die('Ошибка генерации CSRF-токена.');
    }
}
$result = $mysqli->query("SELECT * FROM employees ORDER BY created_at DESC");
$employees = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="HR Manager - система управления сотрудниками">
    <meta name="robots" content="noindex, nofollow">
    <title>HR Manager</title>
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

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">Список сотрудников</h2>
            <div class="d-flex gap-2">
                <select class="form-select w-auto" onchange="filterTable(this)">
                    <option value="">Все отделы</option>
                    <?php
                    $departments = array_unique(array_column($employees, 'department'));
                    foreach ($departments as $dept) {
                        echo "<option value='" . htmlspecialchars($dept) . "'>" . htmlspecialchars($dept) . "</option>";
                    }
                    ?>
                </select>
                <a href="add.php" class="btn btn-primary">Добавить сотрудника</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                        <tr>
                            <th>ФИО</th>
                            <th>Отдел</th>
                            <th>Дата рождения</th>
                            <th>Статус</th>
                            <th class="text-end">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($employees)): ?>
                            <tr><td colspan="5" class="text-center py-4">Записи отсутствуют</td></tr>
                        <?php else: ?>
                            <?php foreach ($employees as $emp):
                                $status = in_array($emp['status'], $valid_statuses, true) ? $emp['status'] : $valid_statuses[0];
                                $status_index = array_search($status, $valid_statuses);
                                $next_status = $valid_statuses[($status_index + 1) % count($valid_statuses)];
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($emp['name']) ?></td>
                                    <td><?= htmlspecialchars($emp['department']) ?></td>
                                    <td><?= htmlspecialchars(date('d.m.Y', strtotime($emp['date_of_birth']))) ?></td>
                                    <td>
                                            <span class="badge <?= $status === $valid_statuses[0] ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= htmlspecialchars($status) ?>
                                            </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="edit.php?id=<?= urlencode($emp['id']) ?>" class="btn btn-sm btn-outline-warning me-1">Редактировать</a>
                                        <form class="d-inline" method="post" action="update_status.php" onsubmit="return confirm('Вы уверены?');">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($emp['id']) ?>">
                                            <input type="hidden" name="status" value="<?= htmlspecialchars($next_status) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <button type="submit" class="btn btn-sm <?= $status === $valid_statuses[0] ? 'btn-outline-info' : 'btn-outline-success' ?> me-1">
                                                <?= htmlspecialchars($status === $valid_statuses[0] ? 'Уволить' : 'Вернуть') ?>
                                            </button>
                                        </form>
                                        <form class="d-inline" method="post" action="delete.php" onsubmit="return confirm('Удалить сотрудника без возможности восстановления?');">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($emp['id']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterTable(select) {
        const filter = select.value.toLowerCase();
        const rows = document.querySelectorAll('table tbody tr');
        rows.forEach(row => {
            const dept = row.cells[1].textContent.toLowerCase();
            row.style.display = filter === '' || dept.includes(filter) ? '' : 'none';
        });
    }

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