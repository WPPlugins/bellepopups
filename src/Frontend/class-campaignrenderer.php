<?php
/**
 * Frontend campaign renderer.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

use BellePopups\Domain\Campaign;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\VisualStyleService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign renderer.
 */
final class CampaignRenderer {
	/**
	 * Campaign type definitions.
	 *
	 * @var CampaignTypeService
	 * @param CampaignTypeService $type_service Type service.
	 * @param DeviceRulesService $device_rules_service Device rules service.
	 * @param CampaignImageService $campaign_image_service Campaign image service.
	 * @param VisualStyleService $visual_style_service Visual style service.
	 */
	private CampaignTypeService $type_service;

	/**
	 * Device rule definitions.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Campaign image definitions.
	 *
	 * @var CampaignImageService
	 */
	private CampaignImageService $campaign_image_service;

	/**
	 * Visual style definitions.
	 *
	 * @var VisualStyleService
	 */
	private VisualStyleService $visual_style_service;

	/**
	 * Campaigns selected for rendering.
	 *
	 * @var Campaign[]
	 */
	private array $campaigns = array();

	/**
	 * Constructor.
	 *
	 * @param CampaignTypeService  $type_service Campaign type service.
	 * @param DeviceRulesService   $device_rules_service Device rules service.
	 * @param CampaignImageService $campaign_image_service Campaign image service.
	 * @param VisualStyleService   $visual_style_service Visual style service.
	 */
	public function __construct( CampaignTypeService $type_service, DeviceRulesService $device_rules_service, CampaignImageService $campaign_image_service, VisualStyleService $visual_style_service ) {
		$this->type_service           = $type_service;
		$this->device_rules_service   = $device_rules_service;
		$this->campaign_image_service = $campaign_image_service;
		$this->visual_style_service   = $visual_style_service;
	}

	/**
	 * Set campaigns to render.
	 *
	 * @param Campaign[] $campaigns Campaigns.
	 */
	public function set_campaigns( array $campaigns ): void {
		$this->campaigns = $campaigns;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp_footer', array( $this, 'render' ) );
	}

	/**
	 * Render selected campaigns.
	 */
	public function render(): void {
		if ( empty( $this->campaigns ) ) {
			return;
		}

		echo '<div class="bellepopups-campaigns" aria-live="polite">';

		foreach ( $this->campaigns as $index => $campaign ) {
			$this->render_campaign( $campaign, (int) $index );
		}

		echo '</div>';
	}

