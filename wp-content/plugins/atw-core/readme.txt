=== ATW Core ===
Requires at least: 6.5
Requires PHP: 8.2
Stable tag: 0.1.0
License: GPL-2.0-or-later

Claim database, organisation dossiers, policy documents, satire labelling and privacy safeguards for A True Word. Theme-independent.

== Setup ==
1. Activate. Categories, series and topics are created automatically.
2. Settings > ATW Core: review the privacy safeguards (all on by default), then use the two buttons to create the draft pages and draft organisation dossiers. Nothing is published.
3. Settings > General: set Timezone to UTC and Date Format to "j F Y".
WP-CLI: wp atw seed [--what=terms|pages|organisations|all]

== Content types ==
Claims (/claims/atw-cspii-0001/), Organisations, Commentators, Primary Sources, Research Papers.
Claims get a permanent reference ID (ATW-ORG-0001) when first published; it becomes the URL. Papers are numbered ATW-RP-0001.
The claim excerpt is shown as the "Short answer" box.

== Shortcodes ==
[atw_note]Source, page.[/atw_note]          numbered endnote with back-link
[atw_claim ref="ATW-CSPII-0001"]            claim card inside an essay or rebuttal
[atw_claims filterable="yes" limit="50"]    claim table (also organisation="CSPII" finding="translation-error")
[atw_organisations style="tiles"]           dossier tiles with live claim counts (or style="list")
[atw_dossier_stats organisation="CSPII"]    findings breakdown for one organisation
[atw_counts]                                live totals of published records
[atw_corrections_register]                  every public revision note, newest first
[atw_microcopy key="footer"]                satirical microcopy (footer, contact, error_404, newsletter, corrections, ...)
[atw_epigraph]                              the epigraph in Arabic and English, unattributed

== Styling ==
Colours and fonts are CSS custom properties (--atw-primary, --atw-accent, --atw-surface, --atw-text, --atw-display, --atw-serif, --atw-sans ...). Override them in the child theme.
Body classes: atw-satire-page (for a label tweak only; satire keeps the site palette), atw-policy-document. Post class: atw-is-satire.
