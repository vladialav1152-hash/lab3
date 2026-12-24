<?php

namespace App;

use PDO;
use PDOException;

class Auth
{
    private const LIFETIME = 60 * 60 * 24 * 30; // 30 дней

    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function register(string $login, string $password, string $bg, string $font): ?string
    {
        if (!preg_match('/^\w{3,50}$/', $login)) {
            return 'Логин: 3-50 латинских букв, цифр или _';
        }
        if (strlen($password) < 6) {
            return 'Пароль должен быть не короче 6 символов';
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (login, password_hash, bg_color, font_color) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $login,
                password_hash($password, PASSWORD_DEFAULT),
                $this->color($bg, '#ffffff'),
                $this->color($font, '#000000'),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return 'Такой логин уже занят';
            }
            throw $e;
        }

        $this->start((int) $this->db->lastInsertId());
        return null;
    }

    public function login(string $login, string $password): ?string
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE login = ?');
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return 'Неверный логин или пароль';
        }

        $this->start((int) $user['id']);
        return null;
    }

    /** Текущий пользователь из сессии или из cookie "remember" */
    public function user(): ?array
    {
        if (isset($_SESSION['user_id'])) {
            $user = $this->find('id', $_SESSION['user_id']);
        } elseif (is_string($_COOKIE['remember'] ?? null)) {
            // Автоматическая авторизация после закрытия браузера
            $user = $this->find('token_hash', hash('sha256', $_COOKIE['remember']));
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
            }
        } else {
            return null;
        }

        if ($user) {
            $this->settingsCookies($user['bg_color'], $user['font_color']);
        }
        return $user;
    }

    public function saveSettings(int $id, string $bg, string $font): void
    {
        $bg = $this->color($bg, '#ffffff');
        $font = $this->color($font, '#000000');

        $this->db->prepare('UPDATE users SET bg_color = ?, font_color = ? WHERE id = ?')
            ->execute([$bg, $font, $id]);
        $this->settingsCookies($bg, $font);
    }

    public function logout(int $id): void
    {
        $this->db->prepare('UPDATE users SET token_hash = NULL WHERE id = ?')->execute([$id]);
        foreach (['remember', 'bg_color', 'font_color'] as $name) {
            $this->cookie($name, '', time() - 3600);
        }
        $_SESSION = [];
        session_destroy();
    }

    private function start(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;

        // В cookie хранится случайный токен, в БД только его хеш
        $token = bin2hex(random_bytes(32));
        $this->db->prepare('UPDATE users SET token_hash = ? WHERE id = ?')
            ->execute([hash('sha256', $token), $id]);
        $this->cookie('remember', $token, time() + self::LIFETIME);

        $user = $this->find('id', $id);
        $this->settingsCookies($user['bg_color'], $user['font_color']);
    }

    private function find(string $field, $value): ?array
    {
        // $field задаётся только в коде, не пользователем
        $stmt = $this->db->prepare("SELECT * FROM users WHERE $field = ?");
        $stmt->execute([$value]);
        return $stmt->fetch() ?: null;
    }

    private function color(string $value, string $default): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $default;
    }

    private function settingsCookies(string $bg, string $font): void
    {
        $this->cookie('bg_color', $bg, time() + self::LIFETIME);
        $this->cookie('font_color', $font, time() + self::LIFETIME);
    }

    private function cookie(string $name, string $value, int $expires): void
    {
        // Аргументы: срок, путь, домен, только HTTPS, HttpOnly
        setcookie($name, $value, $expires, '/', '', false, true);
        // Чтобы новое значение было доступно уже в текущем запросе
        $_COOKIE[$name] = $value;
    }
}
