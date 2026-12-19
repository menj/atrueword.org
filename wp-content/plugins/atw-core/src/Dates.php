<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Date display for an en-US site. Stored dates are ISO (YYYY-MM-DD, UTC);
 * readers see the site's date format, which the setup guide sets to "F j, Y".
 */
final class Dates
{
	/** Formats a stored YYYY-MM-DD date; returns '' for anything else. */
	public static function format( string $ymd, string $format = '' ): string
	{
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) !== 1 ) {
			return '';
		}
		$format = $format !== '' ? $format : (string) get_option( 'date_format', 'F j, Y' );
		// Noon UTC keeps the calendar day stable whatever the format.
		return (string) wp_date( $format, (int) strtotime( $ymd . ' 12:00 UTC' ), new \DateTimeZone( 'UTC' ) );
	}

	/** Today's date in UTC, never the server's or editor's local zone. */
	public static function today( string $format = '' ): string
	{
		return self::format( gmdate( 'Y-m-d' ), $format );
	}

	/**
	 * Today's Hijri date, e.g. "Jumada II 28, 1448 AH" (Umm al-Qura calendar).
	 * Falls back to the arithmetic (tabular) calendar when PHP's intl extension
	 * is missing; the two can differ by a day.
	 */
	public static function hijriToday(): string
	{
		$now = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
		if ( class_exists( \IntlDateFormatter::class ) ) {
			$formatter = new \IntlDateFormatter( 'en_US@calendar=islamic-umalqura', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'UTC', \IntlDateFormatter::TRADITIONAL, 'MMMM d, y' );
			$formatted = $formatter->format( $now );
			if ( is_string( $formatted ) && $formatted !== '' ) {
				return $formatted . ' AH';
			}
		}
		return self::tabularHijri( $now ) . ' AH';
	}

	private static function tabularHijri( \DateTimeImmutable $date ): string
	{
		$months = array( 'Muharram', 'Safar', 'Rabiʻ I', 'Rabiʻ II', 'Jumada I', 'Jumada II', 'Rajab', 'Shaʻban', 'Ramadan', 'Shawwal', 'Dhuʻl-Qiʻdah', 'Dhuʻl-Hijjah' );
		// Julian Day Number, then the standard 30-year tabular cycle (epoch JD 1948439.5).
		$jd    = (int) floor( (int) $date->format( 'U' ) / 86400 + 2440587.5 + 0.5 );
		$days  = $jd - 1948440 + 10632;
		$cycle = intdiv( $days - 1, 10631 );
		$days  = $days - 10631 * $cycle + 354;
		$j     = intdiv( 10985 - $days, 5316 ) * intdiv( 50 * $days, 17719 ) + intdiv( $days, 5670 ) * intdiv( 43 * $days, 15238 );
		$days  = $days - intdiv( 30 - $j, 15 ) * intdiv( 17719 * $j, 50 ) - intdiv( $j, 16 ) * intdiv( 15238 * $j, 43 ) + 29;
		$month = intdiv( 24 * $days, 709 );
		$day   = $days - intdiv( 709 * $month, 24 );
		$year  = 30 * $cycle + $j - 30;
		return sprintf( '%s %d, %d', $months[ $month - 1 ], $day, $year );
	}
}
