<?php

namespace Peekabooauth\PeekabooBundle\Tests\DependencyInjection;

use Peekabooauth\PeekabooBundle\DependencyInjection\PeekabooExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Extension\Extension;

class PeekabooExtensionTest extends TestCase
{
    /**
     * Symfony 8.1 deprecated Symfony\Component\HttpKernel\DependencyInjection\Extension (removed in 9.0):
     * extending it triggers a deprecation on every container build of the app.
     */
    public function testExtendsTheDependencyInjectionExtension(): void
    {
        self::assertSame(Extension::class, get_parent_class(PeekabooExtension::class));
    }
}
