<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Satirical microcopy from the blueprint, in one place so the theme's footer,
 * 404 page and widgets can all pull it with [atw_microcopy key="..."].
 */
final class Microcopy
{
	/** @return array<string, string> */
	public static function all(): array
	{
		return array(
			'footer'            => 'Proudly funded by imaginary Sheikh-Oil Dollars since 2026.',
			'contact'           => 'All correspondence is intercepted by Strategic Kettle Command.',
			'donations'         => 'Our oil wells remain entirely theoretical.',
			'research'          => 'Weaponising footnotes since 2026.',
			'about'             => 'A multinational intellectual operation occupying approximately one basement.',
			'error_404'         => 'This page has been confiscated by the Ministry of Inconvenient Facts.',
			'newsletter'        => 'Classified Intelligence from Mother\'s Basement.',
			'funding'           => 'Our imaginary billions are independently unaudited.',
			'editorial'         => 'No think-tank address was harmed in the production of this research.',
			'corrections'       => 'Unlike our oil reserves, our mistakes are real.',
			'tagline'           => 'Truth Without Fear. Justice Without Compromise.',
			'secondary_tagline' => 'Anonymous Authors. Verifiable Sources. Inconvenient Conclusions.',
			'satire_label'      => 'Satire',
			'satire_disclaimer' => 'The institutional mythology above is satire. Our published research, citations and editorial standards are not.',
			'whereabouts'       => 'Our whereabouts are classified. Our sources are not.',
		);
	}

	public static function get( string $key ): string
	{
		return (string) apply_filters( 'atw_microcopy', self::all()[ $key ] ?? '', $key );
	}
}
