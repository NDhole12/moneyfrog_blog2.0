<?php

use MoneyfrogCore\PageCache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Which requests may be answered from a stored page, and what never may. */
final class PageCacheTest extends TestCase
{
    private const REDIRECTS = ['/author/harshada/' => '/author/manoj-chahar/'];

    /** @param array<string,string> $server @param array<string,string> $cookies @return array<string,mixed> */
    private static function config(string $uri, array $cookies = [], array $server = []): array
    {
        return PageCache::config($server + ['REQUEST_URI' => $uri, 'HTTP_HOST' => 'blog.example.com', 'HTTPS' => 'on'], $cookies, self::REDIRECTS);
    }

    #[DataProvider('stored')]
    public function testPublicPagesAreStored(string $uri): void
    {
        self::assertSame(PageCache::TTL, self::config($uri)['ttl']);
    }

    /** @return array<string,array{string}> */
    public static function stored(): array
    {
        return [
            'home' => ['/'],
            'article' => ['/market-outlook-december-2025/'],
            'topic, second page' => ['/category/mutual-funds/page/2/'],
            'author' => ['/author/mushtaq-kazi/'],
            'sitemap' => ['/wp-sitemap.xml'],
            'old address that redirects' => ['/author/harshada/'],
            'emailer link' => ['/market-outlook-december-2025/?utm_source=mailer&utm_medium=email&utm_campaign=jan'],
            'facebook click' => ['/?fbclid=IwAR0abc'],
            'empty query' => ['/?'],
        ];
    }

    #[DataProvider('neverStored')]
    public function testTheseAreNeverStored(string $uri): void
    {
        self::assertSame(0, self::config($uri)['ttl']);
    }

    /** @return array<string,array{string}> */
    public static function neverStored(): array
    {
        return [
            'login' => ['/wp-login.php'],
            'admin' => ['/wp-admin/'],
            'admin, doubled slash' => ['//wp-admin/edit.php'],
            'admin, encoded' => ['/%77p-admin/'],
            'rest' => ['/wp-json/wp/v2/posts'],
            'rest by query' => ['/?rest_route=/wp/v2/posts'],
            'cron' => ['/wp-cron.php?doing_wp_cron=1'],
            'any php file' => ['/index.php'],
            'search' => ['/?s=SIP'],
            'list filter with free text' => ['/?topic=mutual-funds&q=anything'],
            'preview of a draft' => ['/?p=12&preview=true'],
            'random query' => ['/?x=1'],
            'tracking plus something else' => ['/?utm_source=mailer&x=1'],
            'array in the query' => ['/?utm_source=a&tag[]=b'],
            'no request uri' => [''],
        ];
    }

    #[DataProvider('sessionCookies')]
    public function testSignedInOrUnlockedVisitorsNeverGetAStoredPage(string $cookie): void
    {
        $config = self::config('/', [$cookie => 'x', '_ga' => '1']);
        self::assertSame(0, $config['ttl']);
        self::assertNotContains($cookie, $config['ignore_cookies'], 'the cookie stays in the key, so no stored page can match');
    }

    /** @return array<string,array{string}> */
    public static function sessionCookies(): array
    {
        return [
            'signed in' => ['wordpress_logged_in_0a1b'],
            'signed in, admin area' => ['wordpress_sec_0a1b'],
            'password-protected article' => ['wp-postpass_0a1b'],
            'comment author' => ['comment_author_0a1b'],
            'settings' => ['wp-settings-1'],
        ];
    }

    public function testOtherCookiesDoNotSplitTheCache(): void
    {
        $config = self::config('/', ['wordpress_test_cookie' => '1', 'visitor_id' => 'abc', 7 => 'n', '_ga' => '1']);
        self::assertSame(PageCache::TTL, $config['ttl']);
        self::assertSame(['wordpress_test_cookie', 'visitor_id', '7', '_ga'], $config['ignore_cookies']);
    }

