<?php
/**
 * Insights card (home and article reader): printed cover, topic, title, excerpt, byline, call to action.
 * Args: ['post' => WP_Post, 'index' => int (position in the row, picks the cover colour),
 *        'label' => string (replaces the topic name), 'cta' => string (replaces the kind's own)].
 * The title link is stretched over the whole card, so screen readers hear a single target.
 */

if (!defined('ABSPATH')) {
    exit;
}

$post = $args['post'] ?? null;
if (!$post instanceof WP_Post) {
    return;
}
$c     = mf_card_data($post);
$label = trim((string) ($args['label'] ?? '')) ?: mf_topic_label($c['topic_slug'], $c['topic']);
$kind  = mf_reader_kind($c['topic_slug']);
$cta   = trim((string) ($args['cta'] ?? '')) ?: $kind['cta'];
$tone  = mf_cover_tone((int) ($args['index'] ?? $post->ID));
$meta  = array_filter([$c['byline'], $c['date'], $c['read'] . ' min read']);
?>
<article class="ins-card">
    <div class="ins-cover ins-cover--<?php echo esc_attr($tone); ?>" aria-hidden="true">
        <span class="ins-cover__label"><?php echo esc_html($label); ?></span>
        <span class="ins-cover__title"><?php echo esc_html(mf_cover_text($post, $c['topic_slug'], $label)); ?></span>
    </div>
    <div class="ins-card__body">
        <p class="ins-eyebrow"><?php echo esc_html($label); ?></p>
        <h3 class="ins-card__title"><a class="ins-card__link" href="<?php echo esc_url($c['url']); ?>"><?php echo esc_html($c['title']); ?></a></h3>
        <?php if ($c['excerpt'] !== '') : ?>
            <p class="ins-card__excerpt"><?php echo esc_html($c['excerpt']); ?></p>
        <?php endif; ?>
        <p class="ins-card__meta"><?php echo esc_html(implode(' · ', $meta)); ?></p>
        <span class="ins-card__cta" aria-hidden="true"><?php echo esc_html($cta); ?> <?php echo mf_icon('i-arrow'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></span>
    </div>
</article>
