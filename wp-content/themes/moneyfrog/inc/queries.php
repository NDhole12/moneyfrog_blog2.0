<?php
/**
 * Data assembly for the home, category and search templates. Templates stay thin:
 * everything that touches WP_Query or term lookups lives here, and posts are
 * primed in bulk (terms, meta, thumbnails) so cards never trigger per-post queries.
 */

use MoneyfrogCore\Byline;
use MoneyfrogCore\Config;
use MoneyfrogCore\Content;

if (!defined('ABSPATH')) {
    exit;
}

const MF_CATEGORY_PER_PAGE = 10;
const MF_HOME_LATEST_PER_PAGE = 8;
/** A post carrying this tag is preferred for its Featured Articles card on the home page. */
const MF_HOME_FEATURED_TAG = 'editors-pick';
/** Tags that drive layout (picks, popular, pinned) and so are not shown as sub-topics. */
const MF_UTILITY_TAGS = ['popular', 'editors-pick', 'start-here'];

/** Run a non-paginated post query and return the posts, primed for card rendering. */
function mf_query_posts(array $args): array
{
    $query = new WP_Query($args + [
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    mf_prime_posts($query->posts);
    return $query->posts;
}

/** Warm the term, meta and thumbnail caches for a set of posts in a handful of queries. */
function mf_prime_posts(array $posts): void
{
    $ids = array_values(array_unique(array_map(static fn (WP_Post $p): int => $p->ID, $posts)));
    if ($ids === []) {
        return;
    }
    update_object_term_cache($ids, 'post');
    update_postmeta_cache($ids);
    $thumbs = [];
    foreach ($ids as $id) {
        $thumb = (int) get_post_meta($id, '_thumbnail_id', true);
        if ($thumb > 0) {
            $thumbs[] = $thumb;
        }
    }
    if ($thumbs !== []) {
        _prime_post_caches($thumbs, false, true);
    }
}

/**
 * Image for a card, og:image and the like: the featured image, else the first in-content
 * <img> that lives in this site's uploads folder (resolved to its attachment), else 0.
 * The in-content lookup is cached in post meta `_mf_first_img` (0 = looked, none found).
 */
function mf_card_image_id(int $postId): int
{
    return \MoneyfrogCore\CardImage::idFor($postId);
}

/** Attachment ID of the first <img> in the HTML whose src is in this site's uploads folder; 0 when none. */
function mf_first_content_image_id(string $html): int
{
    return \MoneyfrogCore\CardImage::firstContentImageId($html);
}

add_action('save_post', static function (int $postId): void {
    delete_post_meta($postId, '_mf_first_img');
});

/** The topic category of a post: the first assigned category that is one of the seven topics. */
function mf_post_topic(WP_Post $post): ?WP_Term
{
    $cats = get_the_category($post->ID);
    foreach ($cats as $cat) {
        if (isset(Config::TOPICS[$cat->slug])) {
            return $cat;
        }
    }
    return $cats[0] ?? null;
}

/** Everything a card needs, as plain values (escape at output). */
function mf_card_data(WP_Post $post, string $size = 'mf-card'): array
{
    $topic = mf_post_topic($post);
    $by    = Byline::forPost($post->ID);
    $text  = $post->post_excerpt !== '' ? $post->post_excerpt : wp_strip_all_tags(strip_shortcodes($post->post_content));
    $imageId = mf_card_image_id($post->ID);
    $thumb   = $imageId > 0 ? (string) wp_get_attachment_image($imageId, $size, false, ['loading' => 'lazy', 'decoding' => 'async', 'alt' => '']) : '';

    return [
        'id'         => $post->ID,
        'title'      => get_the_title($post),
        'url'        => get_permalink($post),
        'topic'      => $topic ? $topic->name : 'Insights',
        'topic_slug' => $topic ? $topic->slug : '',
        'byline'     => $by ? $by->name : null,
        'date_iso'   => get_the_date('c', $post),
        'date'       => get_the_date('j M Y', $post),
        'month'      => get_the_date('M Y', $post),
        'read'       => Content::readingTime($post->post_content),
        'excerpt'    => wp_trim_words($text, 24, '…'),
        'thumb'      => $thumb,
        'variant'    => $post->ID % 2 === 0 ? 'cream' : 'night',
    ];
}

/** True when a card for this post would have a description (an excerpt, or text in the body). */
function mf_post_has_text(WP_Post $post): bool
{
    $text = $post->post_excerpt !== '' ? $post->post_excerpt : wp_strip_all_tags(strip_shortcodes($post->post_content));
    return trim($text) !== '';
}

/**
 * Post for a Featured Articles card: the newest match carrying the featured tag, else the
 * newest match that has text for the card's description (an image-only post is passed over
 * while a recent one with text exists).
 */
function mf_home_pick(array $args): ?WP_Post
{
    $tagged = mf_query_posts($args + ['tag' => MF_HOME_FEATURED_TAG, 'posts_per_page' => 1]);
    if ($tagged !== []) {
        return $tagged[0];
    }
    $recent = mf_query_posts($args + ['posts_per_page' => 6]);
    foreach ($recent as $post) {
        if (mf_post_has_text($post)) {
            return $post;
        }
    }
    return $recent[0] ?? null;
}

/**
 * Home "Featured Articles": one card each for a Tax Planning article, an investment guide and
 * a Market Outlook, in that order. A kind with no article yet is left out.
 *
 * @return array<int, array{post:WP_Post, label:string, cta:string}>
 */
function mf_home_featured(?WP_Post $outlook): array
{
    static $picks = null;
    $picks ??= [
        'tax'    => mf_home_pick(['category_name' => 'tax']),
        'guides' => mf_home_pick(['category_name' => 'guides']),
    ];
    $candidates = [
        ['post' => $picks['tax'], 'label' => 'Tax Planning', 'cta' => 'Read article'],
        ['post' => $picks['guides'], 'label' => 'Guides', 'cta' => 'Read guide'],
        ['post' => $outlook, 'label' => 'Market Outlook', 'cta' => 'Read outlook'],
    ];
    return array_values(array_filter($candidates, static fn (array $c): bool => $c['post'] instanceof WP_Post));
}

/**
 * Home page data. featured = a tax article, a guide and the newest Market Outlook;
 * outlook = the next four outlooks; latest = paged query (filtered by ?topic= / ?q=, else
 * excluding all of those); guides = start-here posts by mf_order (fallback oldest five Guides).
 *
 * @return array{featured:array<int, array{post:WP_Post, label:string, cta:string}>, outlook:WP_Post[], latest:WP_Query, guides:WP_Post[], filter:array{topic:string, q:string}}
 */
function mf_home_sections(): array
{
    $paged    = max(1, (int) get_query_var('paged'));
    $filter   = mf_latest_filter();
    $outlooks = mf_query_posts(['category_name' => 'market-outlook', 'posts_per_page' => 5]);
    $featured = mf_home_featured($outlooks[0] ?? null);
    $outlook  = array_slice($outlooks, 1, 4);

    $shown = array_map(
        static fn (WP_Post $p): int => $p->ID,
        array_merge(array_column($featured, 'post'), $outlook)
    );
    $latest = new WP_Query(mf_latest_args($filter, $shown, $paged));
    mf_prime_posts($latest->posts);

    return [
        'featured' => $featured,
        'outlook'  => $outlook,
        'latest'   => $latest,
        'guides'   => $paged === 1 ? mf_home_guides() : [],
        'filter'   => $filter,
    ];
}

/**
 * Home "Explore your financial interests" book tiles. Each opens Latest Insights filtered to
 * its topic (in place with JavaScript, as a plain link without); a topic with no articles
 * yet shows a search for its phrase instead, so it never dead-ends.
 *
 * @return array<int, array{slug:string, name:string, url:string, image:string}>
 */
function mf_home_books(): array
{
    $tiles = [];
    foreach (Config::INTERESTS as $slug => $interest) {
        $tiles[] = [
            'slug'  => $slug,
            'name'  => $interest['name'],
            'url'   => mf_latest_url(['topic' => $slug, 'q' => '']) . '#latest',
            'image' => get_template_directory_uri() . '/assets/img/home/book-' . $slug . '.webp',
        ];
    }
    return $tiles;
}

/** @return WP_Post[] */
function mf_home_guides(): array
{
    $tagged = mf_query_posts(['tag' => 'start-here', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'ASC']);
    if ($tagged === []) {
        return mf_query_posts(['category_name' => 'guides', 'posts_per_page' => 5, 'orderby' => 'date', 'order' => 'ASC']);
    }
    $rank = static function (WP_Post $p): int {
        $order = get_post_meta($p->ID, 'mf_order', true);
        return $order === '' ? PHP_INT_MAX : (int) $order;
    };
    usort($tagged, static fn (WP_Post $a, WP_Post $b): int => $rank($a) <=> $rank($b));
    return array_slice($tagged, 0, 5);
}

/** One-line description for a topic: its own term description, else the configured blurb. */
function mf_topic_blurb(WP_Term|string $topic): string
{
    $slug = $topic instanceof WP_Term ? $topic->slug : $topic;
    if ($topic instanceof WP_Term && trim($topic->description) !== '') {
        return trim(wp_strip_all_tags($topic->description));
    }
    return Config::TOPIC_BLURBS[$slug] ?? '';
}

/** Page on moneyfrog.in that matches a topic, for the category header CTA (null when none). */
function mf_topic_site_page(string $slug): ?string
{
    $pages = ['mutual-funds' => '/mutual-funds', 'tax' => '/tax', 'insurance' => '/insurance'];
    return isset($pages[$slug]) ? mf_site_url($pages[$slug]) : null;
}

/** Popular in a topic: newest three tagged `popular`, else the newest three in the topic. */
function mf_popular_posts(WP_Term $topic): array
{
    $popular = mf_query_posts(['cat' => $topic->term_id, 'tag' => 'popular', 'posts_per_page' => 3]);
    return $popular !== [] ? $popular : mf_query_posts(['cat' => $topic->term_id, 'posts_per_page' => 3]);
}

/** Pinned "start here" post of a topic: newest post tagged start-here in it. */
function mf_pinned_post(WP_Term $topic): ?WP_Post
{
    static $cache = [];
    if (!array_key_exists($topic->term_id, $cache)) {
        $found = mf_query_posts(['cat' => $topic->term_id, 'tag' => 'start-here', 'posts_per_page' => 1]);
        $cache[$topic->term_id] = $found[0] ?? null;
    }
    return $cache[$topic->term_id];
}

/** Sub-topic pills need at least this many posts in the topic. */
const MF_SUBTOPIC_MIN_POSTS = 3;

/**
 * Sub-topic pills: up to $limit non-utility tags used by at least MF_SUBTOPIC_MIN_POSTS posts
 * of THIS topic, ranked by in-topic use (not the global tag count; ties by slug). A tag that
 * is the topic itself ("mutual-funds" on Mutual Funds) is skipped. Fewer than two pills
 * means no row at all, so an empty array is returned.
 */
function mf_subtopics(WP_Term $topic, int $limit = 8): array
{
    $ids = get_posts([
        'cat' => $topic->term_id, 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true,
        'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ]);
    if ($ids === []) {
        return [];
    }
    $rows = wp_get_object_terms($ids, 'post_tag', ['fields' => 'all_with_object_id']);
    if (is_wp_error($rows)) {
        return [];
    }
    $self  = [$topic->slug, sanitize_title($topic->name)];
    $uses  = [];
    $terms = [];
    foreach ($rows as $t) {
        if (in_array($t->slug, MF_UTILITY_TAGS, true) || in_array($t->slug, $self, true)) {
            continue;
        }
        $uses[$t->term_id]  = ($uses[$t->term_id] ?? 0) + 1;
        $terms[$t->term_id] = $t;
    }
    $terms = array_filter($terms, static fn (WP_Term $t): bool => $uses[$t->term_id] >= MF_SUBTOPIC_MIN_POSTS);
    uasort($terms, static fn (WP_Term $x, WP_Term $y): int => [$uses[$y->term_id], $x->slug] <=> [$uses[$x->term_id], $y->slug]);
    $terms = array_slice(array_values($terms), 0, $limit);
    return count($terms) >= 2 ? $terms : [];
}

/** Sort direction requested on a category page: only `asc` is honoured, anything else is newest first. */
function mf_sort_order(): string
{
    $raw = isset($_GET['order']) ? sanitize_key(wp_unslash((string) $_GET['order'])) : '';
    return $raw === 'asc' ? 'asc' : 'desc';
}

/**
 * Per-request filters read from the URL. `?tag=` is lifted out of WordPress's own query
 * vars (in the `request` filter) so it cannot change the queried object of a category page.
 */
function mf_request_state(?array $set = null): array
{
    static $state = ['tag' => ''];
    if ($set !== null) {
        $state = $set + $state;
    }
    return $state;
}

add_filter('request', static function (array $vars): array {
    if (!empty($vars['category_name']) && isset($vars['tag'])) {
        mf_request_state(['tag' => sanitize_title((string) $vars['tag'])]);
        unset($vars['tag']);
    }
    return $vars;
});

add_action('pre_get_posts', static function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    if ($query->is_home()) {
        // The home template runs its own queries; keep the main one tiny but never the
        // limiting factor for how many /page/N/ URLs exist.
        $query->set('posts_per_page', 1);
        return;
    }
    if ($query->is_search()) {
        $query->set('post_type', 'post');
        $query->set('posts_per_page', MF_CATEGORY_PER_PAGE);
        return;
    }
    // Market Outlooks belong to their own topic only: no other topic or tag page lists them.
    $outlook = mf_outlook_cat_id();
    $isOutlookTopic = $query->is_category() && basename((string) $query->get('category_name')) === MF_OUTLOOK_SLUG;
    if (($query->is_category() || $query->is_tag()) && !$isOutlookTopic && $outlook > 0) {
        $query->set('category__not_in', [$outlook]);
    }
    if (!$query->is_category()) {
        return;
    }
    $query->set('posts_per_page', MF_CATEGORY_PER_PAGE);
    $query->set('orderby', 'date');
    $query->set('order', mf_sort_order() === 'asc' ? 'ASC' : 'DESC');

    $tag = mf_request_state()['tag'];
    if ($tag !== '') {
        $query->set('tax_query', [['taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => [$tag]]]);
        return;
    }
    $topic = get_category_by_slug(basename((string) $query->get('category_name')));
    $pinned = $topic instanceof WP_Term ? mf_pinned_post($topic) : null;
    if ($pinned) {
        $query->set('post__not_in', [$pinned->ID]);
    }
});
