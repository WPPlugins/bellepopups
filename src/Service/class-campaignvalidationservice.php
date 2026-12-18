<?php
/**
 * Campaign validation service.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign validation service.
 */
final class CampaignValidationService {
	/**
	 * Campaign type definitions.
	 *
	 * @var CampaignTypeService
	 * @param CampaignTypeService $type_service Type service.
	 * @param CampaignStatusService $status_service Status service.
	 * @param DisplayRulesService $display_rules_service Display rules service.
	 * @param DisplayTimingService $display_timing_service Display timing service.
	 * @param DeviceRulesService $device_rules_service Device rules service.
	 * @param FrequencyService $frequency_service Frequency service.
	 * @param VisualStyleService $visual_style_service Visual style service.
	 * @param ScheduleService $schedule_service Schedule service.
	 * @param CampaignImageService $campaign_image_service Campaign image service.
	 */
	private CampaignTypeService $type_service;

	/**
	 * Campaign status definitions.
	 *
	 * @var CampaignStatusService
	 */
	private CampaignStatusService $status_service;

	/**
	 * Display rule definitions.
	 *
	 * @var DisplayRulesService
	 */
	private DisplayRulesService $display_rules_service;

	/**
	 * Display timing definitions.
	 *
	 * @var DisplayTimingService
	 */
	private DisplayTimingService $display_timing_service;

	/**
	 * Device rule definitions.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Frequency definitions.
	 *
	 * @var FrequencyService
	 */
	private FrequencyService $frequency_service;

	/**
	 * Visual style definitions.
	 *
	 * @var VisualStyleService
	 */
	private VisualStyleService $visual_style_service;

	/**
	 * Schedule definitions.
	 *
	 * @var ScheduleService
	 */
	private ScheduleService $schedule_service;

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
	 * Constructor.
	 *
	 * @param CampaignTypeService   $type_service Campaign type service.
	 * @param CampaignStatusService $status_service Campaign status service.
	 * @param DisplayRulesService   $display_rules_service Display rules service.
	 * @param DisplayTimingService  $display_timing_service Display timing service.
	 * @param DeviceRulesService    $device_rules_service Device rules service.
	 * @param FrequencyService      $frequency_service Frequency service.
	 * @param VisualStyleService    $visual_style_service Visual style service.
	 * @param ScheduleService       $schedule_service Schedule service.
	 * @param CampaignImageService  $campaign_image_service Campaign image service.
	 * @param ImageFramingService   $image_framing_service Shared responsive image framing.
	 */
	public function __construct( CampaignTypeService $type_service, CampaignStatusService $status_service, DisplayRulesService $display_rules_service, DisplayTimingService $display_timing_service, DeviceRulesService $device_rules_service, FrequencyService $frequency_service, VisualStyleService $visual_style_service, ScheduleService $schedule_service, CampaignImageService $campaign_image_service, ImageFramingService $image_framing_service ) {
		$this->type_service           = $type_service;
		$this->status_service         = $status_service;
		$this->display_rules_service  = $display_rules_service;
		$this->display_timing_service = $display_timing_service;
		$this->device_rules_service   = $device_rules_service;
		$this->frequency_service      = $frequency_service;
		$this->visual_style_service   = $visual_style_service;
		$this->schedule_service       = $schedule_service;
		$this->campaign_image_service = $campaign_image_service;
		$this->image_framing_service  = $image_framing_service;
	}

