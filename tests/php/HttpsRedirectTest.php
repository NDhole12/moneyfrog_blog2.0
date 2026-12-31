<?php

use MoneyfrogCore\HttpsRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A visitor who arrives over plain http is sent to the same page on https, exactly once. */
final class HttpsRedirectTest extends TestCase
{
    private const HOME = 'https://blog.example.com';

    public function testPlainHttpGoesToTheSamePageOnHttps(): void
    {
        self::assertSame(
            'https://blog.example.com/market-outlook/?utm_source=x',
            HttpsRedirect::target(self::HOME, '/market-outlook/?utm_source=x', 'GET', false, '')
        );
        self::assertSame('https://blog.example.com/', HttpsRedirect::target(self::HOME, '/', 'HEAD', false, 'http'));
    }

    #[DataProvider('leftAlone')]
    public function testLeftAlone(string $home, string $uri, string $method, bool $isSsl, string $forwardedProto): void
    {
        self::assertNull(HttpsRedirect::target($home, $uri, $method, $isSsl, $forwardedProto));
    }

    /** @return array<string,array{string,string,string,bool,string}> */
    public static function leftAlone(): array
    {
        return [
            'already https' => [self::HOME, '/', 'GET', true, ''],
            'https at the proxy, http to the server: no loop' => [self::HOME, '/', 'GET', false, 'https'],
            'proxy header in capitals' => [self::HOME, '/', 'GET', false, 'HTTPS'],
            'two proxies, visitor used https' => [self::HOME, '/', 'GET', false, 'https, http'],
            'form post' => [self::HOME, '/', 'POST', false, ''],
            'local site on http' => ['http://localhost:8080', '/', 'GET', false, ''],
            'no request uri' => [self::HOME, '', 'GET', false, ''],
        ];
    }

    public function testNeverLeavesTheBlogHost(): void
    {
        self::assertSame('https://blog.example.com/evil.example/', HttpsRedirect::target(self::HOME, '//evil.example/', 'GET', false, ''));
        self::assertSame('https://blog.example.com/@evil.example/', HttpsRedirect::target(self::HOME, '@evil.example/', 'GET', false, ''));
    }
}
