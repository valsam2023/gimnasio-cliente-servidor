<?php

namespace Tests\Unit;

use Csrf;
use PHPUnit\Framework\TestCase;

class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsStableAndVerifies(): void
    {
        $t = Csrf::token();
        $this->assertSame($t, Csrf::token());
        $this->assertTrue(Csrf::verify($t));
    }

    public function testRejectsMissingOrWrongToken(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify(null));
        $this->assertFalse(Csrf::verify('x'));
    }

    public function testEscapeHelper(): void
    {
        $this->assertSame('&lt;script&gt;&quot;', e('<script>"'));
    }
}
