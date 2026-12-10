<?php declare(strict_types=1);

namespace spriebsch\theFluentDeveloper;

interface Session
{
    public function start(string $name): void;

    public function set(string $parameter, mixed $value): void;

    public function unset(string $parameter): void;

    public function has(string $parameter): bool;

    public function get(string $parameter): mixed;

    public function close(): void;
}
