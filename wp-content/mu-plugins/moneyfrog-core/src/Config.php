<?php

namespace MoneyfrogCore;

final class Config
{
    public const SITE_URL = 'https://moneyfrog.in';
    /** Advisor phone line: "Book a call" dials it straight away. */
    public const PHONE_TEL = '+919004932221';
    public const PHONE_DISPLAY = '+91 90049 32221';
    public const BOOK_CALL_URL = 'tel:' . self::PHONE_TEL;
    /**
     * The website's Book a Free Consultation form. Enquiry buttons open the same form in place
     * (template-parts/enquiry-modal.php); this URL is only where they go without JavaScript.
     */
    public const CONSULT_URL = 'https://moneyfrog.in/#consult';
    /** Lead endpoint the website's consultation form posts to (saves the lead, emails sales). */
    public const ENQUIRY_ENDPOINT = 'https://api.moneyfrog.in/api/v1/public-forms/consultation';
    /** Origin of ENQUIRY_ENDPOINT, allowed in the CSP connect-src. */
    public const ENQUIRY_ORIGIN = 'https://api.moneyfrog.in';
    public const APP_PLAY_URL = 'https://play.google.com/store/apps/details?id=com.myapp.moneyfrog.moneyfrogapp&hl=en';
    public const APP_STORE_URL = 'https://apps.apple.com/us/app/moneyfrog-in/id1079405996?ls=1';
    public const GTM_ID = 'GTM-M9PS8WZT';
    public const NEWSLETTER_ENABLED = false;

    /** Topic slug => display name. */
    public const TOPICS = [
        'market-outlook'     => 'Market Outlook',
        'mutual-funds'       => 'Mutual Funds',
        'tax'                => 'Tax',
        'insurance'          => 'Insurance',
        'retirement'         => 'Retirement',
        'financial-planning' => 'Financial Planning',
        'guides'             => 'Guides',
    ];

    /** Topic slug => one-line description (home tiles; category intro when the term has none). */
    public const TOPIC_BLURBS = [
        'market-outlook'     => 'Our monthly view on Nifty and macro',
        'mutual-funds'       => 'SIPs, debt funds, choosing schemes',
        'tax'                => 'Saving tax the right way',
        'insurance'          => 'Term, health and critical illness',
        'retirement'         => 'NPS, income, the 4% rule',
        'financial-planning' => 'Goals, budgets, life stages',
        'guides'             => 'The basics, explained simply',
    ];

    /**
     * Home page "Explore articles by financial interest" tiles, in display order.
     * Category slug => tile name and the search phrase the tile falls back to while the
     * category has no articles filed under it yet.
     */
    public const INTERESTS = [
        'mutual-funds' => ['name' => 'Mutual Funds', 'search' => 'mutual fund'],
        'gift-city'    => ['name' => 'GIFT City', 'search' => 'GIFT City'],
        'fixed-income' => ['name' => 'Fixed Income', 'search' => 'fixed income'],
        'aif'          => ['name' => 'AIF', 'search' => 'alternative investment'],
        'pms'          => ['name' => 'PMS', 'search' => 'portfolio management'],
        'equity'       => ['name' => 'Equity', 'search' => 'equity'],
        'insurance'    => ['name' => 'Insurance', 'search' => 'insurance'],
        'tax'          => ['name' => 'Tax Planning', 'search' => 'tax'],
    ];

    public const BLOG_EMAIL = 'blog@moneyfrog.in';
}
