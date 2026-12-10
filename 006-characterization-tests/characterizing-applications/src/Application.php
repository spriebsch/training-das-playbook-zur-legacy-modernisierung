<?php declare(strict_types=1);

namespace App;

use PDO;

final readonly class Application
{
    private PDO $pdo;

    public function __construct(string $dsn)
    {
        $this->pdo = new PDO($dsn);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    public function run(): string
    {
        $users = $this->query('SELECT id, name, email FROM users');

        return $this->render($users);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql): array
    {
        $stmt = $this->pdo->query($sql);

        if ($stmt === false) {
            // @codeCoverageIgnoreStart
            return [];
            // @codeCoverageIgnoreEnd
        }

        /** @var array<int, array<string, mixed>> $result */
        $result = $stmt->fetchAll();

        return $result;
    }

    public function execute(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    /**
     * @param array<int, array<string, mixed>> $users
     */
    private function render(array $users): string
    {
        $html = "<html><body><h1>User List</h1><table>";
        $html .= "<tr><th>ID</th><th>Name</th><th>Email</th></tr>";

        foreach ($users as $user) {
            /** @var array{id?: int, name?: string, email?: string} $user */
            $id = $user['id'] ?? 0;
            $name = $user['name'] ?? '';
            $email = $user['email'] ?? '';

            $html .= sprintf(
                "<tr><td>%d</td><td>%s</td><td>%s</td></tr>",
                (int) $id,
                htmlspecialchars((string) $name),
                htmlspecialchars((string) $email)
            );
        }

        $html .= "</table></body></html>";

        return $html;
    }
}
