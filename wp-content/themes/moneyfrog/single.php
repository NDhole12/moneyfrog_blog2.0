<?php
/**
 * Article reader (11 Dec 2026 mockup): reader bar, breadcrumb, header with byline and share,
 * article with a sticky sidebar (reading guide, continue exploring, explore Moneyfrog), then
 * disclaimer, tags, author, call to action, previous/next, and two rows of further reading.
 */

use MoneyfrogCore\Byline;
use MoneyfrogCore\Config;
use MoneyfrogCore\Content;

if (!defined('ABSPATH')) {
    exit;
}

get_header();
$arrow = mf_icon('i-arrow');
?>
<main id="main" class="rd">
<?php
while (have_posts()) :
    the_post();
    $post     = get_post();
    $c        = mf_card_data($post, 'mf-hero');
    $topic    = mf_post_topic($post);
    $slug     = $topic ? $topic->slug : '';
    $label    = mf_topic_label($slug, $c['topic']);
    $kind     = mf_reader_kind($slug);
    $by       = Byline::forPost($post->ID);
    $role     = $by ? trim((string) get_term_meta($by->term_id, 'mf_role', true)) : '';
    $byUrl    = $by ? get_term_link($by) : '';
    $content  = apply_filters('the_content', get_the_content()); // heading ids come from ContentHooks, so the guide below matches.
    $content  = str_replace(']]>', ']]&gt;', $content);
    $toc      = Content::toc($content);
    $adj      = mf_adjacent_posts($post, $topic);
    $related  = mf_related_posts($post, $topic);
    $cross    = mf_cross_posts($post, $topic);
    $tags     = mf_post_tag_links($post, $topic);
    $dek      = mf_post_standfirst($post);
    $topicUrl = $topic ? get_term_link($topic) : '';
    $topicUrl = is_wp_error($topicUrl) ? '' : $topicUrl;
    $alt      = has_post_thumbnail($post) ? trim((string) get_post_meta(get_post_thumbnail_id($post), '_wp_attachment_image_alt', true)) : '';
    $when     = array_filter([$role, $c['date'], $c['read'] . ' min read']);
    ?>
    <div class="read-progress" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" hidden><span class="read-progress__bar"></span></div>

    <nav class="rd-bar" aria-label="Insights">
        <div class="wrap rd-bar__row">
            <a class="rd-bar__home" href="<?php echo esc_url(home_url('/')); ?>">Moneyfrog Insights</a>
            <a href="<?php echo esc_url(home_url('/')); ?>">&larr; Back to Insights</a>
            <a href="<?php echo esc_url(home_url('/#latest')); ?>">Articles</a>
            <a href="<?php echo esc_url(home_url('/#outlooks')); ?>">Market Outlooks</a>
            <a href="<?php echo esc_url(home_url('/#school')); ?>">Investment Guides</a>
            <form class="rd-bar__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>#latest">
                <label class="sr-only" for="rd-q">Search articles</label>
                <input id="rd-q" type="search" name="q" placeholder="Search articles…" maxlength="<?php echo esc_attr((string) MF_LATEST_QUERY_MAX); ?>">
            </form>
        </div>
    </nav>

    <div class="wrap rd-wrap">
        <nav class="rd-crumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Insights</a>
            <?php if ($topicUrl !== '') : ?>
                <span aria-hidden="true">/</span>
                <a href="<?php echo esc_url($topicUrl); ?>"><?php echo esc_html($label); ?></a>
            <?php endif; ?>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?php echo esc_html($kind['kind']); ?></span>
        </nav>

        <header class="rd-head">
            <p class="ins-eyebrow"><?php echo esc_html($kind['kind'] . ' · ' . get_the_date('F Y', $post)); ?></p>
            <h1 class="rd-head__title"><?php echo esc_html($c['title']); ?></h1>
            <?php if ($dek !== '') : ?><p class="rd-head__intro"><?php echo esc_html($dek); ?></p><?php endif; ?>
            <div class="rd-byline">
                <?php if ($by) : ?>
                    <?php echo mf_byline_avatar($by); // phpcs:ignore WordPress.Security.EscapeOutput -- core <img> or escaped initials. ?>
                <?php endif; ?>
                <div class="rd-byline__text">
                    <?php if ($by) : ?>
                        <strong><?php if (!is_wp_error($byUrl)) : ?><a href="<?php echo esc_url($byUrl); ?>"><?php echo esc_html($by->name); ?></a><?php else : echo esc_html($by->name); endif; ?></strong>
                    <?php endif; ?>
                    <span><?php echo esc_html(implode(' · ', $when)); ?></span>
                </div>
                <?php get_template_part('template-parts/share', null, ['url' => $c['url'], 'title' => $c['title']]); ?>
            </div>
        </header>

        <div class="rd-grid">
            <div class="rd-main">
                <article <?php post_class('post'); ?>>
                    <?php if (has_post_thumbnail($post)) : ?>
                        <div class="rd-hero">
                            <?php echo get_the_post_thumbnail($post, 'mf-hero', ['alt' => $alt !== '' ? $alt : $c['title'], 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async']); // phpcs:ignore WordPress.Security.EscapeOutput -- core-generated <img>. ?>
                        </div>
                    <?php elseif (mf_card_image_id($post->ID) === 0) : // an article that opens with its own image needs no printed cover above it ?>
                        <div class="ins-cover ins-cover--teal rd-cover" aria-hidden="true">
                            <span class="ins-cover__label"><?php echo esc_html($kind['kind']); ?></span>
                            <span class="ins-cover__title"><?php echo esc_html(mf_cover_text($post, $slug, $label)); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="entry-content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content filters (sanitised on import, ids added). ?></div>
                </article>

                <div class="rd-end">
                    <div class="rd-disclaimer">
                        <p class="rd-disclaimer__title">Disclaimer</p>
                        <?php get_template_part('template-parts/disclaimer'); ?>
                    </div>

                    <ul class="rd-tags" aria-label="Topics">
                        <?php if ($topicUrl !== '') : ?>
                            <li><a href="<?php echo esc_url($topicUrl); ?>"><?php echo esc_html($label); ?></a></li>
                        <?php endif; ?>
                        <?php foreach ($tags as $tag) : ?>
                            <li><a href="<?php echo esc_url($tag['url']); ?>"><?php echo esc_html($tag['name']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="<?php echo esc_url(home_url('/#categories')); ?>">Explore all topics</a></li>
                    </ul>

                    <?php
                    if ($by) {
                        get_template_part('template-parts/author-box', null, ['byline' => $by]);
                    }
                    ?>

                    <aside class="rd-cta" aria-label="Connect with Moneyfrog">
                        <strong>Want to understand your investment options?</strong>
                        <a class="ins-btn ins-btn--gold" <?php echo mf_enquiry_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_enquiry_attrs(). ?>>Connect with Moneyfrog <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
                    </aside>

                    <nav class="rd-prevnext" aria-label="Previous and next in <?php echo esc_attr($label); ?>">
                        <?php foreach (['prev' => ['← Previous in category', 'No older article in ' . $label . '.'], 'next' => ['Next in category →', 'This is the newest article in ' . $label . '.']] as $dir => [$cue, $none]) : ?>
                            <?php if ($adj[$dir]) : ?>
                                <a href="<?php echo esc_url(get_permalink($adj[$dir])); ?>" rel="<?php echo esc_attr($dir); ?>"><small><?php echo esc_html($cue); ?></small><?php echo esc_html(get_the_title($adj[$dir])); ?></a>
                            <?php else : ?>
                                <span class="is-empty"><small><?php echo esc_html($dir === 'prev' ? 'Previous' : 'Next'); ?></small><?php echo esc_html($none); ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>

            <aside class="rd-side" aria-label="More to read">
                <?php if ($toc !== []) : ?>
                    <nav class="rd-box" aria-label="<?php echo esc_attr($kind['toc']); ?>">
                        <p class="ins-eyebrow">Reading guide</p>
                        <p class="rd-box__title"><?php echo esc_html($kind['toc']); ?></p>
                        <?php foreach ($toc as $item) : ?>
                            <a href="#<?php echo esc_attr($item['id']); ?>"><?php echo esc_html($item['text']); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <?php if ($related !== []) : ?>
                    <div class="rd-box">
                        <p class="ins-eyebrow">Continue exploring</p>
                        <p class="rd-box__title"><?php echo esc_html($kind['more']); ?></p>
                        <?php foreach ($related as $rel) : ?>
                            <a href="<?php echo esc_url(get_permalink($rel)); ?>"><?php echo esc_html(get_the_title($rel)); ?></a>
                        <?php endforeach; ?>
                        <?php if ($topicUrl !== '') : ?>
                            <a href="<?php echo esc_url($topicUrl); ?>">View all <?php echo esc_html($label); ?> &rarr;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="rd-box">
                    <p class="ins-eyebrow">Explore Moneyfrog</p>
                    <p class="rd-box__title">Build your knowledge</p>
                    <a href="<?php echo esc_url(home_url('/#categories')); ?>">Financial categories &rarr;</a>
                    <a href="<?php echo esc_url(home_url('/#school')); ?>">Moneyfrog School &rarr;</a>
                    <a href="<?php echo esc_url(home_url('/category/market-outlook/')); ?>">Market Outlook archive &rarr;</a>
                    <a href="<?php echo esc_url(Config::SITE_URL . '/'); ?>">Financial tools &amp; offerings &#8599;</a>
                </div>
            </aside>
        </div>
    </div>

    <?php if ($related !== [] || $cross !== []) : ?>
    <section class="rd-related">
        <div class="wrap">
            <?php if ($related !== []) : ?>
                <div class="ins-head">
                    <p class="ins-eyebrow">Keep reading</p>
                    <h2 class="ins-h2 ins-h2--serif">More from <?php echo esc_html($label); ?></h2>
                </div>
                <div class="ins-grid ins-grid--3">
                    <?php foreach ($related as $i => $rel) : ?>
                        <?php get_template_part('template-parts/ins-card', null, ['post' => $rel, 'index' => $i]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($cross !== []) : ?>
                <div class="ins-head">
                    <p class="ins-eyebrow">Explore something new</p>
                    <h2 class="ins-h2 ins-h2--serif">Discover other perspectives</h2>
                </div>
                <div class="ins-grid ins-grid--3">
                    <?php foreach ($cross as $i => $rel) : ?>
                        <?php get_template_part('template-parts/ins-card', null, ['post' => $rel, 'index' => $i]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <a class="ins-btn" href="<?php echo esc_url(home_url('/')); ?>">&larr; Back to Insights</a>
        </div>
    </section>
    <?php else : // every article, outlook and guide ends with a way back to Insights ?>
        <?php get_template_part('template-parts/back-to-insights'); ?>
    <?php endif; ?>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