    public function testTrackingTagsShareOnePage(): void
    {
        $ignored = self::config('/some-article/?utm_source=a&gclid=b')['ignore_query_vars'];
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'mc_eid'] as $tag) {
            self::assertContains($tag, $ignored);
        }
    }

    /**
     * Surge sees "no query" as one empty tag, which would give a tagged visit its own copy of the page.
     * Only on plain or tagged addresses: with other parameters it would cut their values off.
     */
    public function testAPlainVisitAndATaggedVisitShareOnePage(): void
    {
        self::assertContains('', self::config('/some-article/')['ignore_query_vars']);
        self::assertContains('', self::config('/some-article/?utm_source=a')['ignore_query_vars']);
        self::assertNotContains('', self::config('/?s=SIP&')['ignore_query_vars']);
        self::assertSame(0, self::config('/?=x')['ttl']);
    }

    /** A redirect passes the query on, so its tracking tags must survive: they are left alone and nothing is stored. */
    #[DataProvider('redirected')]
    public function testRedirectsKeepTheirTrackingTags(string $uri): void
    {
        $config = self::config($uri);
        self::assertSame([], $config['ignore_query_vars']);
        self::assertSame(0, $config['ttl']);
    }

    /** @return array<string,array{string}> */
    public static function redirected(): array
    {
        return [
            'old author address' => ['/author/harshada/?utm_source=mailer'],
            'old address in capitals' => ['/Author/Harshada/?utm_source=mailer'],
            'missing last slash' => ['/some-article?utm_source=mailer'],
            'old link with a byte-order mark' => ['/some-article%ef%bb%bf/?utm_source=mailer'],
        ];
    }

    /** @param array<string,string> $server */
    #[DataProvider('plainHttp')]
    public function testPlainHttpKeepsItsTrackingTagsForTheHttpsRedirect(array $server): void
    {
        $http = PageCache::config($server + ['REQUEST_URI' => '/a/?utm_source=m', 'HTTP_HOST' => 'h'], [], []);
        self::assertSame([], $http['ignore_query_vars']);
        self::assertSame(0, $http['ttl']);
    }

    /** @return array<string,array{array<string,string>}> */
    public static function plainHttp(): array
    {
        return [
            'through the proxy' => [['HTTP_X_FORWARDED_PROTO' => 'http']],
            'no proxy' => [[]],
            'no proxy, https off' => [['HTTPS' => 'off']],
        ];
    }

    public function testHttpsAtTheProxyOnlyCountsAsHttps(): void
    {
        $c = PageCache::config(['REQUEST_URI' => '/a/?utm_source=m', 'HTTP_HOST' => 'h', 'HTTP_X_FORWARDED_PROTO' => 'https'], [], []);
        self::assertSame(PageCache::TTL, $c['ttl']);
    }

    /** The proxy scheme is part of the key: a stored http-to-https redirect can never be given to an https visitor. */
    public function testProxySchemeIsPartOfTheKey(): void
    {
        self::assertSame(['proto' => 'https'], self::config('/', [], ['HTTP_X_FORWARDED_PROTO' => 'HTTPS, http'])['variants']);
        self::assertSame(['proto' => 'http'], self::config('/', [], ['HTTP_X_FORWARDED_PROTO' => 'http'])['variants']);
        self::assertSame(['proto' => ''], self::config('/')['variants']);
        self::assertSame(['proto' => ''], self::config('/', [], ['HTTP_X_FORWARDED_PROTO' => 'random-123'])['variants']);
    }

    public function testCrossSiteRequestsAreNotStored(): void
    {
        self::assertSame(0, self::config('/', [], ['HTTP_ORIGIN' => 'https://random.example'])['ttl']);
        self::assertSame(PageCache::TTL, self::config('/', [], ['HTTP_ORIGIN' => 'https://blog.example.com'])['ttl']);
    }

    #[DataProvider('statusChanges')]
    public function testOnlyVisibleChangesClearTheCache(string $new, string $old, bool $clears): void
    {
        self::assertSame($clears, PageCache::isVisibleChange($new, $old));
    }

    /** @return array<string,array{string,string,bool}> */
    public static function statusChanges(): array
    {
        return [
            'published' => ['publish', 'draft', true],
            'scheduled article goes out' => ['publish', 'future', true],
            'published article edited' => ['publish', 'publish', true],
            'taken down' => ['draft', 'publish', true],
            'trashed' => ['trash', 'publish', true],
            'draft saved' => ['draft', 'draft', false],
            'autosave or revision' => ['inherit', 'new', false],
            'sent for review' => ['pending', 'draft', false],
        ];
    }
}
