<?php declare(strict_types=1);

use App\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Application::class)]
final class ApplicationTest extends TestCase
{
    public function testRunRendersOnlyTableHeadersWhenThereAreNoUsers(): void
    {
        $application = new Application('sqlite::memory:');
        $application->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT)');

        self::assertSame(
            '<html><body><h1>User List</h1><table>'
            . '<tr><th>ID</th><th>Name</th><th>Email</th></tr>'
            . '</table></body></html>',
            $application->run(),
        );
    }

    public function testRunRendersMultipleUsersWithDefaultsForNullValues(): void
    {
        $application = new Application('sqlite::memory:');
        $application->execute('CREATE TABLE users (id INTEGER, name TEXT, email TEXT)');
        $application->execute(<<<'SQL'
            INSERT INTO users (id, name, email) VALUES
                (NULL, 'Ada', NULL),
                (2, NULL, 'ada@example.com')
            SQL);

        $html = $application->run();

        self::assertSame(3, substr_count($html, '<tr>'));
        self::assertStringContainsString('<tr><td>0</td><td>Ada</td><td></td></tr>', $html);
        self::assertStringContainsString('<tr><td>2</td><td></td><td>ada@example.com</td></tr>', $html);
    }

    public function testRunRendersStoredUserDataAsHtmlText(): void
    {
        $application = new Application('sqlite::memory:');
        $application->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT)');
        $application->execute(<<<'SQL'
            INSERT INTO users (id, name, email)
            VALUES (1, 'O''Reilly -- <b>"Redaktion"</b>', '"a&b"@example.com <team>')
            SQL);

        $html = $application->run();

        self::assertStringContainsString(
            '<tr><td>1</td><td>O&#039;Reilly -- &lt;b&gt;&quot;Redaktion&quot;&lt;/b&gt;</td>'
            . '<td>&quot;a&amp;b&quot;@example.com &lt;team&gt;</td></tr>',
            $html,
        );
        self::assertSame(
            [['id' => 1, 'name' => 'O\'Reilly -- <b>"Redaktion"</b>', 'email' => '"a&b"@example.com <team>']],
            $application->query('SELECT id, name, email FROM users'),
        );
    }
}
