<?php
/**
 * Campaign image definitions and helpers.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign image values.
 */
final class CampaignImageService {
	public const DEFAULT_IMAGE_ID      = 0;
	public const DEFAULT_LAYOUT        = 'none';
	public const DEFAULT_POSITION      = 'center';
	public const DEFAULT_POSITION_X    = 50;
	public const DEFAULT_POSITION_Y    = 50;
	public const DEFAULT_OVERLAY       = 25;
	public const DEFAULT_OVERLAY_COLOR = '#101010';
	public const FALLBACK_LAYOUT       = 'background';

	/**
	 * Get available image layouts.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_layouts(): array {
		return array(
			'none'       => array(
				'label' => __( 'No image', 'bellepopups' ),
			),
			'background' => array(
				'label' => __( 'Background image', 'bellepopups' ),
			),
			'top'        => array(
				'label' => __( 'Top image', 'bellepopups' ),
			),
			'side'       => array(
				'label' => __( 'Side image', 'bellepopups' ),
			),
		);
	}

	/**
	 * Get image layout compatibility by campaign type.
	 *
	 * @return array<string, array{allowed:string[],fallbacks:array<string,string>,message:string}>
	 */
	public function get_layout_compatibility_matrix(): array {
		return array(
			'modal'           => array(
				'allowed'   => array( 'none', 'background', 'top', 'side' ),
				'fallbacks' => array(),
				'message'   => __( 'Centered popup supports background, top, and side images.', 'bellepopups' ),
			),
			'floating_banner' => array(
				'allowed'   => array( 'none', 'background', 'top', 'side' ),
				'fallbacks' => array(),
				'message'   => __( 'Floating banner supports background, top, and side images.', 'bellepopups' ),
			),
			'slide_in'        => array(
				'allowed'   => array( 'none', 'background', 'top', 'side' ),
				'fallbacks' => array(),
				'message'   => __( 'Side notice supports background, top, and side images.', 'bellepopups' ),
			),
			'top_bar'         => array(
				'allowed'   => array( 'none', 'background' ),
				'fallbacks' => array(
					'top'  => self::FALLBACK_LAYOUT,
					'side' => self::FALLBACK_LAYOUT,
				),
				'message'   => __( 'Top bar only supports a background image; top or side images will be shown as the background.', 'bellepopups' ),
			),
			'bottom_bar'      => array(
				'allowed'   => array( 'none', 'background' ),
				'fallbacks' => array(
					'top'  => self::FALLBACK_LAYOUT,
					'side' => self::FALLBACK_LAYOUT,
				),
				'message'   => __( 'Bottom bar only supports a background image; top or side images will be shown as the background.', 'bellepopups' ),
			),
			'compact_notice'  => array(
				'allowed'   => array( 'none', 'background' ),
				'fallbacks' => array(
					'top'  => self::FALLBACK_LAYOUT,
					'side' => self::FALLBACK_LAYOUT,
				),
				'message'   => __( 'Compact notice allows a background image, but not a top or side image.', 'bellepopups' ),
			),
		);
	}

	/**
	 * Normalize an image layout for the effective campaign type.
	 *
	 * @param mixed $layout Layout.
	 * @param mixed $type Campaign type.
	 */
	public function normalize_layout_for_type( $layout, $type ): string {
		$layout = $this->normalize_layout( $layout );
		$type   = is_scalar( $type ) ? sanitize_key( (string) $type ) : 'modal';
		$matrix = $this->get_layout_compatibility_matrix();
		$rule   = $matrix[ $type ] ?? $matrix['modal'];

		if ( in_array( $layout, $rule['allowed'], true ) ) {
			return $layout;
		}

		return $rule['fallbacks'][ $layout ] ?? self::DEFAULT_LAYOUT;
	}

	/**
	 * Build admin-safe compatibility data for JavaScript.
	 *
	 * @return array<string, array{label:string,allowed:string[],fallbacks:array<string,string>,message:string}>
	 */
	public function get_layout_compatibility_for_admin(): array {
		$matrix = $this->get_layout_compatibility_matrix();
		$labels = array(
			'modal'           => __( 'Centered popup', 'bellepopups' ),
			'top_bar'         => __( 'Top bar', 'bellepopups' ),
			'bottom_bar'      => __( 'Bottom bar', 'bellepopups' ),
			'floating_banner' => __( 'Floating banner', 'bellepopups' ),
			'slide_in'        => __( 'Side notice', 'bellepopups' ),
			'compact_notice'  => __( 'Compact notice', 'bellepopups' ),
		);

		foreach ( $matrix as $type => $rule ) {
			$matrix[ $type ]['label'] = $labels[ $type ] ?? $type;
		}

		return $matrix;
	}