	/**
	 * Render one campaign.
	 *
	 * @param Campaign $campaign Campaign.
	 * @param int      $index Index.
	 */
	private function render_campaign( Campaign $campaign, int $index ): void {
		$type         = $this->type_service->normalize( $campaign->get_type() );
		$device_scope = $this->device_rules_service->normalize_scope( $campaign->get_device_scope() );

		if ( ( 'active' !== $campaign->get_status() && ! PreviewController::is_preview_request() ) || '' === trim( $campaign->get_message() ) ) {
			return;
		}

		$button_text         = trim( $campaign->get_button_text() );
		$button_url          = esc_url( trim( $campaign->get_button_url() ) );
		$button_target       = $campaign->get_button_target();
		$has_button          = $campaign->is_button_enabled() && '' !== $button_url;
		$button_label        = '' !== $button_text ? $button_text : __( 'Learn more', 'bellepopups' );
		$top_label           = trim( $campaign->get_top_label() );
		$show_top_label      = '' !== $top_label && ! in_array( $type, array( 'top_bar', 'bottom_bar', 'compact_notice' ), true );
		$image_data          = $this->campaign_image_service->get_image_data( $campaign->get_image_id() );
		$has_image           = '' !== $image_data['url'];
		$image_layout        = $has_image ? $this->campaign_image_service->normalize_layout_for_type( $campaign->get_image_layout(), $type ) : 'none';
		$image_position_x    = $this->campaign_image_service->normalize_position_x( $campaign->get_image_position_x() );
		$image_position_y    = $this->campaign_image_service->normalize_position_y( $campaign->get_image_position_y() );
		$has_background      = $has_image && 'background' === $image_layout;
		$image_overlay       = $has_background ? $this->campaign_image_service->normalize_overlay( $campaign->get_image_overlay() ) : 0;
		$image_overlay_color = $has_background ? $this->campaign_image_service->normalize_overlay_color( $campaign->get_image_overlay_color() ) : '';
		$campaign_format     = $this->get_effective_format( $type, $campaign->get_campaign_format(), $image_layout );
		$button_radius       = $this->normalize_button_radius( $campaign->get_button_radius() );

		$label_id = 'bellepopups-campaign-message-' . $campaign->get_id();
		$class    = 'bellepopups-campaign bellepopups-campaign--pending bellepopups-campaign--' . str_replace( '_', '-', $type ) . ' bellepopups-campaign--corners-' . $campaign->get_corner_style() . ' bellepopups-campaign--format-' . $campaign_format . ' bellepopups-campaign--button-' . $button_radius . ' bellepopups-campaign--device-' . $device_scope;

		if ( $has_image && 'none' !== $image_layout ) {
			$class .= ' bellepopups-campaign--has-image bellepopups-campaign--image-' . $image_layout;
		}

		$is_modal    = 'modal' === $type;
		$style_parts = array(
			sprintf( '--bellepopups-index: %d', max( 0, $index ) ),
			sprintf( '--bellepopups-campaign-bg: %s', $campaign->get_bg_color() ),
			sprintf( '--bellepopups-campaign-text: %s', $campaign->get_text_color() ),
			sprintf( '--bellepopups-campaign-accent: %s', $campaign->get_accent_color() ),
			sprintf( '--bellepopups-campaign-button-text: %s', $campaign->get_button_text_color() ),
			sprintf( '--bellepopups-campaign-close-color: %s', $campaign->get_close_color() ),
			sprintf( '--bellepopups-campaign-border-radius: %s', $this->visual_style_service->get_corner_radius( $campaign->get_corner_style() ) ),
		);

		if ( $has_image && 'none' !== $image_layout ) {
			$style_parts[] = sprintf( '--bellepopups-campaign-image-position-x: %s%%', (string) $image_position_x );
			$style_parts[] = sprintf( '--bellepopups-campaign-image-position-y: %s%%', (string) $image_position_y );
		}

		if ( $has_background ) {
			$style_parts[] = sprintf( '--bellepopups-campaign-image: url(%s)', esc_url( $image_data['url'] ) );
			$style_parts[] = sprintf( '--bellepopups-campaign-overlay-color: %s', $image_overlay_color );
			$style_parts[] = sprintf( '--bellepopups-campaign-overlay-opacity: %s', (string) ( $image_overlay / 100 ) );
		}

		$style = implode( '; ', $style_parts ) . ';';

		printf(
			'<section class="%1$s" data-bellepopups-campaign="%2$s" data-bellepopups-id="%2$s" data-bellepopups-device="%11$s" data-bellepopups-trigger="%6$s" data-bellepopups-delay="%7$s" data-bellepopups-scroll="%8$s" data-bellepopups-frequency="%9$s" data-bellepopups-frequency-days="%10$s" data-bellepopups-role="%3$s" data-bellepopups-label-id="%4$s" aria-hidden="true" style="%5$s" hidden>',
			esc_attr( $class ),
			esc_attr( (string) $campaign->get_id() ),
			esc_attr( $is_modal ? 'dialog' : 'status' ),
			esc_attr( $is_modal ? $label_id : '' ),
			esc_attr( $style ),
			esc_attr( $campaign->get_trigger_type() ),
			esc_attr( (string) $campaign->get_delay_seconds() ),
			esc_attr( (string) $campaign->get_scroll_percent() ),
			esc_attr( $campaign->get_frequency_type() ),
			esc_attr( (string) $campaign->get_frequency_days() ),
			esc_attr( $device_scope )
		);

		if ( $has_background ) {
			echo '<span class="bellepopups-campaign__image-overlay" aria-hidden="true"></span>';
		} elseif ( $has_image && 'none' !== $image_layout ) {
			echo '<span class="bellepopups-campaign__image" aria-hidden="true">';
			echo '<img src="' . esc_url( $image_data['url'] ) . '" alt="' . esc_attr( $image_data['alt'] ) . '" loading="lazy" decoding="async" />';
			echo '</span>';
		}

		echo '<div class="bellepopups-campaign__content">';

		if ( $show_top_label ) {
			echo '<p class="bellepopups-campaign__top-label">' . esc_html( $top_label ) . '</p>';
		}

		echo '<p id="' . esc_attr( $label_id ) . '" class="bellepopups-campaign__message">' . esc_html( $campaign->get_message() ) . '</p>';

		if ( '' !== trim( $campaign->get_trust_text() ) ) {
			echo '<p class="bellepopups-campaign__trust">' . esc_html( $campaign->get_trust_text() ) . '</p>';
		}

		if ( $has_button ) {
			if ( 'new' === $button_target ) {
				echo '<a class="bellepopups-campaign__button" href="' . esc_url( $button_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $button_label ) . '</a>';
			} else {
				echo '<a class="bellepopups-campaign__button" href="' . esc_url( $button_url ) . '">' . esc_html( $button_label ) . '</a>';
			}
		}

		echo '<button class="bellepopups-campaign__close" type="button" aria-label="' . esc_attr__( 'Close campaign', 'bellepopups' ) . '" data-bellepopups-close>';
		echo '<span aria-hidden="true">&times;</span>';
		echo '</button>';
		echo '</div>';
		echo '</section>';
	}

	/**
	 * Keep complex positions compact and let bars use their own proportions.
	 *
	 * @param string $type Type.
	 * @param string $format Format.
	 * @param string $image_layout Image layout.
	 */
	private function get_effective_format( string $type, string $format, string $image_layout ): string {
		$format = $this->normalize_campaign_format( $format );

		if ( in_array( $type, array( 'top_bar', 'bottom_bar', 'compact_notice' ), true ) ) {
			return 'auto';
		}

		if ( 'auto' !== $format ) {
			return $format;
		}

		if ( 'side' === $image_layout ) {
			return 'horizontal';
		}

		if ( 'top' === $image_layout ) {
			return 'vertical';
		}

		return 'auto';
	}

	/**
	 * Normalize campaign format.
	 *
	 * @param string $format Format.
	 */
	private function normalize_campaign_format( string $format ): string {
		return in_array( $format, array( 'auto', 'square', 'horizontal', 'vertical' ), true ) ? $format : 'auto';
	}

	/**
	 * Normalize button radius.
	 *
	 * @param string $radius Radius.
	 */
	private function normalize_button_radius( string $radius ): string {
		return in_array( $radius, array( 'square', 'soft', 'pill' ), true ) ? $radius : 'soft';
	}
}
