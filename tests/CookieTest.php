<?php

declare(strict_types=1);

namespace Bayfront\Cookies\Tests;

use Bayfront\Cookies\Cookie;
use PHPUnit\Framework\TestCase;

class CookieTest extends TestCase
{

    protected function setUp(): void
    {
        $_COOKIE = [];
        RecordingCookie::reset();
    }

    // get

    public function testGetReturnsAllCookies(): void
    {
        $_COOKIE = ['a' => '1', 'b' => '2'];
        $this->assertSame(['a' => '1', 'b' => '2'], Cookie::get());
    }

    public function testGetReturnsValueOrDefault(): void
    {
        $_COOKIE = ['a' => '1', 'zero' => '0'];
        $this->assertSame('1', Cookie::get('a'));
        $this->assertSame('0', Cookie::get('zero'));
        $this->assertNull(Cookie::get('missing'));
        $this->assertSame('fallback', Cookie::get('missing', 'fallback'));
    }

    // has

    public function testHasReturnsTrueForFalsyValues(): void
    {
        $_COOKIE = ['zero' => '0', 'empty' => ''];
        $this->assertTrue(Cookie::has('zero'));
        $this->assertTrue(Cookie::has('empty'));
        $this->assertFalse(Cookie::has('missing'));
    }

    // set

    public function testSetDefaultIsSessionCookie(): void
    {
        $this->assertTrue(RecordingCookie::set('a', 'b'));
        $this->assertSame([
            'expires' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax'
        ], RecordingCookie::$sent[0]['options']);
        $this->assertSame('b', $_COOKIE['a']);
    }

    public function testSetWithMinutes(): void
    {
        $before = time();
        RecordingCookie::set('a', 'b', 10);
        $expires = RecordingCookie::$sent[0]['options']['expires'];
        $this->assertGreaterThanOrEqual($before + 600, $expires);
        $this->assertLessThanOrEqual(time() + 600, $expires);
    }

    public function testSetNegativeMinutesExpiresAndRemovesFromCookieArray(): void
    {
        $_COOKIE['a'] = 'old';
        $this->assertTrue(RecordingCookie::set('a', 'b', -1));
        $this->assertSame(1, RecordingCookie::$sent[0]['options']['expires']);
        $this->assertArrayNotHasKey('a', $_COOKIE);
    }

    public function testSetReturnsFalseWhenNotSent(): void
    {
        RecordingCookie::$result = false;
        $this->assertFalse(RecordingCookie::set('a', 'b'));
        $this->assertArrayNotHasKey('a', $_COOKIE);
    }

    public function testSetNormalizesSameSite(): void
    {
        RecordingCookie::set('a', 'b', 0, '/', '', true, true, 'strict');
        RecordingCookie::set('a', 'b', 0, '/', '', true, true, 'NONE');
        $this->assertSame('Strict', RecordingCookie::$sent[0]['options']['samesite'] ?? null);
        $this->assertSame('None', RecordingCookie::$sent[1]['options']['samesite'] ?? null);
    }

    public function testSetEmptySameSiteOmitsAttribute(): void
    {
        $this->assertTrue(RecordingCookie::set('a', 'b', 0, '/', '', true, true, ''));
        $this->assertArrayNotHasKey('samesite', RecordingCookie::$sent[0]['options']);
    }

    public function testSetRejectsInvalidOptions(): void
    {
        // Invalid SameSite
        $this->assertFalse(RecordingCookie::set('a', 'b', 0, '/', '', true, true, 'Bogus'));
        // SameSite=None without Secure
        $this->assertFalse(RecordingCookie::set('a', 'b', 0, '/', '', false, true, 'None'));
        // Partitioned without Secure
        $this->assertFalse(RecordingCookie::set('a', 'b', 0, '/', '', false, true, 'Lax', true));
        // __Secure- prefix without Secure
        $this->assertFalse(RecordingCookie::set('__Secure-a', 'b', 0, '/', '', false));
        // __Host- prefix rules
        $this->assertFalse(RecordingCookie::set('__Host-a', 'b', 0, '/', '', false));
        $this->assertFalse(RecordingCookie::set('__host-a', 'b', 0, '/app'));
        $this->assertFalse(RecordingCookie::set('__Host-a', 'b', 0, '/', 'example.com'));

        $this->assertSame([], RecordingCookie::$sent);
        $this->assertSame([], $_COOKIE);
    }

