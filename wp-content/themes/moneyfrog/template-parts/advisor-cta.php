<?php
/**
 * Closing call to action: "Book a call" dials the Moneyfrog team straight away (tel: link).
 * Args (all optional): ['title' => string, 'lead' => string, 'button' => string, 'url' => string, 'phone' => bool, 'band' => bool].
 * Without args it renders the default wording used on topic, search and author pages.
 */

use MoneyfrogCore\Config;

if (!defined('ABSPATH')) {
    exit;
}

$title  = (string) ($args['title'] ?? '');
$lead   = (string) ($args['lead'] ?? 'Talk to the Moneyfrog team about your portfolio, or anything you read here.');
$button = (string) ($args['button'] ?? 'Book a call');
$url    = (string) ($args['url'] ?? Config::BOOK_CALL_URL);
$phone  = (bool) ($args['phone'] ?? true);
$band   = (bool) ($args['band'] ?? false);
?>
<section class="advisor-cta<?php echo $band ? ' advisor-cta--band' : ''; ?>">
    <div class="wrap">
        <?php if ($title !== '') : ?>
            <h2 class="h2"><?php echo esc_html($title); ?></h2>
        <?php else : ?>
            <h2 class="h2">Reading is a start. A plan is <em>better</em>.</h2>
        <?php endif; ?>
        <p class="lead"><?php echo esc_html($lead); ?></p>
        <div class="advisor-cta__actions">
            <a class="btn btn--gold" href="<?php echo esc_url($url); ?>"><?php echo esc_html($button); ?><?php echo $title !== '' ? ' ' . mf_icon('i-arrow') : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></a>
            <?php if ($phone) : ?>
                <a class="btn btn--ghost" href="<?php echo esc_url('tel:' . Config::PHONE_TEL); ?>"><?php echo esc_html(Config::PHONE_DISPLAY); ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>