	/**
	 * Get available image positions.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_positions(): array {
		return array(
			'center' => array(
				'label' => __( 'Centered', 'bellepopups' ),
			),
			'left'   => array(
				'label' => __( 'Left', 'bellepopups' ),
			),
			'right'  => array(
				'label' => __( 'Right', 'bellepopups' ),
			),
		);
	}

	/**
	 * Normalize an attachment ID and ensure it points to an image.
	 *
	 * @param mixed $image_id Image id.
	 */
	public function normalize_image_id( $image_id ): int {
		$image_id = is_numeric( $image_id ) ? absint( $image_id ) : 0;

		if ( $image_id <= 0 ) {
			return self::DEFAULT_IMAGE_ID;
		}

		$post = get_post( $image_id );

		if ( ! $post || 'attachment' !== $post->post_type || ! wp_attachment_is_image( $image_id ) ) {
			return self::DEFAULT_IMAGE_ID;
		}

		return $image_id;
	}

	/**
	 * Normalize image layout.
	 *
	 * @param mixed $layout Layout.
	 */
	public function normalize_layout( $layout ): string {
		if ( ! is_scalar( $layout ) ) {
			return self::DEFAULT_LAYOUT;
		}

		$layout = sanitize_key( (string) $layout );

		return array_key_exists( $layout, $this->get_layouts() ) ? $layout : self::DEFAULT_LAYOUT;
	}

	/**
	 * Normalize image position.
	 *
	 * @param mixed $position Position.
	 */
	public function normalize_position( $position ): string {
		if ( ! is_scalar( $position ) ) {
			return self::DEFAULT_POSITION;
		}

		$position = sanitize_key( (string) $position );

		return array_key_exists( $position, $this->get_positions() ) ? $position : self::DEFAULT_POSITION;
	}

	/**
	 * Normalize horizontal image position.
	 *
	 * @param mixed $position_x Horizontal position percentage.
	 */
	public function normalize_position_x( $position_x ): int {
		if ( ! is_scalar( $position_x ) || '' === trim( (string) $position_x ) || ! is_numeric( $position_x ) ) {
			return self::DEFAULT_POSITION_X;
		}

		return max( 0, min( 100, (int) $position_x ) );
	}

	/**
	 * Normalize vertical image position.
	 *
	 * @param mixed $position_y Vertical position percentage.
	 */
	public function normalize_position_y( $position_y ): int {
		if ( ! is_scalar( $position_y ) || '' === trim( (string) $position_y ) || ! is_numeric( $position_y ) ) {
			return self::DEFAULT_POSITION_Y;
		}

		return max( 0, min( 100, (int) $position_y ) );
	}

	/**
	 * Map the legacy left/center/right position to a percentage.
	 *
	 * @param mixed $position Legacy position.
	 */
	public function position_to_x( $position ): int {
		$position = $this->normalize_position( $position );

		if ( 'left' === $position ) {
			return 0;
		}

		if ( 'right' === $position ) {
			return 100;
		}

		return self::DEFAULT_POSITION_X;
	}

	/**
	 * Map a percentage to the closest legacy position label.
	 *
	 * @param mixed $position_x Horizontal position percentage.
	 */
	public function x_to_position( $position_x ): string {
		$position_x = $this->normalize_position_x( $position_x );

		if ( $position_x <= 25 ) {
			return 'left';
		}

		if ( $position_x >= 75 ) {
			return 'right';
		}

		return self::DEFAULT_POSITION;
	}

	/**
	 * Normalize overlay opacity.
	 *
	 * @param mixed $overlay Overlay.
	 */
	public function normalize_overlay( $overlay ): int {
		if ( ! is_numeric( $overlay ) ) {
			return self::DEFAULT_OVERLAY;
		}

		return max( 0, min( 80, absint( $overlay ) ) );
	}

	/**
	 * Normalize overlay color.
	 *
	 * @param mixed $color Color.
	 */
	public function normalize_overlay_color( $color ): string {
		if ( ! is_scalar( $color ) ) {
			return self::DEFAULT_OVERLAY_COLOR;
		}

		$color = strtolower( trim( (string) $color ) );

		return 1 === preg_match( '/^#[0-9a-f]{6}$/', $color ) ? $color : self::DEFAULT_OVERLAY_COLOR;
	}

	/**
	 * Get safe image data for admin preview or frontend rendering.
	 *
	 * @param int $image_id Image id.
	 *
	 * @return array{url:string,thumb:string,alt:string}
	 */
	public function get_image_data( int $image_id ): array {
		$image_id = $this->normalize_image_id( $image_id );

		if ( 0 === $image_id ) {
			return array(
				'url'   => '',
				'thumb' => '',
				'alt'   => '',
			);
		}

		$large        = wp_get_attachment_image_src( $image_id, 'medium_large' );
		$thumb        = wp_get_attachment_image_src( $image_id, 'thumbnail' );
		$alt          = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		$fallback_url = wp_get_attachment_url( $image_id );

		return array(
			'url'   => is_array( $large ) ? (string) $large[0] : ( is_string( $fallback_url ) ? $fallback_url : '' ),
			'thumb' => is_array( $thumb ) ? (string) $thumb[0] : ( is_array( $large ) ? (string) $large[0] : ( is_string( $fallback_url ) ? $fallback_url : '' ) ),
			'alt'   => is_scalar( $alt ) ? sanitize_text_field( (string) $alt ) : '',
		);
	}
}