	/**
	 * Validate and sanitize submitted campaign data.
	 *
	 * @param array<string, mixed> $raw_data        Raw submitted data.
	 * @param bool                 $require_complete Whether required publishing fields must be complete.
	 * @return array{data:array<string,mixed>,errors:string[]}
	 */
	public function validate( array $raw_data, bool $require_complete = true ): array {
		$display_scope           = isset( $raw_data['display_scope'] ) ? $this->display_rules_service->normalize_scope( wp_unslash( $raw_data['display_scope'] ) ) : DisplayRulesService::DEFAULT_SCOPE;
		$page_ids                = $this->display_rules_service->filter_public_page_ids( $this->display_rules_service->sanitize_page_ids( $raw_data['page_ids'] ?? array() ) );
		$trigger_type            = isset( $raw_data['trigger_type'] ) ? $this->display_timing_service->normalize_trigger( wp_unslash( $raw_data['trigger_type'] ) ) : DisplayTimingService::DEFAULT_TRIGGER;
		$device_scope            = isset( $raw_data['device_scope'] ) ? $this->device_rules_service->normalize_scope( wp_unslash( $raw_data['device_scope'] ) ) : DeviceRulesService::DEFAULT_SCOPE;
		$delay_seconds           = $this->display_timing_service->normalize_delay_seconds( $raw_data['delay_seconds'] ?? DisplayTimingService::DEFAULT_DELAY );
		$scroll_percent          = $this->display_timing_service->normalize_scroll_percent( $raw_data['scroll_percent'] ?? DisplayTimingService::DEFAULT_SCROLL );
		$frequency_type          = isset( $raw_data['frequency_type'] ) ? $this->frequency_service->normalize_type( wp_unslash( $raw_data['frequency_type'] ) ) : FrequencyService::DEFAULT_TYPE;
		$frequency_days          = $this->frequency_service->normalize_days( $raw_data['frequency_days'] ?? FrequencyService::DEFAULT_DAYS );
		$start_date              = $this->schedule_service->normalize_date( $raw_data['start_date'] ?? ScheduleService::DEFAULT_START_DATE );
		$end_date                = $this->schedule_service->normalize_date( $raw_data['end_date'] ?? ScheduleService::DEFAULT_END_DATE );
		$button_enabled          = $this->sanitize_boolean_value( $raw_data['button_enabled'] ?? '0' );
		$type                    = isset( $raw_data['type'] ) ? $this->type_service->normalize( wp_unslash( $raw_data['type'] ) ) : CampaignTypeService::DEFAULT_TYPE;
		$image_position_x        = array_key_exists( 'image_position_x', $raw_data )
			? $this->campaign_image_service->normalize_position_x( $raw_data['image_position_x'] )
			: $this->campaign_image_service->position_to_x( $raw_data['image_position'] ?? CampaignImageService::DEFAULT_POSITION );
		$image_position_y        = $this->campaign_image_service->normalize_position_y( $raw_data['image_position_y'] ?? CampaignImageService::DEFAULT_POSITION_Y );
		$mobile_image_height     = $this->mobile_override_is_enabled( $raw_data, 'mobile_image_height' )
			? $this->image_framing_service->normalize_optional_mobile_height( $raw_data['mobile_image_height'] ?? null )
			: null;
		$mobile_image_position_x = $this->mobile_override_is_enabled( $raw_data, 'mobile_image_position_x' )
			? $this->image_framing_service->normalize_optional_position( $raw_data['mobile_image_position_x'] ?? null )
			: null;
		$mobile_image_position_y = $this->mobile_override_is_enabled( $raw_data, 'mobile_image_position_y' )
			? $this->image_framing_service->normalize_optional_position( $raw_data['mobile_image_position_y'] ?? null )
			: null;

		if ( ! in_array( $display_scope, array( 'specific_pages', 'except_pages' ), true ) ) {
			$page_ids = array();
		}

		$data                 = array(
			'title'                   => $this->sanitize_text_value( $raw_data['title'] ?? '' ),
			'type'                    => isset( $raw_data['type'] ) ? $this->type_service->normalize( wp_unslash( $raw_data['type'] ) ) : CampaignTypeService::DEFAULT_TYPE,
			'status'                  => isset( $raw_data['status'] ) ? $this->status_service->normalize( wp_unslash( $raw_data['status'] ) ) : CampaignStatusService::DEFAULT_STATUS,
			'message'                 => $this->sanitize_textarea_value( $raw_data['message'] ?? '' ),
			'top_label'               => $this->sanitize_limited_text_value( $raw_data['top_label'] ?? '', 40 ),
			'highlight_text'          => $this->sanitize_limited_text_value( $raw_data['highlight_text'] ?? '', 6 ),
			'highlight_size'          => $this->visual_style_service->normalize_highlight_size( $raw_data['highlight_size'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_SIZE ),
			'highlight_color'         => $this->visual_style_service->normalize_highlight_color( $raw_data['highlight_color'] ?? ( $raw_data['accent_color'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_COLOR ) ),
			'highlight_weight'        => $this->visual_style_service->normalize_highlight_weight( $raw_data['highlight_weight'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT ),
			'button_text'             => $this->sanitize_text_value( $raw_data['button_text'] ?? '' ),
			'button_url'              => $this->sanitize_url_value( $raw_data['button_url'] ?? '' ),
			'button_target'           => $this->sanitize_button_target( $raw_data['button_target'] ?? 'same' ),
			'button_enabled'          => $button_enabled,
			'display_scope'           => $display_scope,
			'page_ids'                => $page_ids,
			'trigger_type'            => $trigger_type,
			'device_scope'            => $device_scope,
			'delay_seconds'           => $delay_seconds,
			'scroll_percent'          => $scroll_percent,
			'frequency_type'          => $frequency_type,
			'frequency_days'          => $frequency_days,
			'bg_color'                => $this->visual_style_service->normalize_bg_color( $raw_data['bg_color'] ?? VisualStyleService::DEFAULT_BG_COLOR ),
			'title_color'             => $this->visual_style_service->normalize_title_color( $raw_data['title_color'] ?? ( $raw_data['text_color'] ?? VisualStyleService::DEFAULT_TITLE_COLOR ) ),
			'text_color'              => $this->visual_style_service->normalize_text_color( $raw_data['text_color'] ?? VisualStyleService::DEFAULT_TEXT_COLOR ),
			'accent_color'            => $this->visual_style_service->normalize_accent_color( $raw_data['accent_color'] ?? VisualStyleService::DEFAULT_ACCENT_COLOR ),
			'button_text_color'       => $this->visual_style_service->normalize_button_text_color( $raw_data['button_text_color'] ?? VisualStyleService::DEFAULT_BUTTON_TEXT_COLOR ),
			'close_color'             => $this->visual_style_service->normalize_close_color( $raw_data['close_color'] ?? VisualStyleService::DEFAULT_CLOSE_COLOR ),
			'corner_style'            => $this->visual_style_service->normalize_corner_style( $raw_data['corner_style'] ?? VisualStyleService::DEFAULT_CORNER_STYLE ),
			'campaign_format'         => $this->visual_style_service->normalize_campaign_format( $raw_data['campaign_format'] ?? VisualStyleService::DEFAULT_CAMPAIGN_FORMAT ),
			'button_radius'           => $this->visual_style_service->normalize_button_radius( $raw_data['button_radius'] ?? VisualStyleService::DEFAULT_BUTTON_RADIUS ),
			'style_preset'            => $this->visual_style_service->normalize_style_preset( $raw_data['style_preset'] ?? VisualStyleService::LEGACY_VALUE ),
			'spacing_preset'          => $this->visual_style_service->normalize_spacing_preset( $raw_data['spacing_preset'] ?? VisualStyleService::LEGACY_VALUE ),
			'typography_preset'       => $this->visual_style_service->normalize_typography_preset( $raw_data['typography_preset'] ?? VisualStyleService::LEGACY_VALUE ),
			'animation'               => $this->visual_style_service->normalize_animation( $raw_data['animation'] ?? VisualStyleService::LEGACY_VALUE ),
			'text_alignment'          => $this->visual_style_service->normalize_text_alignment( $raw_data['text_alignment'] ?? VisualStyleService::DEFAULT_TEXT_ALIGNMENT ),
			'start_date'              => $start_date,
			'end_date'                => $end_date,
			'image_id'                => $this->campaign_image_service->normalize_image_id( $raw_data['image_id'] ?? CampaignImageService::DEFAULT_IMAGE_ID ),
			'image_layout'            => $this->campaign_image_service->normalize_layout( $raw_data['image_layout'] ?? CampaignImageService::DEFAULT_LAYOUT ),
			'image_position'          => $this->campaign_image_service->x_to_position( $image_position_x ),
			'image_position_x'        => $image_position_x,
			'image_position_y'        => $image_position_y,
			'image_frame_size'        => $this->image_framing_service->normalize_desktop_frame_size( $raw_data['image_frame_size'] ?? ImageFramingService::DEFAULT_DESKTOP_FRAME_SIZE ),
			'mobile_image_height'     => $mobile_image_height,
			'mobile_image_position_x' => $mobile_image_position_x,
			'mobile_image_position_y' => $mobile_image_position_y,
			'image_overlay'           => $this->campaign_image_service->normalize_overlay( $raw_data['image_overlay'] ?? CampaignImageService::DEFAULT_OVERLAY ),
			'image_overlay_color'     => $this->campaign_image_service->normalize_overlay_color( $raw_data['image_overlay_color'] ?? CampaignImageService::DEFAULT_OVERLAY_COLOR ),
			'trust_text'              => $this->sanitize_limited_text_value( $raw_data['trust_text'] ?? '', 120 ),
		);
		$data['type']         = $type;
		$data['image_layout'] = $this->campaign_image_service->normalize_layout_for_type( $data['image_layout'], $type );

		if ( CampaignTypeService::DEFAULT_TYPE !== $data['type'] ) {
			$data['campaign_format'] = VisualStyleService::DEFAULT_CAMPAIGN_FORMAT;
		}

		$errors = array();

		if ( $require_complete && '' === $data['title'] ) {
			$errors[] = __( 'Enter a name to identify the campaign in the panel.', 'bellepopups' );
		}

		if ( $require_complete && '' === $data['message'] ) {
			$errors[] = __( 'Enter the main message the visitor will see in the notice.', 'bellepopups' );
		}

		if ( $data['button_enabled'] && '' !== $data['button_url'] && ! wp_http_validate_url( $data['button_url'] ) ) {
			$errors[] = __( 'Review the button link. It must be a complete and valid URL.', 'bellepopups' );
		}

		if ( $require_complete && 'specific_pages' === $data['display_scope'] && empty( $data['page_ids'] ) ) {
			$errors[] = __( 'Select at least one location for this rule.', 'bellepopups' );
		}

		if ( ! $this->schedule_service->is_valid_optional_date( $raw_data['start_date'] ?? '' ) || ! $this->schedule_service->is_valid_optional_date( $raw_data['end_date'] ?? '' ) ) {
			$errors[] = sprintf(
				/* translators: %s: configured site date format. */
				__( 'Use valid dates with the site format: %s.', 'bellepopups' ),
				$this->schedule_service->get_display_format_example()
			);
		}

		if ( $this->schedule_service->end_is_before_start( $data['start_date'], $data['end_date'] ) ) {
			$errors[] = __( 'The end date cannot be earlier than the start date.', 'bellepopups' );
		}

		return array(
			'data'   => $data,
			'errors' => $errors,
		);
	}

	/**
	 * Sanitize a simple text value.
	 *
	 * @param mixed $value Value.
	 */
	private function sanitize_text_value( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $value ) );
	}

	/**
	 * Sanitize a textarea value.
	 *
	 * @param mixed $value Value.
	 */
	private function sanitize_textarea_value( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_textarea_field( wp_unslash( (string) $value ) );
	}

	/**
	 * Sanitize a text value and cap its length.
	 *
	 * @param mixed $value Value.
	 * @param int   $limit Limit.
	 */
	private function sanitize_limited_text_value( $value, int $limit ): string {
		$value = $this->sanitize_text_value( $value );

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $limit );
		}

