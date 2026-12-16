<?php
/**
 * Blog home (11 Dec 2026 revision, "Revised Blog Page Revisions.docx" + HTML mockup), in order:
 * 1 hero, 2 quick links, 3 categories, 4 featured articles, 5 latest insights (filter + search),
 * 6 Market Outlook, 7 Moneyfrog School, 8 suggest a topic, 9 app, 10 connect.
 * Pages 2+ (/page/N/) show only the latest list; "Load More Articles" reads them in place.
 */

use MoneyfrogCore\Config;

if (!defined('ABSPATH')) {
    exit;
}

$paged  = max(1, (int) get_query_var('paged'));
$s      = mf_home_sections();
$filter = $s['filter'];
$latest = $s['latest'];
$pages  = (int) $latest->max_num_pages;
$img    = get_template_directory_uri() . '/assets/img/home/';
$arrow  = mf_icon('i-arrow');
$chips  = array_merge(['' => 'All'], array_combine(MF_LATEST_FILTERS, array_map('mf_topic_label', MF_LATEST_FILTERS)));
get_header();
?>
<main id="main" class="ins">
<?php if ($paged === 1) : ?>
    <section class="ins-hero">
        <div class="wrap ins-hero__grid">
            <div class="ins-hero__copy">
                <p class="ins-eyebrow">Moneyfrog Insights</p>
                <h1 class="ins-hero__title">Financial Blogs, Market Outlooks &amp; Investment Guides</h1>
                <p class="ins-hero__lead">Discover investment articles, monthly market outlooks and educational guides covering mutual funds, equity, fixed income, insurance and more. Explore financial topics and build your knowledge with Moneyfrog.</p>
                <a class="ins-btn" href="#categories">Explore Insights <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
            </div>
            <img class="ins-hero__art" src="<?php echo esc_url($img . 'hero.webp'); ?>" alt="" width="1200" height="800" decoding="async" fetchpriority="high">
        </div>
    </section>

    <nav class="ins-strip" aria-label="Explore Insights">
        <div class="wrap ins-strip__grid">
            <?php
            $quick = [
                ['#latest', 'i-doc', 'Financial Articles', 'Explore financial topics and investment products.'],
                ['#outlooks', 'i-chart', 'Market Outlooks', 'Read monthly market perspectives and developments.'],
                ['#school', 'i-bulb', 'Investment Guides', 'Understand financial and investment fundamentals.'],
            ];
            foreach ($quick as [$href, $icon, $title, $text]) :
                ?>
                <a class="ins-strip__link" href="<?php echo esc_attr($href); ?>">
                    <span class="ins-strip__icon"><?php echo mf_icon($icon); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></span>
                    <span class="ins-strip__text"><strong><?php echo esc_html($title); ?></strong><span><?php echo esc_html($text); ?></span></span>
                    <span class="ins-strip__go"><?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <section class="ins-section ins-categories" id="categories">
        <div class="wrap">
            <div class="ins-head">
                <p class="ins-eyebrow">Discover by category</p>
                <h2 class="ins-h2 ins-h2--serif">Explore your financial interests</h2>
                <p class="ins-lead">Find insights on key financial areas that matter to you.</p>
            </div>
            <div class="ins-books">
                <?php foreach (mf_home_books() as $book) : ?>
                    <a class="ins-book" href="<?php echo esc_url($book['url']); ?>" data-topic="<?php echo esc_attr($book['slug']); ?>">
                        <img src="<?php echo esc_url($book['image']); ?>" alt="<?php echo esc_attr($book['name'] . ': explore articles'); ?>" width="360" height="504" loading="lazy" decoding="async">
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if ($s['featured'] !== []) : ?>
    <section class="ins-section ins-featured">
        <div class="wrap">
            <div class="ins-head">
                <p class="ins-eyebrow">Handpicked for you</p>
                <h2 class="ins-h2">Featured Articles</h2>
                <p class="ins-lead">Selected financial perspectives and educational reads.</p>
            </div>
            <div class="ins-grid ins-grid--3">
                <?php foreach ($s['featured'] as $i => $f) : ?>
                    <?php get_template_part('template-parts/ins-card', null, ['post' => $f['post'], 'index' => $i, 'label' => $f['label'], 'cta' => $f['cta']]); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
<?php endif; ?>

    <section class="ins-section ins-latest" id="latest" data-home="<?php echo esc_url(home_url('/')); ?>">
        <div class="wrap">
            <div class="ins-head">
                <p class="ins-eyebrow">Fresh perspectives</p>
                <h2 class="ins-h2">Latest Insights</h2>
                <p class="ins-lead">Explore articles on markets, investing and personal finance.</p>
            </div>
            <div class="ins-tools">
                <nav class="ins-chips" aria-label="Filter articles by topic">
                    <?php foreach ($chips as $slug => $name) : ?>
                        <?php $on = $filter['topic'] === $slug; ?>
                        <a class="ins-chip<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url(mf_latest_url(['topic' => $slug, 'q' => $filter['q']]) . '#latest'); ?>" data-topic="<?php echo esc_attr($slug); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html($name); ?></a>
                    <?php endforeach; ?>
                </nav>
                <form class="ins-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>#latest">
                    <?php if ($filter['topic'] !== '') : ?><input type="hidden" name="topic" value="<?php echo esc_attr($filter['topic']); ?>"><?php endif; ?>
                    <label class="sr-only" for="ins-q">Search articles</label>
                    <input id="ins-q" type="search" name="q" placeholder="Search articles…" value="<?php echo esc_attr($filter['q']); ?>" maxlength="<?php echo esc_attr((string) MF_LATEST_QUERY_MAX); ?>" autocomplete="off">
                </form>
            </div>
            <div class="ins-results" data-latest-results>
                <?php if ($latest->have_posts()) : ?>
                    <div class="ins-grid ins-grid--4" data-latest-grid>
                        <?php foreach ($latest->posts as $i => $p) : ?>
                            <?php get_template_part('template-parts/ins-card', null, ['post' => $p, 'index' => $i]); ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($paged < $pages) : ?>
                        <div class="ins-more" data-latest-more>
                            <a class="ins-btn" href="<?php echo esc_url(mf_latest_url($filter, $paged + 1) . '#latest'); ?>">Load More Articles</a>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <p class="ins-empty">No matching articles. Try another topic or clear the search.</p>
                <?php endif; ?>
            </div>
            <p class="sr-only" aria-live="polite" data-latest-status></p>
        </div>
    </section>

