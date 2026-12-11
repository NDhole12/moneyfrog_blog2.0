<?php
/**
 * Market Outlook edition as a printed magazine cover (home "Market Outlook" section).
 * Args: ['post' => WP_Post, 'index' => int (position in the row, picks the cover colour)].
 */

if (!defined('ABSPATH')) {
    exit;
}

$post = $args['post'] ?? null;
if (!$post instanceof WP_Post) {
    return;
}
$tones = ['sand', 'moss', 'sage'];
$tone  = $tones[(int) ($args['index'] ?? 0) % count($tones)];
?>
<article class="ins-edition">
    <div class="ins-edition__cover ins-edition__cover--<?php echo esc_attr($tone); ?>" aria-hidden="true">
        <span class="ins-edition__mast">Moneyfrog · Market Outlook</span>
        <svg class="ins-edition__chart" viewBox="0 0 150 60" focusable="false"><path d="M0 15H150M0 35H150M0 55H150" stroke="currentColor" opacity=".2"/><path d="M2 52L25 34 49 42 70 19 95 30 125 8 148 15" fill="none" stroke="currentColor" stroke-width="2"/></svg>
        <span class="ins-edition__month"><?php echo esc_html(mf_cover_text($post, 'market-outlook', 'Market Outlook')); ?></span>
    </div>
    <h3 class="ins-edition__title"><a class="ins-edition__link" href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html(get_the_title($post)); ?></a></h3>
    <span class="ins-edition__cta" aria-hidden="true">Read outlook <?php echo mf_icon('i-arrow'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></span>
</article>
