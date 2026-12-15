<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Router;

class RouterTest extends TestCase
{
    private const ADMIN = ['id' => 1, 'username' => 'a', 'role' => 'admin'];
    private const RECEPTION = ['id' => 2, 'username' => 'r', 'role' => 'reception'];

    public function testUnknownControllerIs404(): void
    {
        $this->assertSame(404, Router::resolve('nope', 'index', 'GET', self::ADMIN)['status']);
    }

    public function testNonWhitelistedMethodIs404(): void
    {
        // __construct y métodos privados no están en la lista blanca
        $this->assertSame(404, Router::resolve('member', '__construct', 'GET', self::ADMIN)['status']);
        $this->assertSame(404, Router::resolve('member', 'validate', 'GET', self::ADMIN)['status']);
    }

    public function testDeleteRequiresPost(): void
    {
        $this->assertSame(405, Router::resolve('member', 'delete', 'GET', self::ADMIN)['status']);
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $r = Router::resolve("member", "index", "GET", null);
        $this->assertSame(302, $r['status']);
        $this->assertStringContainsString('controller=auth', $r['redirect']);
    }

    public function testLoginIsPublic(): void
    {
        $this->assertSame(200, Router::resolve('auth', 'login', 'GET', null)['status']);
    }

    public function testDeleteRequiresAdmin(): void
    {
        $this->assertSame(403, Router::resolve('member', 'delete', 'POST', self::RECEPTION)['status']);
        $this->assertSame(200, Router::resolve('member', 'delete', 'POST', self::ADMIN)['status']);
    }

    public function testInstructorModuleIsRouted(): void
    {
        $this->assertSame(200, Router::resolve('instructor', 'index', 'GET', self::RECEPTION)['status']);
    }

    public function testServiceToggleRequiresPostAndLogin(): void
    {
        $this->assertSame(405, Router::resolve('service', 'toggle', 'GET', self::RECEPTION)['status']);
        $this->assertSame(302, Router::resolve('service', 'toggle', 'POST', null)['status']);
        $this->assertSame(200, Router::resolve('service', 'toggle', 'POST', self::RECEPTION)['status']);
    }

    public function testLockerActionsRequirePost(): void
    {
        foreach (['assign', 'release'] as $a) {
            $this->assertSame(405, Router::resolve('locker', $a, 'GET', self::RECEPTION)['status']);
        }
        $this->assertSame(200, Router::resolve('locker', 'assignForm', 'GET', self::RECEPTION)['status']);
    }
}
