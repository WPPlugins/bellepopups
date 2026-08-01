<?php
/**
 * Visual style definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign visual style values.
 */
final class VisualStyleService {
	public const DEFAULT_BG_COLOR          = '#ffffff';
	public const DEFAULT_TEXT_COLOR        = '#101010';
	public const DEFAULT_ACCENT_COLOR      = '#d0963f';
	public const DEFAULT_BUTTON_TEXT_COLOR = '#101010';
	public const DEFAULT_CLOSE_COLOR       = '#101010';
	public const DEFAULT_CORNER_STYLE      = 'soft';
	public const DEFAULT_CAMPAIGN_FORMAT   = 'auto';
	public const DEFAULT_BUTTON_RADIUS     = 'soft';

	/**
	 * Get available corner styles.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_corner_styles(): array {
		return array(
			'soft'    => array(
				'label' => __( 'Soft', 'bellepopups' ),
			),
			'rounded' => array(
				'label' => __( 'Rounded', 'bellepopups' ),
			),
			'square'  => array(
				'label' => __( 'Straight', 'bellepopups' ),
			),
		);
	}

	/**
	 * Get CSS border-radius values for campaign corner styles.
	 *
	 * @return array<string, string>
	 */
	public function get_corner_radii(): array {
		return array(
			'soft'    => '12px',
			'rounded' => '20px',
			'square'  => '0px',
		);
	}

	/**
	 * Get CSS border-radius for a corner style.
	 *
	 * @param mixed $style Corner style.
	 */
	public function get_corner_radius( $style ): string {
		$style = $this->normalize_corner_style( $style );
		$radii = $this->get_corner_radii();

		return $radii[ $style ];
	}

	/**
	 * Get available campaign formats.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_campaign_formats(): array {
		return array(
			'auto' => array(
				'label' => __( 'Automatic', 'bellepopups' ),
			),
		);
	}

	/**
	 * Get available button shapes.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_button_radii(): array {
		return array(
			'square' => array(
				'label' => __( 'Straight', 'bellepopups' ),
			),
			'soft'   => array(
				'label' => __( 'Soft', 'bellepopups' ),
			),
			'pill'   => array(
				'label' => __( 'Pill', 'bellepopups' ),
			),
		);
	}

	/**
	 * Normalize a hex color.
	 *
	 * @param mixed  $color Color.
	 * @param string $default_value Default value.
	 */
	public function normalize_hex_color( $color, string $default_value ): string {
		if ( ! is_scalar( $color ) ) {
			return $default_value;
		}

		$color = strtolower( trim( (string) $color ) );

		if ( 1 === preg_match( '/^#[0-9a-f]{6}$/', $color ) ) {
			return $color;
		}

			return $default_value;
	}

	/**
	 * Normalize background color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_bg_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_BG_COLOR );
	}

	/**
	 * Normalize text color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_text_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_TEXT_COLOR );
	}

	/**
	 * Normalize accent color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_accent_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_ACCENT_COLOR );
	}

	/**
	 * Normalize button text color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_button_text_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_BUTTON_TEXT_COLOR );
	}

	/**
	 * Normalize close icon color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_close_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_CLOSE_COLOR );
	}

	/**
	 * Normalize corner style.
	 *
	 * @param mixed $style Style.
	 */
	public function normalize_corner_style( $style ): string {
		if ( ! is_scalar( $style ) ) {
			return self::DEFAULT_CORNER_STYLE;
		}

		$style = sanitize_key( (string) $style );

		return array_key_exists( $style, $this->get_corner_styles() ) ? $style : self::DEFAULT_CORNER_STYLE;
	}

	/**
	 * Normalize campaign format.
	 *
	 * @param mixed $format Format.
	 */
	public function normalize_campaign_format( $format ): string {
		if ( ! is_scalar( $format ) ) {
			return self::DEFAULT_CAMPAIGN_FORMAT;
		}

		$format = sanitize_key( (string) $format );

		return array_key_exists( $format, $this->get_campaign_formats() ) ? $format : self::DEFAULT_CAMPAIGN_FORMAT;
	}

	/**
	 * Normalize button radius.
	 *
	 * @param mixed $radius Radius.
	 */
	public function normalize_button_radius( $radius ): string {
		if ( ! is_scalar( $radius ) ) {
			return self::DEFAULT_BUTTON_RADIUS;
		}

		$radius = sanitize_key( (string) $radius );

		if ( in_array( $radius, array( 'rounded', '11', '11px' ), true ) ) {
			return 'soft';
		}

		return array_key_exists( $radius, $this->get_button_radii() ) ? $radius : self::DEFAULT_BUTTON_RADIUS;
	}
}
