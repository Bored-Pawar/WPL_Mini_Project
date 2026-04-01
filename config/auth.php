<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function currentUserName() {
    return $_SESSION['user_name'] ?? 'User';
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /WPL/logistics-portal/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array(getUserRole(), (array)$roles)) {
        header('Location: /WPL/logistics-portal/login.php?error=unauthorized');
        exit;
    }
}

function authenticateUser($username, $password) {
    require __DIR__ . '/database.php';

    $stmt = $conn->prepare("SELECT user_id, name, username, password, role, email, phone FROM users WHERE username = ? AND status = 'active'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $stmt->close();
            return $row;
        }
    }
    $stmt->close();
    return null;
}

function getCurrentUserData() {
    if (!isLoggedIn()) return null;
    require __DIR__ . '/database.php';

    $uid = currentUserId();
    $stmt = $conn->prepare("SELECT user_id, name, username, role, email, phone, status, created_at FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}
