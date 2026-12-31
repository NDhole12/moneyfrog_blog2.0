# Changelog

Newest first. Server details stay out of this public repository.

## 2026-12-31: One client login removed (staging + LIVE)

- The shared marketing login was deleted at the owner's request. It had written nothing; its two empty
  automatic drafts on each site now belong to the main admin. All 312 articles are still published.
- Not code: nothing was deployed.

## 2026-12-31: Pages are stored and sent again without rebuilding (`2702dd2`, staging + LIVE)

- Page cache: the Surge plugin (1.2.2) with our own rules in `moneyfrog-core/src/PageCache.php`. Home,
  articles, topics and the sitemap are stored for up to 12 hours. Never stored: search, filters,
  sign-in, wp-admin, REST, previews, 404 pages, redirects, and anything for a signed-in person.
- Visits with campaign tags (`utm_*`, `fbclid`, ...) use the same stored page as plain visits. Redirects
  still pass the tags on.
- Publishing, editing, deleting, and changes to topics, authors, images or menus drop the stored pages
  at once, and once more shortly after, so a page stored in the same second cannot stay old. A deploy
  drops them too.
- WordPress jobs now run from a server timer every 5 minutes on both sites. Before, they waited for a
  visitor, so a scheduled article could go out late.
- Speed, short bursts of visits at the same time. Staging: 10 pages per second before, 16 after in the
  same test, 31 in a longer one. LIVE: 8 before (10 at once), 18 after (14 at once); the typical wait
  went from 0.67 to 0.28 seconds.
- `composer/installers` updated to 2.4.0 (security advisory GHSA-cq4x-wmwc-7frq). Stored pages do not
  reveal the PHP version.
- Checked on LIVE: smoke 41 passed, 0 failed; old addresses 658 of 658; all 312 articles with the right
  author; home and an article in a real browser, desktop and mobile, enquiry form opens (nothing sent).
  Publishing, renaming, deleting and scheduling were tested on staging only, with test articles that
  are deleted.
- Setup, switching off, and what to do after a direct database change: `infra/provision.md`, step 13.

## 2026-12-31: Old articles are now by Manoj Chahar or Mushtaq Kazi only (`de8a376`, staging + LIVE)

- The 154 articles of seven former authors were shared equally, 77 each, as the owner decided.
  Manoj has those of Harshada, Pooja, Pujan, Rohit and Shital; Mushtaq has those of Pankti and
  Sanket. Totals: Manoj 162, Mushtaq 150. This replaces the rule of 31 October (all to Mushtaq).
- The seven names were removed from the Authors screen. Their addresses, from the old blog and from
  the new one, redirect to the person who now has the articles (`migration/src/slugs.mjs`,
  `data/redirects.php`).
- The author change is content, not code; both databases were backed up first.
- Checked on LIVE: all 312 articles opened, each shows the right author on the page and in its
  search data. Smoke 38 passed, 0 failed; old addresses 658 of 658.
- The line "Curated by Rohit Grover" was removed from the text of `/understanding-debt-funds/` on both
  sites, at the owner's request. No former author's name is visible in any article now.

## 2026-12-31: blog.moneyfrog.in now opens the new blog

- The owner switched the DNS record in Cloudflare at 11:53 IST. The public site runs `a0a1707`.
- After the switch: the scheduled jobs run, WordPress checks for updates, and the server has a
  Let's Encrypt certificate (it was self-signed), valid to 31 March 2027.
- Links: 894 public pages were read and every link and image tested. Nine dead addresses in 15 old
  articles were corrected, and one old article address now redirects (`_wp_old_slug`). These are
  content changes on staging and LIVE, not code; both databases were backed up first.
- Sahil's login is now a WordPress Author on both sites, at the owner's request: they can publish and
  edit their own articles directly, but not other people's.
- Smoke suite: the German-spam check runs in one pass (it took three minutes on Windows), and the
  header and footer check allows for Cloudflare hiding email addresses.
