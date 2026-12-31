<?php

namespace MoneyfrogCore;

/**
 * Sends plain http page views to https. WordPress already does this for wp-login and wp-admin,
 * but its canonical redirect ignores the scheme on public pages.
 */
final class HttpsRedirect
{
    public static function register(): void
    {
        // Before RedirectHooks and WordPress's own canonical redirect.
        add_action('template_redirect', [self::class, 'maybeRedirect'], -10);
    }

    public static function maybeRedirect(): void
    {
        $url = self::target(
            home_url(),
            (string) ($_SERVER['REQUEST_URI'] ?? ''),
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            is_ssl(),
            (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')
        );
        if ($url !== null) {
            wp_safe_redirect($url, 301);
            exit;
        }
    }

    /**
     * The https address for this request, or null when nothing needs to change.
     * A proxy that already served the visitor over https is trusted, so there can be no loop.
     */
    public static function target(string $home, string $uri, string $method, bool $isSsl, string $forwardedProto): ?string
    {
        $visitorProto = strtolower(trim(explode(',', $forwardedProto, 2)[0]));
        if ($isSsl || $visitorProto === 'https' || $uri === '' || !str_starts_with($home, 'https://')
            || !Redirects::isRedirectableMethod($method)) {
            return null;
        }
        return rtrim($home, '/') . '/' . ltrim($uri, '/');
    }
}