    public function testSetAllowsValidPrefixedCookies(): void
    {
        $this->assertTrue(RecordingCookie::set('__Secure-a', 'b', 0, '/app', 'example.com'));
        $this->assertTrue(RecordingCookie::set('__Host-a', 'b'));
    }

    public function testSetPartitioned(): void
    {
        $result = RecordingCookie::set('a', 'b', 0, '/', '', true, true, 'None', true);

        if (PHP_VERSION_ID >= 80500) {
            $this->assertTrue($result);
            $this->assertArrayHasKey('partitioned', RecordingCookie::$sent[0]['options']);
        } else {
            $this->assertFalse($result);
            $this->assertSame([], RecordingCookie::$sent);
        }
    }

    public function testSetNotPartitionedOmitsOption(): void
    {
        RecordingCookie::set('a', 'b');
        $this->assertArrayNotHasKey('partitioned', RecordingCookie::$sent[0]['options']);
    }

    public function testSetInvalidArgumentsStillThrowValueError(): void
    {
        foreach ([['', '/', ''], ['bad name', '/', ''], ['a', '/a;b', ''], ['a', '/', 'a b']] as [$name, $path, $domain]) {
            try {
                // Invalid SameSite and headers-sent checks must not hide the ValueError
                RecordingCookie::set($name, 'b', 0, $path, $domain, true, true, 'Bogus');
                $this->fail('ValueError not thrown');
            } catch (\ValueError $e) {
                $this->assertStringStartsWith('setcookie(): ', $e->getMessage());
            }
        }

        $this->assertSame([], RecordingCookie::$sent);
    }

    // forget

    public function testForget(): void
    {
        $_COOKIE['a'] = 'b';
        $this->assertTrue(RecordingCookie::forget('a', '/app', 'example.com', false, false, 'Strict'));
        $this->assertSame([
            'name' => 'a',
            'value' => '',
            'options' => [
                'expires' => 1,
                'path' => '/app',
                'domain' => 'example.com',
                'secure' => false,
                'httponly' => false,
                'samesite' => 'Strict'
            ]
        ], RecordingCookie::$sent[0]);
        $this->assertArrayNotHasKey('a', $_COOKIE);
    }

    public function testForgetRemovesFromScriptEvenIfNotSent(): void
    {
        $_COOKIE['a'] = 'b';
        RecordingCookie::$result = false;
        $this->assertFalse(RecordingCookie::forget('a'));
        $this->assertArrayNotHasKey('a', $_COOKIE);
    }

    // forgetAll

    public function testForgetAllExpiresByName(): void
    {
        $_COOKIE = [
            'session' => 'abc123',
            'empty' => '',
            '123' => 'numeric-name',
            'prefs' => ['theme' => 'dark', 'nested' => ['x' => '1']],
            'bad,name' => 'x'
        ];

        RecordingCookie::forgetAll('/app');

        $this->assertSame(
            ['session', 'empty', '123', 'prefs[theme]', 'prefs[nested][x]'],
            array_column(RecordingCookie::$sent, 'name')
        );

        foreach (RecordingCookie::$sent as $sent) {
            $this->assertSame(1, $sent['options']['expires']);
            $this->assertSame('/app', $sent['options']['path']);
        }

        $this->assertSame([], $_COOKIE);
    }

    // Real setcookie() path

    public function testSetReturnsFalseWithoutWarningWhenHeadersSent(): void
    {
        if (!headers_sent()) {
            $this->markTestSkipped('Headers have not been sent.');
        }

        $this->assertFalse(Cookie::set('a', 'b'));
        $this->assertArrayNotHasKey('a', $_COOKIE);
    }

}
