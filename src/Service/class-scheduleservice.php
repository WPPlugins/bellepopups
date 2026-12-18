<?php
/**
 * Campaign schedule rules.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Domain\Campaign;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign schedule date values.
 */
final class ScheduleService {
	public const DEFAULT_START_DATE = '';
	public const DEFAULT_END_DATE   = '';

	/**
	 * Normalize a submitted date.
	 *
	 * @param mixed $date Date value.
	 */
	public function normalize_date( $date ): string {
		if ( ! is_scalar( $date ) ) {
			return self::DEFAULT_START_DATE;
		}

		$date = trim( wp_unslash( (string) $date ) );
		if ( '' === $date ) {
			return '';
		}

		if ( $this->is_valid_date( $date ) ) {
			return $date;
		}

		return $this->parse_display_date( $date );
	}

	/**
	 * Check whether a date has the expected YYYY-MM-DD format.
	 *
	 * @param string $date Date.
	 */
	public function is_valid_date( string $date ): bool {
		if ( '' === $date || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return false;
		}

		$parts = explode( '-', $date );

		return checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] );
	}

	/**
	 * Check whether the raw date value is either empty or a valid date.
	 *
	 * @param mixed $date Date.
	 */
	public function is_valid_optional_date( $date ): bool {
		if ( ! is_scalar( $date ) ) {
			return false;
		}

		$date = trim( wp_unslash( (string) $date ) );
		return '' === $date || $this->is_valid_date( $date ) || '' !== $this->parse_display_date( $date );
	}

	/**
	 * Check whether an end date is before a start date.
	 *
	 * @param string $start_date Start date.
	 * @param string $end_date End date.
	 */
	public function end_is_before_start( string $start_date, string $end_date ): bool {
		return '' !== $start_date && '' !== $end_date && $end_date < $start_date;
	}

	/**
	 * Check whether a campaign is currently inside its schedule window.
	 *
	 * @param Campaign $campaign Campaign.
	 * @param ?string  $today Today.
	 */
	public function campaign_is_in_schedule( Campaign $campaign, ?string $today = null ): bool {
		$today      = $today ? $this->normalize_date( $today ) : $this->get_today();
		$start_date = $campaign->get_start_date();
		$end_date   = $campaign->get_end_date();

		if ( '' !== $start_date && $start_date > $today ) {
			return false;
		}

		if ( '' !== $end_date && $end_date < $today ) {
			return false;
		}

		return true;
	}

	/**
	 * Return today's date in the WordPress timezone.
	 */
	public function get_today(): string {
		return current_time( 'Y-m-d' );
	}

	/**
	 * Return an example date using the configured WordPress date format.
	 */
	public function get_display_format_example(): string {
		$format  = get_option( 'date_format' );
		$display = wp_date(
			is_string( $format ) && '' !== $format ? $format : 'F j, Y',
			(int) gmmktime( 12, 0, 0, 7, 10, 2026 )
		);

		return is_string( $display ) && '' !== $display ? $display : '2026-07-10';
	}

	/**
	 * Parse a visible admin date using the site's configured date format.
	 *
	 * @param string $date Date value.
	 */
	private function parse_display_date( string $date ): string {
		$format = get_option( 'date_format' );
		$format = is_string( $format ) && '' !== $format ? $format : 'F j, Y';
		$regex  = $this->build_date_regex( $format );

		if ( '' === $regex || 1 !== preg_match( $regex, $date, $matches ) ) {
			return '';
		}

		$year  = isset( $matches['Y'] ) ? (int) $matches['Y'] : 0;
		$year  = 0 === $year && isset( $matches['y'] ) ? 2000 + (int) $matches['y'] : $year;
		$day   = isset( $matches['d'] ) ? (int) $matches['d'] : ( isset( $matches['j'] ) ? (int) $matches['j'] : 0 );
		$month = isset( $matches['m'] ) ? (int) $matches['m'] : ( isset( $matches['n'] ) ? (int) $matches['n'] : 0 );

		if ( 0 === $month && isset( $matches['month'] ) ) {
			$month = $this->get_month_number( $matches['month'] );
		}

		if ( $year < 1000 || ! checkdate( $month, $day, $year ) ) {
			return '';
		}

		return sprintf( '%04d-%02d-%02d', $year, $month, $day );
	}

	/**
	 * Build a regex for the supported date-format tokens.
	 *
	 * @param string $format Date format.
	 */
	private function build_date_regex( string $format ): string {
		$tokens  = array(
			'd' => '(?P<d>\d{2})',
			'j' => '(?P<j>\d{1,2})',
			'm' => '(?P<m>\d{2})',
			'n' => '(?P<n>\d{1,2})',
			'Y' => '(?P<Y>\d{4})',
			'y' => '(?P<y>\d{2})',
			'F' => '(?P<month>' . $this->get_month_regex() . ')',
			'M' => '(?P<month>' . $this->get_month_regex() . ')',
		);
		$regex   = '';
		$escaped = false;
		$length  = strlen( $format );

		for ( $index = 0; $index < $length; $index++ ) {
			$char = $format[ $index ];

			if ( $escaped ) {
				$regex  .= preg_quote( $char, '/' );
				$escaped = false;
				continue;
			}

			if ( '\\' === $char ) {
				$escaped = true;
				continue;
			}

			if ( isset( $tokens[ $char ] ) ) {
				$regex .= $tokens[ $char ];
				continue;
			}

			$regex .= ctype_space( $char ) ? '\s+' : preg_quote( $char, '/' );
		}

		return '/^' . $regex . '$/iu';
	}

	/**
	 * Build a localized month-name regex.
	 */
	private function get_month_regex(): string {
		return implode(
			'|',
			array_map(
				static function ( string $name ): string {
					return preg_quote( $name, '/' );
				},
				$this->get_month_names()
			)
		);
	}

	/**
	 * Resolve a localized month name into a month number.
	 *
	 * @param string $month Month name.
	 */
	private function get_month_number( string $month ): int {
		$key = $this->normalize_month_key( $month );
		$map = $this->get_month_map();

		return $map[ $key ] ?? 0;
	}

	/**
	 * Return localized and English month names.
	 *
	 * @return array<string, int>
	 */
	private function get_month_map(): array {
		$map = array();

		for ( $month = 1; $month <= 12; $month++ ) {
			foreach ( $this->get_month_names_for_month( $month ) as $name ) {
				$map[ $this->normalize_month_key( $name ) ] = $month;
			}
		}

		return $map;
	}

	/**
	 * Return localized and English month names.
	 *
	 * @return string[]
	 */
	private function get_month_names(): array {
		$names = array();

		for ( $month = 1; $month <= 12; $month++ ) {
			$names = array_merge( $names, $this->get_month_names_for_month( $month ) );
		}

		return array_values( array_unique( array_filter( $names ) ) );
	}

	/**
	 * Return localized and English names for a month.
	 *
	 * @param int $month Month number.
	 * @return string[]
	 */
	private function get_month_names_for_month( int $month ): array {
		$timestamp = (int) gmmktime( 12, 0, 0, $month, 15, 2026 );

		return array(
			(string) wp_date( 'F', $timestamp ),
			(string) wp_date( 'M', $timestamp ),
			gmdate( 'F', $timestamp ),
			gmdate( 'M', $timestamp ),
		);
	}

	/**
	 * Normalize a month name for comparison.
	 *
	 * @param string $month Month name.
	 */
	private function normalize_month_key( string $month ): string {
		return strtolower( remove_accents( trim( $month, " \t\n\r\0\x0B." ) ) );
	}
}
