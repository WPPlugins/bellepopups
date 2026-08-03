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
	public const DEFAULT_TITLE_COLOR       = '#101010';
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
		if ( 0 === strpos( $color, '#' ) ) {
			$color = substr( $color, 1 );
		}

		if ( 1 === preg_match( '/^[0-9a-f]{3}$/', $color ) ) {
			$color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
		}

		if ( 1 === preg_match( '/^[0-9a-f]{6}$/', $color ) ) {
			return '#' . $color;
		}

		return $default_value;
	}

	/**
	 * Derive a deterministic hover color from a campaign accent.
	 *
	 * The result stays in the same hue family by mixing the saved accent with
	 * 16 percent black, so a custom brand color never falls back to plugin gold.
	 *
	 * @param mixed $color Accent color.
	 */
	public function derive_hover_color( $color ): string {
		$color = $this->normalize_accent_color( $color );
		$red   = (int) round( hexdec( substr( $color, 1, 2 ) ) * 0.84 );
		$green = (int) round( hexdec( substr( $color, 3, 2 ) ) * 0.84 );
		$blue  = (int) round( hexdec( substr( $color, 5, 2 ) ) * 0.84 );

		return sprintf( '#%02x%02x%02x', $red, $green, $blue );
	}

	/**
	 * Get the canonical color tokens used by every render surface.
	 *
	 * @param mixed $background Surface color.
	 * @param mixed $text Body text color.
	 * @param mixed $accent Button background color.
	 * @param mixed $button_text Button text color.
	 * @param mixed $close Close icon color.
	 * @param mixed $overlay Image overlay color.
	 * @param mixed $title Title color. Falls back to body text for existing campaigns.
	 * @return array<string, string>
	 */
	public function get_color_tokens( $background, $text, $accent, $button_text, $close, $overlay = '#101010', $title = '' ): array {
		$background  = $this->normalize_bg_color( $background );
		$text        = $this->normalize_text_color( $text );
		$title_value = is_scalar( $title ) ? trim( (string) $title ) : '';
		$title       = '' === $title_value ? $text : $this->normalize_title_color( $title );
		$accent      = $this->normalize_accent_color( $accent );
		$button_text = $this->normalize_button_text_color( $button_text );
		$close       = $this->normalize_close_color( $close );
		$overlay     = $this->normalize_hex_color( $overlay, '#101010' );
		$hover       = $this->derive_hover_color( $accent );

		return array(
			'--bellepopups-token-surface'           => $background,
			'--bellepopups-token-title'             => $title,
			'--bellepopups-token-body'              => $text,
			'--bellepopups-token-close'             => $close,
			'--bellepopups-token-overlay'           => $overlay,
			'--bellepopups-token-button-bg'         => $accent,
			'--bellepopups-token-button-text'       => $button_text,
			'--bellepopups-token-button-hover-bg'   => $hover,
			'--bellepopups-token-button-hover-text' => $button_text,
			'--bellepopups-token-focus-ring'        => $accent,
			'--bellepopups-token-border'            => '#dedede',
		);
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
	 * Normalize title color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_title_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_TITLE_COLOR );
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
