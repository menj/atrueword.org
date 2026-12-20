=== ATW Core ===
Requires at least: 6.5
Requires PHP: 8.2
Stable tag: 0.4.1
License: GPL-3.0-or-later (bundles WP TOC, Read More Gate and commons-image-dl; see modules/README.md)

Claim database, organization dossiers, policy documents, satire labeling and privacy safeguards for A True Word. Theme-independent.

== Setup ==
1. Activate. Categories, series, topics, draft pages, draft organization dossiers and a draft front page are created from the JSON seed files in content/seed/ (see content/seed/README.md).
2. Settings > ATW Core: review the privacy safeguards (all on by default). Publish the "Home" page and it becomes the front page.
3. Settings > General: set Timezone to UTC and Date Format to "F j, Y".
Content is kept up to date from the seed files automatically; edits made in WordPress are never overwritten.
WP-CLI: wp atw seed [--dry-run] [--force]    wp atw images [--limit=10] [--retry-failed]

== Content types ==
Claims (/claims/atw-cspii-0001/), Organizations, Commentators, Primary Sources, Research Papers.
Claims get a permanent reference ID (ATW-ORG-0001) when first published; it becomes the URL. Papers are numbered ATW-RP-0001.
The claim excerpt is shown as the "Short answer" box.

== Shortcodes ==
[atw_note]Source, page.[/atw_note]          numbered endnote with back-link
[atw_claim ref="ATW-CSPII-0001"]            claim card inside an essay or rebuttal
[atw_claims filterable="yes" limit="50"]    claim table (also organization="CSPII" finding="translation-error")
[atw_organizations style="tiles"]           dossier tiles with live claim counts (or style="list")
[atw_dossier_stats organization="CSPII"]    findings breakdown for one organization
[atw_counts]                                live totals of published records
[atw_corrections_register]                  every public revision note, newest first
[atw_microcopy key="footer"]                satirical microcopy (footer, contact, error_404, newsletter, corrections, ...)
[atw_epigraph]                              the epigraph in Arabic and English, unattributed
[atw_homepage]                              the whole front page (lead, cards, series, commentary, updates, satire, sidebar)
[atw_lead] [atw_cards] [atw_series_cards] [atw_feature] [atw_satire_card]   its parts, for page builders
[atw_image_credits]                         author, license and source of every Commons photo in use

== Styling ==
Colors and fonts are CSS custom properties (--atw-primary, --atw-accent, --atw-surface, --atw-text, --atw-display, --atw-serif, --atw-sans ...). Override them in the child theme.
Body classes: atw-satire-page (for a label tweak only; satire keeps the site palette), atw-policy-document. Post class: atw-is-satire.