		return substr( $value, 0, $limit );
	}

	/**
	 * Sanitize a URL value.
	 *
	 * @param mixed $value Value.
	 */
	private function sanitize_url_value( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return esc_url_raw( trim( wp_unslash( (string) $value ) ) );
	}

	/**
	 * Sanitize the CTA browser target.
	 *
	 * @param mixed $value Value.
	 */
	private function sanitize_button_target( $value ): string {
		$target = is_scalar( $value ) ? (string) wp_unslash( $value ) : '';

		return in_array( $target, array( 'same', 'new' ), true ) ? $target : 'same';
	}

	/**
	 * Sanitize a boolean-like form value.
	 *
	 * @param mixed $value Value.
	 */
	private function sanitize_boolean_value( $value ): bool {
		if ( is_scalar( $value ) ) {
			$value = wp_unslash( (string) $value );
		}

		return in_array( $value, array( true, 1, '1', 'true', 'on' ), true );
	}

	/**
	 * Check whether one mobile field was explicitly customized.
	 *
	 * @param array<string, mixed> $raw_data Raw submitted data.
	 * @param string               $field Field name.
	 */
	private function mobile_override_is_enabled( array $raw_data, string $field ): bool {
		return $this->sanitize_boolean_value( $raw_data[ $field . '_custom' ] ?? '0' );
	}
}
