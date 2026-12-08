<?php

declare(strict_types=1);

namespace Peekabooauth\PeekabooBundle\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategy;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategyInterface;

/**
 * Peekaboo's JWT lives one hour. When it expires the bundle drops the security token and sends the
 * browser through Peekaboo, which signs the same person straight back in. Symfony sees no previous
 * token, takes that for a new login, migrates the session AND clears every CSRF token in it: each
 * form opened before the renewal then fails with "This page has expired", hourly, for every user.
 *
 * When the session already belonged to the same user, this still migrates the session id (the
 * fixation protection) but keeps the CSRF tokens. Any other login goes through Symfony's strategy
 * unchanged; a logout forgets the user (forget()). Wired in Resources/config/services.yaml as a decorator of that service.
 */
final class SameUserSessionStrategy implements SessionAuthenticationStrategyInterface
{
    public const SESSION_KEY = '_peekaboo_session_user';

    public function __construct(
        private readonly SessionAuthenticationStrategyInterface $inner,
        private readonly string $strategy,
    ) {
    }

    public function onAuthentication(Request $request, TokenInterface $token): void
    {
        $user = $token->getUserIdentifier();
        $session = $request->hasSession() ? $request->getSession() : null;

        if (
            $session !== null
            && $user !== ''
            && $this->strategy === SessionAuthenticationStrategy::MIGRATE
            && $session->get(self::SESSION_KEY) === $user
        ) {
            $session->migrate(true);

            return;
        }

        $this->inner->onAuthentication($request, $token);

        // Only `migrate` keeps the session, so only it needs to know whose session it was.
        if ($session !== null && $user !== '' && $this->strategy === SessionAuthenticationStrategy::MIGRATE) {
            $session->set(self::SESSION_KEY, $user);
        }
    }

    /**
     * An explicit logout ends "the same session": the next login, even by the same user, is a new one and clears
     * the CSRF tokens. Called by LogoutController and LogoutListener, so it holds when the app's logout keeps
     * the session (`invalidate_session: false`, or /peekaboo/logout outside the firewall's logout).
     */
    public static function forget(Request $request): void
    {
        if ($request->hasSession()) {
            $request->getSession()->remove(self::SESSION_KEY);
        }
    }
}
