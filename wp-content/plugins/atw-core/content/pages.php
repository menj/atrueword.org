<?php
/**
 * Draft pages created by "Create draft pages". Each entry:
 * slug, title, parent slug ('' for top level), HTML file in pages/, satire flag,
 * document reference ('' for pages that are not formal policy documents).
 * Pages are only ever created as drafts and never overwritten.
 */

declare(strict_types=1);

return array(
	array( 'manifesto', 'Manifesto', '', 'manifesto.html', false, '' ),

	array( 'about-us', 'About Us', '', 'about-us.html', false, '' ),
	array( 'our-founding-mythology', 'Our Founding Mythology', 'about-us', 'founding-mythology.html', true, '' ),
	array( 'our-charter', 'Our Charter', 'about-us', 'charter.html', false, 'ATW-DOC-001' ),
	array( 'our-values', 'Our Values', 'about-us', 'values.html', false, 'ATW-DOC-002' ),
	array( 'vision-mission-objectives', 'Vision, Mission & Objectives', 'about-us', 'vision-mission.html', false, 'ATW-DOC-003' ),
	array( 'code-of-conduct', 'Code of Conduct', 'about-us', 'code-of-conduct.html', false, 'ATW-DOC-004' ),
	array( 'our-methodology', 'Our Methodology', 'about-us', 'methodology.html', false, 'ATW-DOC-005' ),
	array( 'our-intellectual-heritage', 'Our Intellectual Heritage', 'about-us', 'intellectual-heritage.html', false, '' ),
	array( 'editorial-anonymity', 'Editorial Anonymity', 'about-us', 'editorial-anonymity.html', false, 'ATW-DOC-006' ),
	array( 'funding-independence', 'Funding & Independence', 'about-us', 'funding.html', false, 'ATW-DOC-007' ),
	array( 'our-headquarters', 'Our Headquarters', 'about-us', 'headquarters.html', true, '' ),

	array( 'organisation-watch', 'Organisation Watch', '', 'organisation-watch.html', false, '' ),

	array( 'research-centre', 'Research Centre', '', 'research-centre.html', false, '' ),
	array( 'claim-database', 'Claim Database', 'research-centre', 'claim-database.html', false, '' ),
	array( 'bibliography', 'Bibliography', 'research-centre', 'bibliography.html', false, '' ),
	array( 'glossary', 'Glossary', 'research-centre', 'glossary.html', false, '' ),

	array( 'transparency', 'Transparency', '', 'transparency.html', false, '' ),
	array( 'editorial-standards', 'Editorial Standards', 'transparency', 'editorial-standards.html', false, 'ATW-DOC-008' ),
	array( 'corrections-register', 'Corrections Register', 'transparency', 'corrections.html', false, '' ),
	array( 'right-of-reply', 'Right of Reply', 'transparency', 'right-of-reply.html', false, 'ATW-DOC-009' ),
	array( 'research-disclosures', 'Research Disclosures', 'transparency', 'research-disclosures.html', false, 'ATW-DOC-010' ),
	array( 'site-privacy', 'Privacy Notice', 'transparency', 'privacy-notice.html', false, 'ATW-DOC-011' ),
);
