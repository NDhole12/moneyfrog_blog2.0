<?php
/**
 * Page cache settings, loaded by Surge before WordPress (WP_CACHE_CONFIG in wp-config.php).
 * The rules and their tests are in src/PageCache.php.
 */

defined('ABSPATH') || exit;

// A stored page is sent before moneyfrog-core.php can do this.
if (!headers_sent()) {
    header_remove('X-Powered-By');
}

require_once __DIR__ . '/src/Redirects.php';
require_once __DIR__ . '/src/PageCache.php';

return \MoneyfrogCore\PageCache::config($_SERVER, $_COOKIE, require __DIR__ . '/data/redirects.php');
