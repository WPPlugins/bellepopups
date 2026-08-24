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
	public const DEFAULT_HIGHLIGHT_COLOR   = '#d0963f';
	public const DEFAULT_CORNER_STYLE      = 'soft';
	public const DEFAULT_CAMPAIGN_FORMAT   = 'auto';
	public const DEFAULT_BUTTON_RADIUS     = 'soft';
	public const DEFAULT_STYLE_PRESET      = 'minimalist';
	public const DEFAULT_SPACING_PRESET    = 'balanced';
	public const DEFAULT_TYPOGRAPHY_PRESET = 'balanced';
	public const DEFAULT_ANIMATION         = 'fade';
	public const DEFAULT_TEXT_ALIGNMENT    = 'left';
	public const DEFAULT_HIGHLIGHT_SIZE    = 88;
	public const MIN_HIGHLIGHT_SIZE        = 64;
	public const MAX_HIGHLIGHT_SIZE        = 112;
	public const DEFAULT_HIGHLIGHT_WEIGHT  = 'bold';
	public const LEGACY_VALUE              = 'legacy';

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
	 * Get intentionally limited visual presets for new campaigns.
	 *
	 * Presets contain appearance values only. They never include campaign
	 * content, links, status, targeting, timing, or frequency data.
	 *
	 * @return array<string, array{label:string,description:string,values:array<string,string|int>}>
	 */
	public function get_style_presets(): array {
		return array(
			'minimalist' => array(
				'label'       => __( 'Minimalist', 'bellepopups' ),
				'description' => __( 'Clean, neutral, and easy to adapt to any website.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#ffffff',
					'title_color'       => '#101010',
					'text_color'        => '#333333',
					'accent_color'      => '#101010',
					'button_text_color' => '#ffffff',
					'close_color'       => '#101010',
					'corner_style'      => 'soft',
					'button_radius'     => 'soft',
					'spacing_preset'    => 'balanced',
					'typography_preset' => 'balanced',
					'image_overlay'     => 20,
				),
			),
			'elegant'    => array(
				'label'       => __( 'Elegant', 'bellepopups' ),
				'description' => __( 'Warm neutrals, generous spacing, and a refined composition.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#fffaf4',
					'title_color'       => '#3b2a23',
					'text_color'        => '#5d463b',
					'accent_color'      => '#8f5f4a',
					'button_text_color' => '#ffffff',
					'close_color'       => '#3b2a23',
					'corner_style'      => 'rounded',
					'button_radius'     => 'pill',
					'spacing_preset'    => 'spacious',
					'typography_preset' => 'editorial',
					'image_overlay'     => 30,
				),
			),
			'editorial'  => array(
				'label'       => __( 'Editorial', 'bellepopups' ),
				'description' => __( 'Strong text contrast with restrained, magazine-inspired details.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#f7eef2',
					'title_color'       => '#402033',
					'text_color'        => '#664759',
					'accent_color'      => '#7f2948',
					'button_text_color' => '#ffffff',
					'close_color'       => '#402033',
					'corner_style'      => 'square',
					'button_radius'     => 'soft',
					'spacing_preset'    => 'balanced',
					'typography_preset' => 'editorial',
					'image_overlay'     => 25,
				),
			),
			'premium'    => array(
				'label'       => __( 'Premium', 'bellepopups' ),
				'description' => __( 'Dark, polished, and suitable for a high-value offer.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#161616',
					'title_color'       => '#ffffff',
					'text_color'        => '#e6e6e6',
					'accent_color'      => '#d6b36a',
					'button_text_color' => '#161616',
					'close_color'       => '#ffffff',
					'corner_style'      => 'rounded',
					'button_radius'     => 'pill',
					'spacing_preset'    => 'spacious',
					'typography_preset' => 'impact',
					'image_overlay'     => 40,
				),
			),
			'warm'       => array(
				'label'       => __( 'Relaxing', 'bellepopups' ),
				'description' => __( 'Soft green tones for calm, welcoming messages.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#f5fbfb',
					'title_color'       => '#123f42',
					'text_color'        => '#355b5d',
					'accent_color'      => '#0b686b',
					'button_text_color' => '#ffffff',
					'close_color'       => '#123f42',
					'corner_style'      => 'soft',
					'button_radius'     => 'soft',
					'spacing_preset'    => 'balanced',
					'typography_preset' => 'compact',
					'image_overlay'     => 20,
				),
			),
			'clinical'   => array(
				'label'       => __( 'Clinical', 'bellepopups' ),
				'description' => __( 'Calm, precise, and trustworthy for health and professional services.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#eef6ff',
					'title_color'       => '#12365a',
					'text_color'        => '#3a5872',
					'accent_color'      => '#1769aa',
					'button_text_color' => '#ffffff',
					'close_color'       => '#12365a',
					'corner_style'      => 'soft',
					'button_radius'     => 'soft',
					'spacing_preset'    => 'balanced',
					'typography_preset' => 'compact',
					'image_overlay'     => 20,
				),
			),
			'dark'       => array(
				'label'       => __( 'Dark', 'bellepopups' ),
				'description' => __( 'High-contrast dark surface with a clear, modern action.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#17191d',
					'title_color'       => '#ffffff',
					'text_color'        => '#e2e6ec',
					'accent_color'      => '#7cc4ff',
					'button_text_color' => '#101820',
					'close_color'       => '#ffffff',
					'corner_style'      => 'soft',
					'button_radius'     => 'soft',
					'spacing_preset'    => 'balanced',
					'typography_preset' => 'balanced',
					'image_overlay'     => 45,
				),
			),
			'impact'     => array(
				'label'       => __( 'Impact', 'bellepopups' ),
				'description' => __( 'Direct, compact, and designed for an important time-sensitive action.', 'bellepopups' ),
				'values'      => array(
					'bg_color'          => '#f1ecff',
					'title_color'       => '#2f1b56',
					'text_color'        => '#574576',
					'accent_color'      => '#5b35a5',
					'button_text_color' => '#ffffff',
					'close_color'       => '#2f1b56',
					'corner_style'      => 'square',
					'button_radius'     => 'pill',
					'spacing_preset'    => 'compact',
					'typography_preset' => 'impact',
					'image_overlay'     => 30,
				),
			),
		);
	}

	/**
	 * Get the controlled spacing presets.
	 *
	 * @return array<string, array{label:string,description:string}>
	 */
	public function get_spacing_presets(): array {
		return array(
			'compact'  => array(
				'label'       => __( 'Compact', 'bellepopups' ),
				'description' => __( 'Less space for short, direct notices.', 'bellepopups' ),
			),
			'balanced' => array(
				'label'       => __( 'Balanced', 'bellepopups' ),
				'description' => __( 'Comfortable spacing for most campaigns.', 'bellepopups' ),
			),
			'spacious' => array(
				'label'       => __( 'Spacious', 'bellepopups' ),
				'description' => __( 'More breathing room for premium or editorial messages.', 'bellepopups' ),
			),
		);
	}

	/**
	 * Get the controlled typography presets.
	 *
	 * @return array<string, array{label:string,description:string}>
	 */
	public function get_typography_presets(): array {
		return array(
			'compact'   => array(
				'label'       => __( 'Compact', 'bellepopups' ),
				'description' => __( 'Appropriate for notices and bars.', 'bellepopups' ),
			),
			'balanced'  => array(
				'label'       => __( 'Balanced', 'bellepopups' ),
				'description' => __( 'Appropriate for most campaigns.', 'bellepopups' ),
			),
			'editorial' => array(
				'label'       => __( 'Editorial', 'bellepopups' ),
				'description' => __( 'More expressive title and relaxed body text.', 'bellepopups' ),
			),
			'impact'    => array(
				'label'       => __( 'Impact', 'bellepopups' ),
				'description' => __( 'Stronger title for a short, focused message.', 'bellepopups' ),
			),
		);
	}

	/**
	 * Get the three responsive promotional offer sizes.
	 *
	 * The desktop values make the offer a genuine focal point while tablet and
	 * mobile values preserve that emphasis without clipping six characters.
	 *
	 * @return array<int, array{label:string,description:string,desktop:int,tablet:int,mobile:int}>
	 */
	public function get_highlight_sizes(): array {
		return array(
			64  => array(
				'label'       => __( 'Compact', 'bellepopups' ),
				'description' => __( 'Visible without dominating the message.', 'bellepopups' ),
				'desktop'     => 64,
				'tablet'      => 52,
				'mobile'      => 42,
			),
			88  => array(
				'label'       => __( 'Featured', 'bellepopups' ),
				'description' => __( 'Balanced for most discounts.', 'bellepopups' ),
				'desktop'     => 88,
				'tablet'      => 70,
				'mobile'      => 56,
			),
			112 => array(
				'label'       => __( 'Impact', 'bellepopups' ),
				'description' => __( 'Maximum emphasis for a short offer.', 'bellepopups' ),
				'desktop'     => 112,
				'tablet'      => 88,
				'mobile'      => 68,
			),
		);
	}

	/**
	 * Get the controlled promotional offer weights.
	 *
	 * @return array<string, array{label:string,description:string,value:int}>
	 */
	public function get_highlight_weights(): array {
		return array(
			'regular'  => array(
				'label'       => __( 'Regular', 'bellepopups' ),
				'description' => __( 'A lighter, editorial presence.', 'bellepopups' ),
				'value'       => 500,
			),
			'semibold' => array(
				'label'       => __( 'Semibold', 'bellepopups' ),
				'description' => __( 'Clear emphasis without excessive weight.', 'bellepopups' ),
				'value'       => 700,
			),
			'bold'     => array(
				'label'       => __( 'Bold', 'bellepopups' ),
				'description' => __( 'Strong emphasis for promotional campaigns.', 'bellepopups' ),
				'value'       => 850,
			),
		);
	}

	/**
	 * Get the controlled entrance animations.
	 *
	 * @return array<string, array{label:string,description:string}>
	 */
	public function get_animations(): array {
		return array(
			'none'  => array(
				'label'       => __( 'None', 'bellepopups' ),
				'description' => __( 'Shows immediately without movement.', 'bellepopups' ),
			),
			'fade'  => array(
				'label'       => __( 'Fade', 'bellepopups' ),
				'description' => __( 'A discreet opacity transition.', 'bellepopups' ),
			),
			'slide' => array(
				'label'       => __( 'Slide', 'bellepopups' ),
				'description' => __( 'A short movement based on the notice position.', 'bellepopups' ),
			),
			'zoom'  => array(
				'label'       => __( 'Soft zoom', 'bellepopups' ),
				'description' => __( 'A subtle scale transition for focused messages.', 'bellepopups' ),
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
	 * Normalize promotional highlight color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_highlight_color( $color ): string {
		return $this->normalize_hex_color( $color, self::DEFAULT_HIGHLIGHT_COLOR );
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

	/**
	 * Normalize a visual preset, retaining explicit legacy/custom values.
	 *
	 * @param mixed $preset Preset candidate.
	 */
	public function normalize_style_preset( $preset ): string {
		$preset = is_scalar( $preset ) ? sanitize_key( (string) $preset ) : '';
		return array_key_exists( $preset, $this->get_style_presets() ) || in_array( $preset, array( 'custom', self::LEGACY_VALUE ), true ) ? $preset : self::DEFAULT_STYLE_PRESET;
	}

	/**
	 * Normalize a spacing preset.
	 *
	 * @param mixed $preset Preset candidate.
	 */
	public function normalize_spacing_preset( $preset ): string {
		$preset = is_scalar( $preset ) ? sanitize_key( (string) $preset ) : '';
		return array_key_exists( $preset, $this->get_spacing_presets() ) || self::LEGACY_VALUE === $preset ? $preset : self::DEFAULT_SPACING_PRESET;
	}

	/**
	 * Normalize a typography preset.
	 *
	 * @param mixed $preset Preset candidate.
	 */
	public function normalize_typography_preset( $preset ): string {
		$preset = is_scalar( $preset ) ? sanitize_key( (string) $preset ) : '';
		return array_key_exists( $preset, $this->get_typography_presets() ) || self::LEGACY_VALUE === $preset ? $preset : self::DEFAULT_TYPOGRAPHY_PRESET;
	}

	/**
	 * Normalize the optional promotional highlight size.
	 *
	 * @param mixed $size Size candidate in pixels.
	 */
	public function normalize_highlight_size( $size ): int {
		if ( ! is_numeric( $size ) ) {
			return self::DEFAULT_HIGHLIGHT_SIZE;
		}

		$size      = (int) $size;
		$available = array_keys( $this->get_highlight_sizes() );
		$closest   = self::DEFAULT_HIGHLIGHT_SIZE;
		$distance  = PHP_INT_MAX;

		foreach ( $available as $candidate ) {
			$candidate_distance = abs( $size - $candidate );

			if ( $candidate_distance < $distance ) {
				$closest  = $candidate;
				$distance = $candidate_distance;
			}
		}

		return $closest;
	}

	/**
	 * Get responsive pixel values for a promotional offer size.
	 *
	 * @param mixed $size Size candidate.
	 * @return array{desktop:int,tablet:int,mobile:int}
	 */
	public function get_highlight_size_values( $size ): array {
		$normalized = $this->normalize_highlight_size( $size );
		$option     = $this->get_highlight_sizes()[ $normalized ];

		return array(
			'desktop' => $option['desktop'],
			'tablet'  => $option['tablet'],
			'mobile'  => $option['mobile'],
		);
	}

	/**
	 * Normalize the promotional offer weight.
	 *
	 * @param mixed $weight Weight candidate.
	 */
	public function normalize_highlight_weight( $weight ): string {
		$weight = is_scalar( $weight ) ? sanitize_key( (string) $weight ) : '';

		return array_key_exists( $weight, $this->get_highlight_weights() ) ? $weight : self::DEFAULT_HIGHLIGHT_WEIGHT;
	}

	/**
	 * Get the numeric CSS weight for a promotional offer.
	 *
	 * @param mixed $weight Weight candidate.
	 */
	public function get_highlight_weight_value( $weight ): int {
		$normalized = $this->normalize_highlight_weight( $weight );

		return $this->get_highlight_weights()[ $normalized ]['value'];
	}

	/**
	 * Get the controlled content alignments.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_text_alignments(): array {
		return array(
			'left'   => array( 'label' => __( 'Left', 'bellepopups' ) ),
			'center' => array( 'label' => __( 'Center', 'bellepopups' ) ),
			'right'  => array( 'label' => __( 'Right', 'bellepopups' ) ),
		);
	}

	/**
	 * Normalize a controlled content alignment.
	 *
	 * @param mixed $alignment Alignment candidate.
	 */
	public function normalize_text_alignment( $alignment ): string {
		$alignment = is_scalar( $alignment ) ? sanitize_key( (string) $alignment ) : '';

		return array_key_exists( $alignment, $this->get_text_alignments() ) ? $alignment : self::DEFAULT_TEXT_ALIGNMENT;
	}

	/**
	 * Normalize a controlled entrance animation.
	 *
	 * @param mixed $animation Animation candidate.
	 */
	public function normalize_animation( $animation ): string {
		$animation = is_scalar( $animation ) ? sanitize_key( (string) $animation ) : '';
		return array_key_exists( $animation, $this->get_animations() ) || self::LEGACY_VALUE === $animation ? $animation : self::DEFAULT_ANIMATION;
	}
}
