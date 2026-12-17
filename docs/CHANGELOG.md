# Changelog

Newest first. Server details stay out of this public repository.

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
