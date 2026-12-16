# Blog & Learning Page revisions (client document dated 13 Dec 2026)

Source: "Blog and Learning Page Revisions As Of 13th December" (client PDF, 8 items with
screenshots of the staging site). Each item, what changed, and where.

| # | Client request | What the site does now | Code |
|---|----------------|------------------------|------|
| 1 | Latest Insights "All" showed only Market Outlooks | "All" takes an article, a Market Outlook and an Investment Guide in turn, each newest first; when one kind runs out the others carry on. Posts already shown higher on the page are still skipped. | `MoneyfrogCore\LatestMix::interleave`, `mf_latest_mix_ids()` / `mf_latest_args()` in `inc/insights.php` |
| 2 | "Equity" chip showed Market Outlooks | Market Outlooks are listed only under Market Outlook and "All". Every other topic chip, topic page and tag page excludes them. (Equity has no articles yet, so its chip searches "equity"; that search used to match outlooks.) | `mf_latest_args()` (`category__not_in`), `pre_get_posts` in `inc/queries.php` |
| 3 | SIP promo on topic pages: new copy; CTA opened Contact Us | New copy ("Start a SIP with the right support." …), button "Talk to our team" opens the enquiry form in place. The promo appears only in the topic-page sidebar, so every topic page has it. | `template-parts/sidebar.php` |
| 4 | Bottom "Book a call" went to Contact Us; copy change | "Book a call" is a `tel:` link that dials +91 90049 32221 directly. Copy: "Talk to the Moneyfrog team about your portfolio, or anything you read here." Used on topic, search and author pages. | `template-parts/advisor-cta.php`, `Config::BOOK_CALL_URL` |
| 5 | "Back to Insights" on topic pages and every article, outlook and guide | Topic pages end with the button above the call band. Every article, outlook and guide ends with it (inside "Keep reading", or on its own when that section is empty). | `template-parts/back-to-insights.php`, `category.php`, `single.php` |
| 6 | Article "Connect with Moneyfrog" went to the main website | Opens the enquiry form in place. | `single.php` |
| 7 | App section: "Explore Moneyfrog" went to the main website | Button reads "Explore Moneyfrog App" and opens Google Play (App Store on iPhone/iPad). A line under it links both stores for desktop readers. | `front-page.php`, `assets/js/insights.js` |
| 8 | Home bottom "Connect with Moneyfrog" went to the main website | Opens the enquiry form in place. | `front-page.php` |

## The enquiry form

"Our existing enquiry form" is the website's **Book a Free Consultation** popup. The blog now
renders the same form (same fields, consent, wording and look) once per page and opens it from
any `[data-enquiry]` button (`template-parts/enquiry-modal.php`, `assets/js/enquiry.js`,
`mf_enquiry_attrs()`). It posts the same JSON as the website to the same lead endpoint
(`Config::ENQUIRY_ENDPOINT`, `/api/v1/public-forms/consultation`), which saves the lead and
emails the sales inbox. Leads from the blog carry `source: "blog"` and the page URL.

Two allow-lists had to admit this:

- Blog CSP `connect-src` now includes `Config::ENQUIRY_ORIGIN` (`Hardening::CSP`).
- The API's CORS allow-list must include the blog origins (`https://blog.moneyfrog.in` and the
  staging origin). That is a change in the API repository, deployed separately.

Without JavaScript every enquiry button is a plain link to the form on moneyfrog.in.
