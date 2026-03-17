<?php
require_once __DIR__ . '/../config/db.php';

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "/login.php");
        exit();
    }
}

function getUserRole()
{
    return $_SESSION['role_name'] ?? null;
}

function isAdmin()
{
    return getUserRole() === 'Admin';
}

function hasPermission($permission)
{
    if (isAdmin())
        return true;

    $userPermissions = $_SESSION['permissions'] ?? [];
    return in_array($permission, $userPermissions) || in_array('all', $userPermissions);
}

function requirePermission($permission)
{
    requireLogin();
    if (!hasPermission($permission)) {
        header("Location: " . BASE_URL . "/dashboard.php?error=unauthorized");
        exit();
    }
}
?>