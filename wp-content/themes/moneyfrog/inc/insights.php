<?php
/**
 * Insights layout helpers (home page and article reader, 11 Dec revision): topic labels,
 * the Latest Insights filter (?topic= and ?q=), printed-cover text and reader picks.
 */

use MoneyfrogCore\Config;
use MoneyfrogCore\Content;
use MoneyfrogCore\LatestMix;

if (!defined('ABSPATH')) {
    exit;
}

/** Latest Insights filter chips after "All", in the approved order (category slugs). */
const MF_LATEST_FILTERS = [
    'market-outlook', 'mutual-funds', 'gift-city', 'fixed-income', 'aif', 'pms',
    'equity', 'insurance', 'tax', 'retirement', 'guides',
];
/** Market Outlooks are listed only under their own topic and in the unfiltered ("All") list. */
const MF_OUTLOOK_SLUG = 'market-outlook';
/** The unfiltered Latest list takes one of each kind in turn, in this order. */
const MF_LATEST_MIX_ORDER = ['article', 'outlook', 'guide'];
/** Transient holding the post ids per kind for that mix. */
const MF_LATEST_MIX_CACHE = 'mf_latest_mix_v1';
/** Longest search phrase accepted from ?q=. */
const MF_LATEST_QUERY_MAX = 80;
/** Card cover colourways, used in turn across a row. */
const MF_COVER_TONES = ['moss', 'sand', 'teal'];

/** Display name of a topic: the approved home label (e.g. "Tax Planning"), else the configured or given name. */
function mf_topic_label(string $slug, string $fallback = ''): string
{
    if (isset(Config::INTERESTS[$slug])) {
        return Config::INTERESTS[$slug]['name'];
    }
    return Config::TOPICS[$slug] ?? ($fallback !== '' ? $fallback : 'Insights');
}

/**
 * What kind of read a post is, by topic: its label, the card call to action and the
 * reader's sidebar wording.
 *
 * @return array{kind:string, cta:string, toc:string, more:string}
 */
function mf_reader_kind(string $topicSlug): array
{
    if ($topicSlug === 'market-outlook') {
        return ['kind' => 'Market Outlook', 'cta' => 'Read outlook', 'toc' => 'In this edition', 'more' => 'Other editions'];
    }
    if ($topicSlug === 'guides') {
        return ['kind' => 'Investment Guide', 'cta' => 'Read guide', 'toc' => 'In this guide', 'more' => 'More guides'];
    }
    return ['kind' => 'Financial Article', 'cta' => 'Read article', 'toc' => 'In this article', 'more' => 'Related articles'];
}

/**
 * Big words on a printed cover: the edition month for a Market Outlook ("April 2025"),
 * else a short phrase from the title ("Investment Guide" for a "Guide – …" title).
 */
function mf_cover_text(WP_Post $post, string $topicSlug, string $label): string
{
    $title = html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($topicSlug === 'market-outlook') {
        if (preg_match('/[–—-]\s*([^–—-]*\d{4})\s*$/u', $title, $m)) {
            return trim($m[1]);
        }
        return get_the_date('F Y', $post);
    }
    $phrase = Content::coverPhrase($title, $label);
    return strcasecmp($phrase, 'Guide') === 0 ? 'Investment Guide' : $phrase;
}

/** Cover colourway for the card at this position in its row. */
function mf_cover_tone(int $index): string
{
    return MF_COVER_TONES[$index % count(MF_COVER_TONES)];
}

/** One query-string value as a plain string ('' when missing or not a string). */
function mf_get_string(string $key): string
{
    $raw = $_GET[$key] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only listing filter.
    return is_string($raw) ? wp_unslash($raw) : '';
}

/**
 * The Latest Insights filter requested in the URL: a known topic slug and a search phrase.
 *
 * @return array{topic:string, q:string}
 */
function mf_latest_filter(): array
{
    $topic = sanitize_key(mf_get_string('topic'));
    $q     = trim(sanitize_text_field(mf_get_string('q')));
    return [
        'topic' => in_array($topic, MF_LATEST_FILTERS, true) ? $topic : '',
        'q'     => mb_substr($q, 0, MF_LATEST_QUERY_MAX),
    ];
}

/** True when the visitor narrowed the Latest list (a topic or a search). */
function mf_latest_is_filtered(array $filter): bool
{
    return $filter['topic'] !== '' || $filter['q'] !== '';
}

/** Term id of the Market Outlook category (0 when it does not exist). */
function mf_outlook_cat_id(): int
{
    $term = get_category_by_slug(MF_OUTLOOK_SLUG);
    return $term instanceof WP_Term ? (int) $term->term_id : 0;
}

/**
 * Every published post id, newest first, split by kind: Market Outlooks, Investment Guides and
 * financial articles (everything else). Cached until a post changes.
 *
 * @return array{article:int[], outlook:int[], guide:int[]}
 */