- Found, not changed: 154 articles still carry one of seven former authors, although the 31 October
  rule says Manoj Chahar or Mushtaq Kazi only. The links on "Sanket" and "Pujan Jain" (72 articles)
  already lead to Mushtaq Kazi's page. Done later the same day; see the entry above.
- Known limit: the shared hosting answered 508 (resource limit) once while many pages were loaded at
  the same time. The page opens normally now.

## 2026-12-31: Ready for the DNS switch (`a0a1707`, staging + LIVE copy)

- Plain `http://` page views now 301 to the same page on `https://` (`HttpsRedirect`). Before this,
  the new site answered over http without redirecting. A proxy that already served the visitor over
  https is trusted, so there is no redirect loop.
- The footer's Careers link opens the Careers page; it opened Contact Us.
- Authors screen: a file that is not an image is refused with a message, and a refused save (for
  example a duplicate name) keeps the chosen photo. A new import no longer overwrites an author's
  name, bio or role edited there.
- Smoke suite: the two old failures were out-of-date checks, not page faults. `single_jsonld` now
  allows the author link, and `header_footer_match_live` compares with today's moneyfrog.in. New
  check: `http_goes_to_https`.
- Tests: 117 unit tests. Staging and the LIVE copy: 38 smoke checks passed, 0 failed, and 658 of 658
  old addresses work. All 33 blog links and images used by moneyfrog.in open on the LIVE copy. The
  Authors screen was tested in a real browser on staging.
- Not done: the DNS switch, which the owner makes in Cloudflare. After it: check the public site, the
  first run of the scheduled jobs, and the TLS certificate.

## 2026-12-26: Minor WordPress security updates install themselves (`14e3422`, staging + LIVE copy)

- `DISALLOW_FILE_MODS` also switched off the background updater, so `WP_AUTO_UPDATE_CORE=minor`
  never ran. `Hardening::allowBackgroundUpdates()` now lets only the `automatic_updater` context
  through. Admin screens still cannot install or edit plugins, themes or core.
- Minor releases (7.2.1, 7.2.2) install themselves. Major versions (7.3) still wait for a tested,
  manual update. Our two plugins still change only through deploys.
- Tests: 108 unit tests pass. On two throwaway 7.1.3 sites the real scheduled check updated the
  one with this rule to 7.1.5 (not 7.2) and left the other on 7.1.3. On both servers the updater
  is on, accepts 7.2.1 and refuses 7.3. Smoke: 34 passed, the same 2 older failures.
- The LIVE copy's scheduled jobs start running only after the DNS switch. Check the first run then.

## 2026-12-26: WordPress updated from 7.1.3 to 7.2 (no code change)

- Staging first, then the new LIVE copy, after a database and core-file backup of both. The
  "WordPress 7.2 is available" notice is gone for every login.
- Core files match the official 7.2 checksums. 21 misnamed leftovers per site from the October
  install (file names cut short) were moved to the backup.
- Tests: smoke suite 34 passed and 2 failed on both sites, the same two that failed before
  (`single_jsonld`, `header_footer_match_live`). In a real browser the editor opened for three
  roles on both sites with no page errors. Submit, refused direct publish and publish were
  tested on staging, and the test post was deleted.
- Known gap: `DISALLOW_FILE_MODS` also stops the automatic minor updates that
  `WP_AUTO_UPDATE_CORE=minor` was meant to give (7.1.5 was never installed). Fixed the same
  day, see the entry above.

## 2026-12-26: Browser password box removed from the login page (server config only)

- At the owner's request, the extra browser password box in front of `wp-login.php` and
  `wp-admin` was removed on staging and on the new LIVE copy. The normal WordPress login page
  now opens directly.
- The WordPress login is now the only gate. Five wrong passwords block sign-in for 15 minutes
  (checked on staging). Two-factor sign-in is still not set up for anyone.
- Staging stays hidden from search engines, and `wp-config.php` still answers 403.

## 2026-12-26: Logins for the client's publishing team (no code change)

- Four logins were created on staging and on the new LIVE copy: two Publishers (WordPress role
  Contributor) and two Approvers (role Editor), as the client asked on 24 December.
- A fifth login, for Team IT, was added on both sites as an Administrator at the owner's request.
  Sign-in and the Users and Settings pages were checked on both.
