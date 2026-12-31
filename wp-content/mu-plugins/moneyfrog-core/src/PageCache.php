<?php

namespace MoneyfrogCore;

/**
 * Rules for the page cache (the Surge plugin stores and serves the pages).
 *
 * Only plain public pages are stored: no login, admin, REST, search or filtered lists, and nothing
 * for a visitor who is signed in. Everything stored is dropped as soon as published content changes.
 *
 * config() runs before WordPress loads (page-cache-config.php), so it must stay pure PHP.
 */
final class PageCache
{
    /** Seconds a stored page may live when nothing changes. */
    public const TTL = 43200;

    /** Second clearing after a change; see purge(). Runs from the server timer (infra/provision.md, step 13). */
    private const PURGE_AGAIN_HOOK = 'mf_page_cache_purge_again';
    private const PURGE_AGAIN_AFTER = 30;

    /** Added by mailers and ad networks; read by scripts in the browser, never by the server. */
    private const TRACKING = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
        'gclid', 'gclsrc', 'gbraid', 'wbraid', 'dclid', 'gad_source', 'gad_campaignid', 'srsltid', '_ga', '_gl',
        'fbclid', 'igshid', 'msclkid', 'ttclid', 'twclid', 'yclid', 'mc_cid', 'mc_eid',
    ];

    /** Cookies that mean "this visitor may see something others do not". */
    private const SESSION_COOKIE = '/\A(wordpress_(?!test_cookie\z)|wp-|wp_|comment_author_)/';

    /** Changes that show on public pages but are not a post changing its status. */
    private const PURGE_ON = [
        'created_term', 'edited_term', 'delete_term', 'added_term_meta', 'updated_term_meta', 'deleted_term_meta',
        'edit_attachment', 'delete_attachment', 'switch_theme', 'wp_update_nav_menu',
        'upgrader_process_complete', '_core_updated_successfully',
    ];

    /**
     * Surge settings for this request.
     *
     * @param array<string,mixed> $server
     * @param array<array-key,mixed> $cookies
     * @param array<string,string> $redirects old path => new address
     * @return array{ttl:int, ignore_query_vars:string[], ignore_cookies:string[], variants:array{proto:string}}
     */
    public static function config(array $server, array $cookies, array $redirects): array
    {
        $uri = (string) ($server['REQUEST_URI'] ?? '');
        $proto = strtolower(trim(explode(',', (string) ($server['HTTP_X_FORWARDED_PROTO'] ?? ''), 2)[0]));
        $proto = in_array($proto, ['http', 'https'], true) ? $proto : '';
        $names = array_map('strval', array_keys($cookies));
        $visitor = array_values(array_filter($names, static fn (string $n): bool => preg_match(self::SESSION_COOKIE, $n) !== 1));
        $plainHttp = $proto !== 'https' && in_array(strtolower((string) ($server['HTTPS'] ?? '')), ['', 'off'], true);
        $tracking = $plainHttp || $proto === 'http' || self::redirects($uri, $redirects) ? [] : self::TRACKING;

        $storable = count($visitor) === count($names)
            && self::isPagePath($uri)
            && array_diff(self::queryKeys($uri), $tracking) === []
            && self::isOwnOrigin($server);

        return [
            'ttl' => $storable ? self::TTL : 0,
            // Surge reads "no query" as one parameter with an empty name; ignoring it lets plain and tagged visits share a page.
            'ignore_query_vars' => $storable ? ['', ...$tracking] : $tracking,
            'ignore_cookies' => $visitor,
            'variants' => ['proto' => $proto],
        ];
    }

    /** True for a change of status that visitors can see: into, out of, or within "published". */
    public static function isVisibleChange(string $new, string $old): bool
    {
        return $new === 'publish' || $old === 'publish';
    }

    public static function register(): void
    {
        // Surge skips its "everything changed" mark for pages that carry no flag at all, such as redirects.
        add_action('init', static function (): void {
            if (function_exists('Surge\flag')) {
                \Surge\flag('mf');
            }
        });
        add_action('template_redirect', [self::class, 'skipDeadEnds'], -20); // before any redirect
        add_action('transition_post_status', static function (string $new, string $old, \WP_Post $post): void {
            if (self::isVisibleChange($new, $old) && is_post_type_viewable($post->post_type)) {
                self::purge();
            }
        }, 10, 3);
        add_action('set_object_terms', static function (int $objectId): void {
            if (get_post_status($objectId) === 'publish') {
                self::purge();
            }
        });
        add_action('deleted_post', static function (int $postId, \WP_Post $post): void {
            if (is_post_type_viewable($post->post_type)) {
                self::purge();
            }
        }, 10, 2);
        foreach (self::PURGE_ON as $hook) {
            add_action($hook, [self::class, 'purge'], 10, 0);
        }
        add_action(self::PURGE_AGAIN_HOOK, [self::class, 'expireAll'], 10, 0);
    }

    /** Any address can be made up for these, so storing them would only fill the disk. */
    public static function skipDeadEnds(): void
    {
        if ((is_404() || is_search()) && !defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
    }

    /**
     * Drop every stored page now, and once more shortly after. Surge compares whole seconds, so a page
     * built from the old content and stored in the same second as the change would otherwise stay until
     * TTL runs out.
     */
    public static function purge(): void
    {
        static $scheduled = false;
        self::expireAll();
        if (!$scheduled && function_exists('Surge\expire')) {
            $scheduled = true;
            wp_clear_scheduled_hook(self::PURGE_AGAIN_HOOK);
            wp_schedule_single_event(time() + self::PURGE_AGAIN_AFTER, self::PURGE_AGAIN_HOOK);
        }
    }

    /** Cheap: Surge only notes the time, at the end of this request. */
    public static function expireAll(): void
    {
        if (function_exists('Surge\expire')) {
            \Surge\expire('/');
        }
    }

    /** Requests that are answered with a redirect that passes the query on. */
    private static function redirects(string $uri, array $redirects): bool
    {
        $path = explode('?', $uri, 2)[0];
        return !str_ends_with($path, '/')
            || Redirects::bomVariantTarget($uri) !== null
            || isset($redirects[Redirects::normalisePath($uri)]);
    }

    private static function isPagePath(string $uri): bool
    {
        if ($uri === '') {
            return false;
        }
        $path = Redirects::normalisePath($uri);
        return !str_contains($path, '.php') && (!str_starts_with($path, '/wp-') || str_starts_with($path, '/wp-sitemap'));
    }

    /** @return string[] */
    private static function queryKeys(string $uri): array
    {
        $query = explode('?', $uri, 2)[1] ?? '';
        $pairs = array_filter(explode('&', $query), static fn (string $p): bool => $p !== '');
        return array_map(static fn (string $p): string => explode('=', $p, 2)[0], array_values($pairs));
    }

    /** @param array<string,mixed> $server */
    private static function isOwnOrigin(array $server): bool
    {
        $origin = (string) ($server['HTTP_ORIGIN'] ?? '');
        return $origin === '' || $origin === 'https://' . (string) ($server['HTTP_HOST'] ?? '');
    }
}
