<?php declare(strict_types=1);

namespace spriebsch\theFluentDeveloper;

use spriebsch\http\FakeHttpRequest;
use spriebsch\http\HtmlContentHttpResponse;
use spriebsch\http\HttpRequest;
use spriebsch\http\HttpResponse;
use spriebsch\http\RealHttpRequest;

final class Application
{
    private Session $session;

    public function run(): void
    {
        $request = RealHttpRequest::fromSuperglobals();
        $this->session = new RealSession();

        $this->process($request)->send();
    }

    public function test(FakeHttpRequest $request, Session $session): HttpResponse
    {
        $this->session = $session;

        return $this->process($request);
    }

    public function process(HttpRequest $request): HttpResponse
    {
        $this->session->start('training-session');

        if ($request->path()->asString() !== '/profile') {
            return new HtmlContentHttpResponse('Whatever page, but not the profile page');
        }

        if ($this->session->has('username')) {
            $content = (string) file_get_contents(__DIR__ . '/../data/content.html');

            return new HtmlContentHttpResponse($content);
        }

        return new HtmlContentHttpResponse('You must log in to see this page');
    }
}
