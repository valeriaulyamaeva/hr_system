<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
        <style>
            :root {
                --primary: #023585;
                --primary-hover: #002578;
                --background: #ffffff;
                --card-bg: #ffffff;
                --text-primary: #172b4d;
                --text-secondary: #6b778c;
                --success: #21704e;
                --danger: #982c15;
                --warning: #c88e12;
                --info: #0d8498;
                --border-radius: 8px;
                --shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                --transition: all 0.2s ease;
            }

            body {
                background-color: var(--background);
                color: var(--text-primary);
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                line-height: 1.5;
            }

            .navbar {
                background-color: var(--primary);
                padding: 12px 16px;
                box-shadow: var(--shadow);
            }

            .navbar-brand, .nav-link {
                color: #ffffff !important;
                font-weight: 500;
            }

            .nav-link:hover {
                color: var(--info) !important;
                transform: translateY(-1px);
                transition: var(--transition);
            }

            .card {
                background-color: var(--card-bg);
                border: none;
                border-radius: var(--border-radius);
                box-shadow: var(--shadow);
                transition: var(--transition);
            }

            .card:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }

            .btn-primary {
                background-color: var(--primary);
                border: none;
                border-radius: 6px;
                padding: 8px 16px;
                font-weight: 500;
                transition: var(--transition);
            }

            .btn-primary:hover {
                background-color: var(--primary-hover);
                transform: translateY(-1px);
            }

            .table {
                border-collapse: separate;
                border-spacing: 0;
                background-color: var(--card-bg);
                border-radius: var(--border-radius);
                overflow: hidden;
            }

            .table thead th {
                background-color: var(--primary);
                color: #ffffff;
                font-weight: 600;
                padding: 12px;
            }

            .table tbody tr {
                transition: var(--transition);
            }

            .table tbody tr:hover {
                background-color: #f4f5f7;
            }

            .badge {
                border-radius: 12px;
                padding: 6px 12px;
                font-weight: 500;
            }

            .alert {
                border-radius: var(--border-radius);
                box-shadow: var(--shadow);
            }
            }
        </style>

    </head>
    <body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">HR Manager</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Сотрудники</a></li>
                    <li class="nav-item"><a class="nav-link" href="add.php">Добавить сотрудника</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
<?php
if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    foreach ($_SESSION['flash'] as $flash) {
        $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info']) ? $flash['type'] : 'info';
        $msg = htmlspecialchars($flash['message']);
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>{$msg}<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
    }
    unset($_SESSION['flash']);
}
?>