- The Contributor role was given one extra permission, `upload_files`, on both sites, so
  Publishers can add images. They still cannot publish or edit a live post.
- Tested on staging: a Publisher uploaded an image, saved a draft and submitted it. Publishing
  directly was refused (403). An Approver published it and the page opened. The Publisher could
  not edit it once live (403). The test post and image were then deleted. On the LIVE copy only
  sign-in was tested, and all four logins work.
- Not done: two-factor sign-in for each person, and the DNS switch. `blog.moneyfrog.in` still
  shows the old blog, so until the switch these logins can only be used on staging.

## 2026-12-23: LIVE copy built and deployed, waiting for the DNS switch

- `main` fast-forwarded to `753066c` (the signed-off `feat/blog-build`), because LIVE deploys
  only from `main`.
- A separate LIVE docroot, database and `wp-config.php` were created on the hosting account,
  cloned from the signed-off staging site (312 posts, 313 media). The staging URL was replaced
  with `https://blog.moneyfrog.in` (124 values, GUIDs untouched). `blog_public=1`,
  `WP_ENVIRONMENT_TYPE=production`, new salts. Staging is unchanged and stays `noindex`.
- The hosting account's `blog.moneyfrog.in` domain now serves the new docroot. The old blog
  copy on that account was not touched. Public DNS still points at the old blog, so nothing
  changed for visitors yet.
- `infra/deploy.sh live 753066c` reported `DEPLOYED`; the `X-MF-Release` header is `753066c51587`.
- Tested against the new server with a host override: smoke suite 34 passed and 2 failed
  (`single_jsonld`, `header_footer_match_live`, which fail on staging too). The old-URL inventory
  passed 658 of 658. The page is indexable, `/category/market/` and `/moneyfrog-school/` 301 to
  their new topics, and `/sitemap.xml` 301s to `/wp-sitemap.xml`.
- The admin login keeps the preview password prompt until editors have two-factor sign-in.
- Not done: the DNS switch for `blog.moneyfrog.in` (needs the Cloudflare holder), a real TLS
  certificate on the new server, editor logins and backups (Task 14).

## 2026-12-17: Staging backend check before the publishing demo (no code change)

- Settings confirmed on staging: block editor on, uploads up to 30 MB, JPG / PNG / WebP / AVIF / HEIC
  accepted (SVG refused), images wider than 2560 px scaled down, scheduled posts publish (WP-Cron
  working), revisions on, trash kept 30 days, timezone Asia/Kolkata, permalinks `/%postname%/`.
- Publish test: a back-dated test post with a featured image rendered with the banner, the "In this
  article" contents box, the default author, the disclaimer, the table styles and `og:image`. The post,
  its image and its tag were deleted afterwards (URL answers 404).
- Enquiry form endpoint: preflight from monefrog.tech allowed; an empty POST is rejected with 422
  (nothing saved).
- Found: no logins exist yet for the marketing team. WordPress never enlarges an image, so a featured
  image narrower than 1600 px gets no full-size banner crop (the handbook asks for 1600 x 900 px).
- A publishing handbook for the marketing team (access and roles, steps for articles, Market Outlooks
  and Guides, formatting, image sizes and formats, categories and tags, pre-publish checklist) was
  written for the 19 Dec demo and is shared outside this repository.

## 2026-12-16: Blog & Learning Page revisions of 13 Dec

- "All" in Latest Insights mixes articles, Market Outlooks and Investment Guides.
- Market Outlooks no longer appear under other topics or tags (Equity showed them).
- Enquiry buttons (topic sidebar "Talk to our team", article and home "Connect with Moneyfrog")
  open the website's Book a Free Consultation form in place and post to the same lead endpoint.
- "Book a call" dials the advisor line; revised copy.
- "Back to Insights" ends every topic page, article, outlook and guide.
- App section button "Explore Moneyfrog App" opens the app stores.
- Detail: [revisions/2026-12-13-blog-learning-page-revisions.md](revisions/2026-12-13-blog-learning-page-revisions.md)
