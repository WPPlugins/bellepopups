<?php
/**
 * Frontend campaign renderer.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

use BellePopups\Domain\Campaign;
use BellePopups\Rendering\CampaignRenderContext;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\ImageFramingService;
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
	 * Shared responsive image framing.
	 *
	 * @var ImageFramingService
	 */
	private ImageFramingService $image_framing_service;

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
	 * @param ImageFramingService  $image_framing_service Shared responsive image framing.
	 */
	public function __construct( CampaignTypeService $type_service, DeviceRulesService $device_rules_service, CampaignImageService $campaign_image_service, VisualStyleService $visual_style_service, ImageFramingService $image_framing_service ) {
		$this->type_service           = $type_service;
		$this->device_rules_service   = $device_rules_service;
		$this->campaign_image_service = $campaign_image_service;
		$this->visual_style_service   = $visual_style_service;
		$this->image_framing_service  = $image_framing_service;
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
	 * Determine whether a campaign has a complete, safe CTA.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	public function has_renderable_button( Campaign $campaign ): bool {
		$button_url = esc_url( trim( $campaign->get_button_url() ), array( 'http', 'https' ) );

		return $campaign->is_button_enabled()
			&& '' !== trim( $campaign->get_button_text() )
			&& '' !== $button_url
			&& false !== wp_http_validate_url( $button_url );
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
			$context = PreviewController::is_preview_request() ? CampaignRenderContext::preview( (int) $index ) : CampaignRenderContext::frontend( (int) $index );
			echo $this->render_campaign( $campaign, $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes every dynamic value.
		}

		echo '</div>';
	}

	/**
	 * Render one campaign.
	 *
	 * @param Campaign              $campaign Campaign.
	 * @param CampaignRenderContext $context Render context.
	 * @return string
	 */
	public function render_campaign( Campaign $campaign, CampaignRenderContext $context ): string {
		$type         = $this->type_service->normalize( $campaign->get_type() );
		$device_scope = $this->device_rules_service->normalize_scope( $campaign->get_device_scope() );

		if ( CampaignRenderContext::MODE_FRONTEND === $context->get_mode() && ( 'active' !== $campaign->get_status() && ! PreviewController::is_preview_request() ) ) {
			return '';
		}

		$button_text         = trim( $campaign->get_button_text() );
		$button_url          = esc_url( trim( $campaign->get_button_url() ), array( 'http', 'https' ) );
		$button_target       = $campaign->get_button_target();
		$has_button          = $this->has_renderable_button( $campaign );
		$button_label        = $button_text;
		$top_label           = trim( $campaign->get_top_label() );
		$show_top_label      = '' !== $top_label && ! in_array( $type, array( 'top_bar', 'bottom_bar', 'compact_notice' ), true );
		$highlight_text      = trim( $campaign->get_highlight_text() );
		$show_highlight      = '' !== $highlight_text && ! in_array( $type, array( 'top_bar', 'bottom_bar', 'compact_notice' ), true );
		$highlight_sizes     = $this->visual_style_service->get_highlight_size_values( $campaign->get_highlight_size() );
		$highlight_color     = $this->visual_style_service->normalize_highlight_color( $campaign->get_highlight_color() );
		$highlight_weight    = $this->visual_style_service->get_highlight_weight_value( $campaign->get_highlight_weight() );
		$image_data          = $this->campaign_image_service->get_image_data( $campaign->get_image_id() );
		$has_image           = '' !== $image_data['url'];
		$image_layout        = $has_image ? $this->campaign_image_service->normalize_layout_for_type( $campaign->get_image_layout(), $type ) : 'none';
		$image_framing       = $this->image_framing_service->resolve_image_framing( $campaign, $context );
		$has_background      = $has_image && 'background' === $image_layout;
		$image_overlay       = $has_background ? $this->campaign_image_service->normalize_overlay( $campaign->get_image_overlay() ) : 0;
		$image_overlay_color = $has_background ? $this->campaign_image_service->normalize_overlay_color( $campaign->get_image_overlay_color() ) : '';
		$campaign_format     = $this->get_effective_format( $type, $campaign->get_campaign_format(), $image_layout );
		$button_radius       = $this->normalize_button_radius( $campaign->get_button_radius() );
		$style_preset        = $this->visual_style_service->normalize_style_preset( $campaign->get_style_preset() );
		$typography_preset   = $this->visual_style_service->normalize_typography_preset( $campaign->get_typography_preset() );
		$animation           = $this->visual_style_service->normalize_animation( $campaign->get_animation() );
		$text_alignment      = $this->visual_style_service->normalize_text_alignment( $campaign->get_text_alignment() );

		$message  = '' !== trim( $campaign->get_message() ) ? $campaign->get_message() : __( 'Message for your clients', 'bellepopups' );
		$label_id = 'bellepopups-campaign-message-' . $campaign->get_id() . '-' . $context->get_mode();
		$class    = 'bellepopups-campaign bellepopups-campaign--' . ( $context->is_initially_hidden() ? 'pending' : 'visible' ) . ' bellepopups-campaign--' . str_replace( '_', '-', $type ) . ' bellepopups-campaign--corners-' . $campaign->get_corner_style() . ' bellepopups-campaign--format-' . $campaign_format . ' bellepopups-campaign--button-' . $button_radius . ' bellepopups-campaign--device-' . $device_scope . ' bellepopups-campaign--mode-' . $context->get_mode() . ' bellepopups-campaign--style-' . $style_preset . ' bellepopups-campaign--typography-' . $typography_preset . ' bellepopups-campaign--animation-' . $animation . ' bellepopups-campaign--align-' . $text_alignment;

		if ( $has_image && 'none' !== $image_layout ) {
			$class .= ' bellepopups-campaign--has-image bellepopups-campaign--image-' . $image_layout;
		}

		$canvas = \BellePopups\Canvas::read( $campaign->get_id() );
		if ( $canvas && PreviewController::is_preview_request() ) {
			$pending = get_post_meta( $campaign->get_id(), \BellePopups\Canvas::DRAFT, true );
			$canvas = $pending['model'] ?? $canvas;
		}
		if ( $canvas ) {
			if ( PreviewController::is_preview_request() ) {
				$class = str_replace( 'bellepopups-campaign--device-' . $device_scope, 'bellepopups-campaign--device-all', $class );
				$device_scope = 'all';
			}
			$class .= ' bpc-popup';
		}
		$is_modal     = 'modal' === $type;
		$color_tokens = $this->visual_style_service->get_color_tokens(
			$campaign->get_bg_color(),
			$campaign->get_text_color(),
			$campaign->get_accent_color(),
			$campaign->get_button_text_color(),
			$campaign->get_close_color(),
			$campaign->get_image_overlay_color(),
			$campaign->get_title_color()
		);
		$style_parts  = array(
			sprintf( '--bellepopups-index: %d', $context->get_index() ),
			sprintf( '--bellepopups-campaign-border-radius: %s', $this->visual_style_service->get_corner_radius( $campaign->get_corner_style() ) ),
			sprintf( '--bellepopups-campaign-highlight-size: %dpx', $highlight_sizes['desktop'] ),
			sprintf( '--bellepopups-campaign-highlight-size-tablet: %dpx', $highlight_sizes['tablet'] ),
			sprintf( '--bellepopups-campaign-highlight-size-mobile: %dpx', $highlight_sizes['mobile'] ),
			sprintf( '--bellepopups-campaign-highlight-weight: %d', $highlight_weight ),
			sprintf( '--bellepopups-campaign-highlight-color: %s', $highlight_color ),
		);

		foreach ( $color_tokens as $token => $value ) {
			$style_parts[] = sprintf( '%s: %s', $token, $value );
		}

		if ( $has_image && 'none' !== $image_layout ) {
			foreach ( $image_framing['tokens'] as $token => $value ) {
				$style_parts[] = sprintf( '%s: %s', $token, $value );
			}
		}

		if ( $has_background ) {
			$style_parts[] = sprintf( '--bellepopups-campaign-image: url(%s)', esc_url( $image_data['url'] ) );
			$style_parts[] = sprintf( '--bellepopups-campaign-overlay-color: %s', $image_overlay_color );
			$style_parts[] = sprintf( '--bellepopups-campaign-overlay-opacity: %s', (string) ( $image_overlay / 100 ) );
		}

		if ( $canvas ) {
			$style_parts[] = '--bpc-radius:' . (int) ( $canvas['radius'] ?? 18 ) . 'px';
			$style_parts[] = '--paper:' . $canvas['paper'];
			$style_parts[] = '--shade:' . $canvas['overlay'] . sprintf( '%02x', round( $canvas['opacity'] * 2.55 ) );
		}
		$style                       = implode( '; ', $style_parts ) . ';';
		$disabled_control_attributes = $context->is_interactive() ? '' : ' tabindex="-1" aria-hidden="true"';
		$hidden_attributes           = $context->is_initially_hidden() ? ' aria-hidden="true" hidden' : ' aria-hidden="false"';

		ob_start();

		printf(
			'<section class="%1$s" data-bellepopups-campaign="%2$s" data-bellepopups-id="%2$s" data-bellepopups-device="%11$s" data-bellepopups-trigger="%6$s" data-bellepopups-delay="%7$s" data-bellepopups-scroll="%8$s" data-bellepopups-frequency="%9$s" data-bellepopups-frequency-days="%10$s" data-bellepopups-role="%3$s" data-bellepopups-label-id="%4$s" data-bellepopups-render-mode="%12$s" data-bellepopups-render-viewport="%13$s" data-bellepopups-render-locale="%14$s" data-bellepopups-accessibility-mode="%15$s" data-bellepopups-animation="%17$s" data-bellepopups-start="%18$s" data-bellepopups-until="%19$s" data-bellepopups-canonical-campaign style="%5$s"%16$s>',
			esc_attr( $class ),
			esc_attr( (string) $campaign->get_id() ),
			esc_attr( $is_modal ? 'dialog' : 'status' ),
			esc_attr( $is_modal ? $label_id : '' ),
			esc_attr( $style ),
			esc_attr( $pending['data']['trigger_type'] ?? $campaign->get_trigger_type() ),
			esc_attr( (string) $campaign->get_delay_seconds() ),
			esc_attr( (string) $campaign->get_scroll_percent() ),
			esc_attr( $campaign->get_frequency_type() ),
			esc_attr( (string) $campaign->get_frequency_days() ),
			esc_attr( $device_scope ),
			esc_attr( $context->get_mode() ),
			esc_attr( (string) $context->get_viewport_width() ),
			esc_attr( $context->get_locale() ),
			esc_attr( $context->get_accessibility_mode() ),
			$hidden_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed renderer-owned attributes.
			esc_attr( $animation ),
			esc_attr( self::schedule_boundary( $campaign->get_start_date() ) ),
			esc_attr( self::schedule_boundary( $campaign->get_end_date(), true ) )
		);

		if ( $canvas ) {
			\BellePopups\Canvas::output( $canvas, $label_id, $context->links_are_enabled() );
			return (string) ob_get_clean();
		}
		echo '<span class="bellepopups-campaign__image-overlay" data-bellepopups-canonical-image-overlay aria-hidden="true"' . ( $has_background ? '' : ' hidden' ) . '></span>';
		echo '<div class="bellepopups-campaign__layout">';
		echo '<span class="bellepopups-campaign__image" data-bellepopups-canonical-image aria-hidden="true"' . ( $has_image && 'none' !== $image_layout && ! $has_background ? '' : ' hidden' ) . '>';
		echo '<img src="' . esc_url( $has_image ? $image_data['url'] : '' ) . '" alt="' . esc_attr( $has_image ? $image_data['alt'] : '' ) . '" loading="lazy" decoding="async" />';
		echo '</span>';

		echo '<div class="bellepopups-campaign__content">';
		echo '<p class="bellepopups-campaign__top-label" data-bellepopups-canonical-top-label' . ( $show_top_label ? '' : ' hidden' ) . '>' . esc_html( $top_label ) . '</p>';
		echo '<p class="bellepopups-campaign__highlight" data-bellepopups-canonical-highlight' . ( $show_highlight ? '' : ' hidden' ) . '>' . esc_html( $highlight_text ) . '</p>';
		echo '<p id="' . esc_attr( $label_id ) . '" class="bellepopups-campaign__message" data-bellepopups-canonical-message>' . esc_html( $message ) . '</p>';
		echo '<p class="bellepopups-campaign__trust" data-bellepopups-canonical-trust' . ( '' !== trim( $campaign->get_trust_text() ) ? '' : ' hidden' ) . '>' . esc_html( $campaign->get_trust_text() ) . '</p>';

		$button_attributes = '';
		if ( $has_button && $context->links_are_enabled() ) {
			$button_attributes .= ' href="' . esc_url( $button_url ) . '"';
			if ( 'new' === $button_target ) {
				$button_attributes .= ' target="_blank" rel="noopener noreferrer"';
			}
		} else {
			$button_attributes .= ' role="button" aria-disabled="true" tabindex="-1"';
		}
		echo '<a class="bellepopups-campaign__button" data-bellepopups-canonical-button' . $button_attributes . ( $has_button ? '' : ' hidden' ) . '>' . esc_html( $button_label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes are escaped above.

		echo '<button class="bellepopups-campaign__close" type="button" aria-label="' . esc_attr__( 'Close campaign', 'bellepopups' ) . '" data-bellepopups-close data-bellepopups-canonical-close' . $disabled_control_attributes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed renderer-owned attributes.
		echo '<span aria-hidden="true">&times;</span>';
		echo '</button>';
		echo '</div>';
		echo '</div>';
		echo '</section>';

		$output = ob_get_clean();

		return is_string( $output ) ? $output : '';
	}

	/**
	 * Render one complete campaign surface for editor and thumbnail contexts.
	 *
	 * @param Campaign              $campaign Campaign.
	 * @param CampaignRenderContext $context Render context.
	 */
	public function render_surface( Campaign $campaign, CampaignRenderContext $context ): string {
		$campaign_markup = $this->render_campaign( $campaign, $context );

		if ( '' === $campaign_markup ) {
			return '';
		}

		if ( 'modal' === $this->type_service->normalize( $campaign->get_type() ) ) {
			$campaign_markup = '<div class="bellepopups-campaign__overlay bellepopups-campaign__overlay--visible" data-bellepopups-canonical-overlay>' . $campaign_markup . '</div>';
		} else {
			$campaign_markup = '<div class="bellepopups-campaign__overlay" data-bellepopups-canonical-overlay hidden></div>' . $campaign_markup;
		}

		return '<div class="bellepopups-campaigns bellepopups-campaigns--mode-' . esc_attr( $context->get_mode() ) . '" data-bellepopups-render-surface>' . $campaign_markup . '</div>';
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

	/** Use site-local midnights, including daylight-saving changes. */
	private static function schedule_boundary( string $date, bool $after = false ): string {
		if ( '' === $date ) {
			return '';
		}
		$day = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $date ) {
			return '';
		}
		return (string) ( $after ? $day->modify( '+1 day' ) : $day )->getTimestamp();
	}
}
