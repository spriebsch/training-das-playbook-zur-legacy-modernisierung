<?php

final class Request
{
    private string $path;
    private string $method;
    /** @var array<array-key, mixed> */
    private array $query;
    /** @var array<array-key, mixed> */
    private array $form;

    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $form
     */
    public function __construct(string $uri, string $method, array $query, array $form)
    {
        $this->path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $this->method = $method;
        $this->query = $query;
        $this->form = $form;
    }

    public function path(): string { return $this->path; }
    public function method(): string { return $this->method; }
    /** @return array<array-key, mixed> */
    public function query(): array { return $this->query; }
    /** @return array<array-key, mixed> */
    public function form(): array { return $this->form; }
}

final class Response
{
    private int $status;
    private string $body;
    /** @var array<string, string> */
    private array $headers;

    /** @param array<string, string> $headers */
    public function __construct(string $body, int $status = 200, array $headers = [])
    {
        $this->body = $body;
        $this->status = $status;
        $this->headers = $headers;
    }

    public static function redirect(string $location): self
    {
        return new self('', 303, ['Location' => $location]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
