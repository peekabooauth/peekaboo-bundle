<?php

namespace Peekabooauth\PeekabooBundle\Listener;

use Peekabooauth\PeekabooBundle\Security\SameUserSessionStrategy;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LogoutListener
{
    public function onSymfonyComponentSecurityHttpEventLogoutEvent(LogoutEvent $logoutEvent): void
    {
        $request = $logoutEvent->getRequest();
        SameUserSessionStrategy::forget($request);
        $redirectUrl = $request->query->get('redirect_url');
        if ($redirectUrl) {
            $logoutEvent->setResponse(
                new RedirectResponse($redirectUrl)
            );
        }
    }
}