function mf_latest_kind_ids(): array
{
    $cached = get_transient(MF_LATEST_MIX_CACHE);
    if (is_array($cached) && isset($cached['article'], $cached['outlook'], $cached['guide'])) {
        return $cached;
    }
    $base = [
        'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1,
        'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true, 'no_found_rows' => true,
        'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ];
    $outlook = mf_outlook_cat_id();
    $guide   = get_category_by_slug('guides');
    $guide   = $guide instanceof WP_Term ? (int) $guide->term_id : 0;
    $special = array_values(array_filter([$outlook, $guide]));
    $kinds   = [
        'article' => array_map('intval', get_posts($base + ($special !== [] ? ['category__not_in' => $special] : []))),
        'outlook' => $outlook > 0 ? array_map('intval', get_posts($base + ['cat' => $outlook])) : [],
        'guide'   => $guide > 0 ? array_map('intval', get_posts($base + ['cat' => $guide])) : [],
    ];
    set_transient(MF_LATEST_MIX_CACHE, $kinds, DAY_IN_SECONDS);
    return $kinds;
}

/**
 * Order of the unfiltered ("All") Latest list: an article, an outlook, a guide, in turn, each
 * newest first, so one kind never fills the grid. When a kind runs out the others carry on.
 * Posts shown higher up the page ($exclude) are left out.
 *
 * @return int[]
 */
function mf_latest_mix_ids(array $exclude): array
{
    return LatestMix::interleave(mf_latest_kind_ids(), MF_LATEST_MIX_ORDER, $exclude);
}

/** A post being saved, published, trashed or deleted changes the "All" order. */
$mf_flush_latest_mix = static function (): void {
    delete_transient(MF_LATEST_MIX_CACHE);
};
add_action('save_post_post', $mf_flush_latest_mix);
add_action('transition_post_status', $mf_flush_latest_mix);
add_action('deleted_post', $mf_flush_latest_mix);
add_action('set_object_terms', $mf_flush_latest_mix);

/**
 * WP_Query args for Latest Insights. Unfiltered ("All") it mixes articles, outlooks and guides
 * (mf_latest_mix_ids) and skips the posts already shown above. A topic other than Market Outlook
 * never lists Market Outlooks; a topic with no articles filed yet falls back to a search for its
 * phrase, so a chip never dead-ends.
 */
function mf_latest_args(array $filter, array $exclude, int $paged): array
{
    $args = [
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'posts_per_page'      => MF_HOME_LATEST_PER_PAGE,
        'paged'               => max(1, $paged),
        'orderby'             => 'date',
        'order'               => 'DESC',
    ];
    if (!mf_latest_is_filtered($filter)) {
        $mix              = mf_latest_mix_ids($exclude);
        $args['post__in'] = $mix !== [] ? $mix : [0];
        $args['orderby']  = 'post__in';
        return $args;
    }
    $search = $filter['q'];
    if ($filter['topic'] !== '') {
        $term = get_category_by_slug($filter['topic']);
        if ($term instanceof WP_Term && (int) $term->count > 0) {
            $args['cat'] = (int) $term->term_id;
        } else {
            $phrase = Config::INTERESTS[$filter['topic']]['search'] ?? mf_topic_label($filter['topic']);
            $search = trim($search . ' ' . $phrase);
        }
        $outlook = mf_outlook_cat_id();
        if ($filter['topic'] !== MF_OUTLOOK_SLUG && $outlook > 0) {
            $args['category__not_in'] = [$outlook];
        }
    }
    if ($search !== '') {
        $args['s'] = $search;
    }
    return $args;
}

/** URL of a page of Latest Insights with the filter kept (anchor added by the caller). */
function mf_latest_url(array $filter, int $page = 1): string
{
    $base = $page > 1 ? home_url('/page/' . $page . '/') : home_url('/');
    return add_query_arg(array_map('rawurlencode', array_filter($filter, static fn (string $v): bool => $v !== '')), $base);
}

/**
 * "Discover other perspectives" under an article: up to three reads from other topics,
 * taken from the home picks (tax article, guide, newest outlook), then Moneyfrog School.
 *
 * @return WP_Post[]
 */
function mf_cross_posts(WP_Post $post, ?WP_Term $topic): array
{
    $outlook = mf_query_posts(['category_name' => 'market-outlook', 'posts_per_page' => 1]);
    $pool    = array_merge(array_column(mf_home_featured($outlook[0] ?? null), 'post'), mf_home_guides());
    $picked  = [];
    $seen    = [$post->ID => true];
    foreach ($pool as $candidate) {
        $candidateTopic = mf_post_topic($candidate);
        if (isset($seen[$candidate->ID]) || ($topic && $candidateTopic && $candidateTopic->term_id === $topic->term_id)) {
            continue;
        }
        $seen[$candidate->ID] = true;
        $picked[] = $candidate;
        if (count($picked) === 3) {
            break;
        }
    }
    return $picked;
}

/** Search engines should index the plain home page, not every filtered or searched copy of it. */
add_filter('wp_robots', static function (array $robots): array {
    if ((is_front_page() || is_home()) && mf_latest_is_filtered(mf_latest_filter())) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
    }
    return $robots;
});
