<?php
/** "Back to Insights" button closing every article, outlook, guide and topic page. */

if (!defined('ABSPATH')) {
    exit;
}
?>
<nav class="back-insights" aria-label="Back to Insights">
    <div class="wrap">
        <a class="back-insights__btn" href="<?php echo esc_url(home_url('/')); ?>">&larr; Back to Insights</a>
    </div>
</nav>
