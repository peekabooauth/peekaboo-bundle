<?php

namespace Peekabooauth\PeekabooBundle\Tests\Controller;

use Peekabooauth\PeekabooBundle\Client\Client;
use Peekabooauth\PeekabooBundle\Client\DevHelper;
use Peekabooauth\PeekabooBundle\Controller\LogoutController;
use Peekabooauth\PeekabooBundle\Listener\LogoutListener;
use Peekabooauth\PeekabooBundle\Security\SameUserSessionStrategy;
use Peekabooauth\PeekabooBundle\Services\AuthRedirectBuilder;
use Peekabooauth\PeekabooBundle\Services\TokenStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LogoutControllerTest extends TestCase
{
    private function requestWithMarker(): Request
    {
        $request = Request::create('/peekaboo/logout');
        $session = new Session(new MockArraySessionStorage());
        $session->set(SameUserSessionStrategy::SESSION_KEY, 'a@example.com');
        $session->set('__peekaboo_token', 'jwt');
        $request->setSession($session);

        return $request;
    }

    public function testPeekabooLogoutForgetsTheSessionUser(): void
    {
        $request = $this->requestWithMarker();
        $stack = new RequestStack();
        $stack->push($request);
        $redirectBuilder = $this->createStub(AuthRedirectBuilder::class);
        $redirectBuilder->method('getRedirectIdentityLogoutUrl')->willReturn('https://peekabooauth.com/identity/logout');

        $controller = new LogoutController(
            new TokenStorage($stack, new DevHelper('https://peekabooauth.com'), $this->createStub(Client::class), '__peekaboo_token'),
            $redirectBuilder,
        );
        $controller->auth($request);

        self::assertFalse($request->getSession()->has(SameUserSessionStrategy::SESSION_KEY));
        self::assertFalse($request->getSession()->has('__peekaboo_token'));
    }

    public function testSymfonyLogoutForgetsTheSessionUser(): void
    {
        $request = $this->requestWithMarker();

        (new LogoutListener())->onSymfonyComponentSecurityHttpEventLogoutEvent(new LogoutEvent($request, null));

        self::assertFalse($request->getSession()->has(SameUserSessionStrategy::SESSION_KEY));
    }
}
