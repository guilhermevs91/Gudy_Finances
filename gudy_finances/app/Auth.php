<?php

require_once __DIR__ . '/Database.php';

class Auth
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login($email, $password)
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['senha'])) {
            self::start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            return true;
        }
        return false;
    }

    public static function check()
    {
        self::start();
        return !empty($_SESSION['user_id']);
    }

    public static function userId()
    {
        self::start();
        return $_SESSION['user_id'] ?? null;
    }

    public static function logout()
    {
        self::start();
        session_unset();
        session_destroy();
    }

    public static function requireAuth()
    {
        if (!self::check()) {
            header('Location: /?route=login');
            exit;
        }
    }

    public static function isAdmin()
    {
        self::start();
        return !empty($_SESSION['is_admin']);
    }
}