<?php if ($paged === 1) : ?>
    <?php if ($s['outlook'] !== []) : ?>
    <section class="ins-section ins-outlooks" id="outlooks">
        <div class="wrap">
            <div class="ins-head ins-head--split">
                <div>
                    <p class="ins-eyebrow">Every month</p>
                    <h2 class="ins-h2 ins-h2--serif">Market Outlook</h2>
                    <p class="ins-lead">Market perspectives, recent editions and access to the archive.</p>
                </div>
                <a class="ins-btn ins-btn--outline" href="<?php echo esc_url(home_url('/category/market-outlook/')); ?>">View All Outlooks <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
            </div>
            <div class="ins-grid ins-grid--4">
                <?php foreach ($s['outlook'] as $i => $p) : ?>
                    <?php get_template_part('template-parts/ins-edition', null, ['post' => $p, 'index' => $i]); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($s['guides'] !== []) : ?>
    <section class="ins-section ins-school-band" id="school">
        <div class="wrap">
            <div class="ins-head">
                <p class="ins-eyebrow">Learn with Moneyfrog</p>
                <h2 class="ins-h2 ins-h2--serif">Moneyfrog School</h2>
                <p class="ins-lead">New to investing? Start here.</p>
            </div>
            <div class="ins-school">
                <div class="ins-school__intro">
                    <div class="ins-school__book" aria-hidden="true">
                        <small>Moneyfrog School</small>
                        <strong>The Basics of Investing</strong>
                        <span>✦</span>
                    </div>
                    <h3 class="ins-school__title">Build your financial knowledge.</h3>
                    <p>Short reads covering the basics of finance and investing.</p>
                    <a class="ins-btn" href="<?php echo esc_url(home_url('/category/guides/')); ?>">Explore School &amp; Guides <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
                </div>
                <ol class="ins-school__list">
                    <?php foreach ($s['guides'] as $i => $p) : ?>
                        <li>
                            <a href="<?php echo esc_url(get_permalink($p)); ?>">
                                <span class="ins-school__n"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
                                <span class="ins-school__name"><?php echo esc_html(get_the_title($p)); ?></span>
                                <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="ins-section ins-engage">
        <div class="wrap ins-engage__row">
            <div>
                <p class="ins-eyebrow">Your voice matters</p>
                <h2 class="ins-h2">Have a financial topic you&rsquo;d like us to cover?</h2>
                <p class="ins-lead">Write to us with your questions or suggest a topic you&rsquo;d like to read about.</p>
            </div>
            <a class="ins-btn" href="<?php echo esc_url('mailto:' . Config::BLOG_EMAIL); ?>" aria-label="<?php echo esc_attr('Email ' . Config::BLOG_EMAIL); ?>"><?php echo mf_icon('i-mail'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?> <?php echo esc_html(Config::BLOG_EMAIL); ?></a>
        </div>
    </section>

    <section class="ins-section ins-app">
        <div class="wrap ins-app__grid">
            <img class="ins-app__art" src="<?php echo esc_url($img . 'app.webp'); ?>" alt="The Insights section in the Moneyfrog app" width="1200" height="800" loading="lazy" decoding="async">
            <div>
                <p class="ins-eyebrow">Insights on the Moneyfrog app</p>
                <h2 class="ins-h2">Insights, now on the go.</h2>
                <p class="ins-lead">Read market outlooks, guides and the latest articles, anytime on the Moneyfrog app.</p>
                <a class="ins-btn" href="<?php echo esc_url(Config::APP_PLAY_URL); ?>" data-app-link data-ios="<?php echo esc_url(Config::APP_STORE_URL); ?>" target="_blank" rel="noopener">Explore Moneyfrog App <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
                <p class="ins-app__stores">Available on <a href="<?php echo esc_url(Config::APP_PLAY_URL); ?>" target="_blank" rel="noopener">Google Play</a> and the <a href="<?php echo esc_url(Config::APP_STORE_URL); ?>" target="_blank" rel="noopener">App Store</a>.</p>
            </div>
        </div>
    </section>

    <section class="ins-section ins-connect">
        <div class="wrap">
            <h2 class="ins-h2">Ready to Put Your Money to Work?</h2>
            <p class="ins-lead">Discover investment options across mutual funds, equities and more.</p>
            <a class="ins-btn" <?php echo mf_enquiry_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_enquiry_attrs(). ?>>Connect with Moneyfrog <?php echo $arrow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
        </div>
    </section>
<?php endif; ?>
</main>
<?php
get_footer();
