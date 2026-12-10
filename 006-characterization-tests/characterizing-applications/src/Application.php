<?php declare(strict_types=1);

namespace App;

use PDO;

final readonly class Application
{
    private PDO $pdo;

    public function __construct(string $dsn)
    {
        $this->pdo = new PDO($dsn, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    public function run(): string
    {
        $users = $this->query('SELECT id, name, email FROM users');

        return $this->render($users);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function query(string $sql): array
    {
        $statement = $this->pdo->query($sql);

        if ($statement === false) {
            // @codeCoverageIgnoreStart
            return [];
            // @codeCoverageIgnoreEnd
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll();

        return $rows;
    }

    public function execute(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    /**
     * @param list<array<string, mixed>> $users
     */
    private function render(array $users): string
    {
        $html = "<html><body><h1>User List</h1><table>";
        $html .= "<tr><th>ID</th><th>Name</th><th>Email</th></tr>";

        foreach ($users as $user) {
            /** @var array{id?: int, name?: string, email?: string} $user */
            $html .= sprintf(
                "<tr><td>%d</td><td>%s</td><td>%s</td></tr>",
                (int) ($user['id'] ?? 0),
                htmlspecialchars((string) ($user['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            );
        }

        $html .= "</table></body></html>";

        return $html;
    }
}
