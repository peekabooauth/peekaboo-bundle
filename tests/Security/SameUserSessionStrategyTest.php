<?php

declare(strict_types=1);

namespace Peekabooauth\PeekabooBundle\Tests\Security;

use Peekabooauth\PeekabooBundle\Security\SameUserSessionStrategy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategy;

final class SameUserSessionStrategyTest extends TestCase
{
    private Session $session;
    private Request $request;
    private SessionTokenStorage $csrf;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $this->session->start();
        $this->request = new Request();
        $this->request->setSession($this->session);
        $stack = new RequestStack();
        $stack->push($this->request);
        $this->csrf = new SessionTokenStorage($stack);
    }

    public function testRenewalBySameUserKeepsCsrfTokensButMigratesSession(): void
    {
        $strategy = $this->strategy(SessionAuthenticationStrategy::MIGRATE);
        $strategy->onAuthentication($this->request, $this->token('a@example.com'));
        $this->csrf->setToken('pm_passport', 'abc');
        $idBefore = $this->session->getId();

        $strategy->onAuthentication($this->request, $this->token('a@example.com'));

        self::assertTrue($this->csrf->hasToken('pm_passport'));
        self::assertNotSame($idBefore, $this->session->getId());
    }

    public function testLoginByAnotherUserClearsCsrfTokens(): void
    {
        $strategy = $this->strategy(SessionAuthenticationStrategy::MIGRATE);
        $strategy->onAuthentication($this->request, $this->token('a@example.com'));
        $this->csrf->setToken('pm_passport', 'abc');

        $strategy->onAuthentication($this->request, $this->token('b@example.com'));

        self::assertSame(!self::symfonyClearsCsrfOnLogin(), $this->csrf->hasToken('pm_passport'));
        self::assertSame('b@example.com', $this->session->get(SameUserSessionStrategy::SESSION_KEY));
    }

    public function testFirstLoginOfASessionClearsCsrfTokens(): void
    {
        $this->csrf->setToken('pm_passport', 'abc');

        $this->strategy(SessionAuthenticationStrategy::MIGRATE)
            ->onAuthentication($this->request, $this->token('a@example.com'));

        self::assertSame(!self::symfonyClearsCsrfOnLogin(), $this->csrf->hasToken('pm_passport'));
    }

    public function testLoginAfterForgetIsANewLogin(): void
    {
        $strategy = $this->strategy(SessionAuthenticationStrategy::MIGRATE);
        $strategy->onAuthentication($this->request, $this->token('a@example.com'));
        $this->csrf->setToken('pm_passport', 'abc');

        SameUserSessionStrategy::forget($this->request);
        $strategy->onAuthentication($this->request, $this->token('a@example.com'));

        self::assertSame(!self::symfonyClearsCsrfOnLogin(), $this->csrf->hasToken('pm_passport'));
    }

    public function testInvalidateLeavesNoMarkerBehind(): void
    {
        $this->strategy(SessionAuthenticationStrategy::INVALIDATE)
            ->onAuthentication($this->request, $this->token('a@example.com'));

        self::assertFalse($this->session->has(SameUserSessionStrategy::SESSION_KEY));
    }

    #[DataProvider('dataOtherStrategiesAreLeftAlone')]
    public function testOtherStrategiesAreLeftAlone(string $name, bool $tokenSurvives): void
    {
        $strategy = $this->strategy($name);
        $strategy->onAuthentication($this->request, $this->token('a@example.com'));
        $this->csrf->setToken('pm_passport', 'abc');

        $strategy->onAuthentication($this->request, $this->token('a@example.com'));

        self::assertSame($tokenSurvives, $this->csrf->hasToken('pm_passport'));
    }

    public static function dataOtherStrategiesAreLeftAlone(): iterable
    {
        yield 'none' => [SessionAuthenticationStrategy::NONE, true];
        yield 'invalidate' => [SessionAuthenticationStrategy::INVALIDATE, false];
    }

    /** Symfony 6.2 (the 1.8 line's lowest) never cleared CSRF tokens on login, so there is nothing to keep. */
    private static function symfonyClearsCsrfOnLogin(): bool
    {
        return (new \ReflectionMethod(SessionAuthenticationStrategy::class, '__construct'))->getNumberOfParameters() >= 2;
    }

    private function strategy(string $name): SameUserSessionStrategy
    {
        // Symfony 6.2 takes no token storage (and so never cleared one on login).
        $args = self::symfonyClearsCsrfOnLogin() ? [$name, $this->csrf] : [$name];

        return new SameUserSessionStrategy(new SessionAuthenticationStrategy(...$args), $name);
    }

    private function token(string $email): UsernamePasswordToken
    {
        return new UsernamePasswordToken(new InMemoryUser($email, null), 'main');
    }
}
