<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

function admin_require_login(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

