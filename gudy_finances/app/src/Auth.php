<?php
/**
 * Classe de Autenticação
 * Gerencia login, logout, sessões e verificação de permissões
 */

require_once __DIR__ . '/../config/database.php';

class Auth
{
    /**
     * Inicia sessão
     */
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Realiza login do usuário
     */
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
            $_SESSION['nome'] = $user['nome'];
            return true;
        }
        return false;
    }

    /**
     * Verifica se usuário está autenticado
     */
    public static function check()
    {
        self::start();
        return !empty($_SESSION['user_id']);
    }

    /**
     * Retorna ID do usuário autenticado
     */
    public static function userId()
    {
        self::start();
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Retorna nome do usuário autenticado
     */
    public static function userName()
    {
        self::start();
        return $_SESSION['nome'] ?? null;
    }

    /**
     * Realiza logout
     */
    public static function logout()
    {
        self::start();
        session_unset();
        session_destroy();
    }

    /**
     * Middleware: requer autenticação
     */
    public static function requireAuth()
    {
        if (!self::check()) {
            header('Location: /?route=login');
            exit;
        }
    }

    /**
     * Verifica se usuário é administrador
     */
    public static function isAdmin()
    {
        self::start();
        return !empty($_SESSION['is_admin']);
    }

    /**
     * Middleware: requer admin
     */
    public static function requireAdmin()
    {
        self::requireAuth();
        if (!self::isAdmin()) {
            header('Location: /?route=dashboard');
            exit;
        }
    }
}
