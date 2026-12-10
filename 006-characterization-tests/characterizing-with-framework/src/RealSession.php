<?php declare(strict_types=1);

namespace spriebsch\theFluentDeveloper;

final class RealSession implements Session
{
    public function start(string $name): void
    {
        session_name($name);
        session_start();
    }

    public function has(string $parameter): bool
    {
        return isset($_SESSION[$parameter]) && $_SESSION[$parameter] != '';
    }

    public function get(string $parameter): mixed
    {
        return $_SESSION[$parameter];
    }

    public function set(string $parameter, mixed $value): void
    {
        $_SESSION[$parameter] = $value;
    }

    public function unset(string $parameter): void
    {
        unset($_SESSION[$parameter]);
    }

    public function close(): void
    {
        session_write_close();
    }
}
