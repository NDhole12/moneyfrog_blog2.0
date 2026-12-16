<?php
/**
 * The website's "Book a Free Consultation" enquiry form, opened in place by any
 * [data-enquiry] button (assets/js/enquiry.js). Same fields and payload as the form on
 * moneyfrog.in, posted to the same lead endpoint (saves the lead and emails the sales inbox).
 * Rendered once per page from footer.php.
 */

use MoneyfrogCore\Config;

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="enq" id="enquiry" role="dialog" aria-modal="true" aria-labelledby="enquiry-title" hidden>
    <div class="enq__box">
        <button type="button" class="enq__close" data-enquiry-close aria-label="Close"><?php echo mf_icon('i-close'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside mf_icon(). ?></button>
        <h2 id="enquiry-title" class="enq__title">Book a Free Consultation</h2>
        <p class="enq__lead">Share your details and our advisors will reach out to help you plan and invest better.</p>

        <form id="enquiry-form" data-endpoint="<?php echo esc_url(Config::ENQUIRY_ENDPOINT); ?>" novalidate>
            <input type="hidden" name="source" value="blog">
            <div class="enq__field">
                <label for="enquiry-name">Your name</label>
                <input type="text" id="enquiry-name" name="name" autocomplete="name" minlength="2" maxlength="100" required>
            </div>
            <div class="enq__field">
                <label for="enquiry-phone">Phone number</label>
                <input type="tel" id="enquiry-phone" name="phone" autocomplete="tel" maxlength="20" pattern="[0-9+\-\s\(\)]{7,20}" required>
            </div>
            <div class="enq__field">
                <label for="enquiry-email">Email address</label>
                <input type="email" id="enquiry-email" name="email" autocomplete="email" maxlength="150" required>
            </div>
            <label class="enq__consent">
                <input type="checkbox" name="consent" required>
                <span>I agree to the <a href="<?php echo esc_url(mf_site_url('/privacy-policy')); ?>" target="_blank" rel="noopener">privacy policy</a>.</span>
            </label>
            <button type="submit" class="btn btn--gold enq__submit">Request a Call Back</button>
            <p class="enq__status" role="status" aria-live="polite" data-enquiry-status></p>
        </form>
    </div>
</div>
