<?php declare(strict_types=1);

use App\Application;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Application::class)]
final class ApplicationTest extends TestCase
{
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
