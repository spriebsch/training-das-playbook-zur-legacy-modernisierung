<?php declare(strict_types=1);

namespace spriebsch\theFluentDeveloper;

final class FakeSession implements Session
{
    /** @var array<string, mixed> */
    private array $values = [];

    /** @param array<string, mixed> $values */
    public function __construct(array $values = [])
    {
        $this->values = $values;
    }

    public function start(string $name): void {}

    public function has(string $parameter): bool
    {
        return isset($this->values[$parameter]) && $this->values[$parameter] != '';
    }

    public function get(string $parameter): mixed
    {
        return $this->values[$parameter];
    }

    public function set(string $parameter, mixed $value): void
    {
        $this->values[$parameter] = $value;
    }

    public function unset(string $parameter): void
    {
        unset($this->values[$parameter]);
    }

    public function close(): void {}
}
