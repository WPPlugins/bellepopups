<?php
/**
 * Campaign repository.
 *
 * @package BellePopups
 */

namespace BellePopups\Repository;

use BellePopups\Domain\Campaign;
use BellePopups\Service\CampaignStatusService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\DisplayRulesService;
use BellePopups\Service\DisplayTimingService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\FrequencyService;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\ImageFramingService;
use BellePopups\Service\ScheduleService;
use BellePopups\Service\VisualStyleService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign repository.
 */
final class CampaignRepository {
	public const POST_TYPE = 'bellepopups_campaign';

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
	 * Device rule definitions.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Display timing definitions.
	 *
	 * @var DisplayTimingService
	 */
	private DisplayTimingService $display_timing_service;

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
		$this->device_rules_service   = $device_rules_service;
		$this->display_timing_service = $display_timing_service;
		$this->frequency_service      = $frequency_service;
		$this->visual_style_service   = $visual_style_service;
		$this->schedule_service       = $schedule_service;
		$this->campaign_image_service = $campaign_image_service;
		$this->image_framing_service  = $image_framing_service;
	}

	/**
	 * Return the internal post type used for campaigns.
	 */
	public function get_post_type(): string {
		return self::POST_TYPE;
	}

	/**
	 * Return campaign meta keys prepared for future phases.
	 *
	 * @return array<string, string>
	 */
	public function get_meta_keys(): array {
		return array(
			'type'                    => Campaign::META_TYPE,
			'status'                  => Campaign::META_STATUS,
			'message'                 => Campaign::META_MESSAGE,
			'top_label'               => Campaign::META_TOP_LABEL,
			'highlight_text'          => Campaign::META_HIGHLIGHT_TEXT,
			'highlight_size'          => Campaign::META_HIGHLIGHT_SIZE,
			'highlight_color'         => Campaign::META_HIGHLIGHT_COLOR,
			'highlight_weight'        => Campaign::META_HIGHLIGHT_WEIGHT,
			'button_text'             => Campaign::META_BUTTON_TEXT,
			'button_url'              => Campaign::META_BUTTON_URL,
			'button_target'           => Campaign::META_BUTTON_TARGET,
			'button_enabled'          => Campaign::META_BUTTON_ENABLED,
			'display_scope'           => Campaign::META_DISPLAY_SCOPE,
			'page_ids'                => Campaign::META_PAGE_IDS,
			'trigger_type'            => Campaign::META_TRIGGER_TYPE,
			'delay_seconds'           => Campaign::META_DELAY_SECONDS,
			'scroll_percent'          => Campaign::META_SCROLL_PERCENT,
			'frequency_type'          => Campaign::META_FREQUENCY_TYPE,
			'frequency_days'          => Campaign::META_FREQUENCY_DAYS,
			'bg_color'                => Campaign::META_BG_COLOR,
			'title_color'             => Campaign::META_TITLE_COLOR,
			'text_color'              => Campaign::META_TEXT_COLOR,
			'accent_color'            => Campaign::META_ACCENT_COLOR,
			'button_text_color'       => Campaign::META_BUTTON_TEXT_COLOR,
			'close_color'             => Campaign::META_CLOSE_COLOR,
			'corner_style'            => Campaign::META_CORNER_STYLE,
			'campaign_format'         => Campaign::META_CAMPAIGN_FORMAT,
			'button_radius'           => Campaign::META_BUTTON_RADIUS,
			'style_preset'            => Campaign::META_STYLE_PRESET,
			'spacing_preset'          => Campaign::META_SPACING_PRESET,
			'typography_preset'       => Campaign::META_TYPOGRAPHY_PRESET,
			'animation'               => Campaign::META_ANIMATION,
			'text_alignment'          => Campaign::META_TEXT_ALIGNMENT,
			'start_date'              => Campaign::META_START_DATE,
			'end_date'                => Campaign::META_END_DATE,
			'device_scope'            => Campaign::META_DEVICE_SCOPE,
			'image_id'                => Campaign::META_IMAGE_ID,
			'image_layout'            => Campaign::META_IMAGE_LAYOUT,
			'image_position'          => Campaign::META_IMAGE_POSITION,
			'image_position_x'        => Campaign::META_IMAGE_POSITION_X,
			'image_position_y'        => Campaign::META_IMAGE_POSITION_Y,
			'image_frame_size'        => Campaign::META_IMAGE_FRAME_SIZE,
			'mobile_image_height'     => Campaign::META_MOBILE_IMAGE_HEIGHT,
			'mobile_image_position_x' => Campaign::META_MOBILE_IMAGE_POSITION_X,
			'mobile_image_position_y' => Campaign::META_MOBILE_IMAGE_POSITION_Y,
			'image_overlay'           => Campaign::META_IMAGE_OVERLAY,
			'image_overlay_color'     => Campaign::META_IMAGE_OVERLAY_COLOR,
			'trust_text'              => Campaign::META_TRUST_TEXT,
		);
	}

	/**
	 * Get all campaigns for the admin list.
	 *
	 * @return Campaign[]
	 */
	public function all(): array {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		return array_map( array( $this, 'map_post_to_campaign' ), $posts );
	}

	/**
	 * Get simple administrative campaign counts for dashboard screens.
	 *
	 * @return array{total:int,active:int,paused:int,draft:int}
	 */
	public function get_status_counts(): array {
		$counts = array(
			'total'  => 0,
			'active' => 0,
			'paused' => 0,
			'draft'  => 0,
		);

		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $post_id ) {
			$status = $this->status_service->normalize( get_post_meta( (int) $post_id, Campaign::META_STATUS, true ) );

			++$counts['total'];

			if ( array_key_exists( $status, $counts ) ) {
				++$counts[ $status ];
			}
		}

		return $counts;
	}

	/**
	 * Get every active campaign, including legacy conflicts.
	 *
	 * @return Campaign[]
	 */
	public function active(): array {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Needed to validate plugin-owned campaign status.
				'meta_query'     => array(
					array(
						'key'     => Campaign::META_STATUS,
						'value'   => 'active',
						'compare' => '=',
					),
				),
			)
		);

		return array_map( array( $this, 'map_post_to_campaign' ), $posts );
	}

	/**
	 * Get all active campaigns prepared for public frontend arbitration.
	 *
	 * @return Campaign[]
	 */
	public function active_for_frontend(): array {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Needed to select active campaigns by plugin-owned status/message meta.
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => Campaign::META_STATUS,
						'value'   => 'active',
						'compare' => '=',
					),
					array(
						'key'     => Campaign::META_MESSAGE,
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);

		$campaigns = array_map( array( $this, 'map_post_to_campaign' ), $posts );

		return array_values(
			array_filter(
				$campaigns,
				static function ( Campaign $campaign ): bool {
					return 'active' === $campaign->get_status() && '' !== trim( $campaign->get_message() );
				}
			)
		);
	}

	/**
	 * Find a campaign by ID.
	 *
	 * @param int $campaign_id Campaign id.
	 */
	public function find( int $campaign_id ): ?Campaign {
		$post = get_post( $campaign_id );

		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		return $this->map_post_to_campaign( $post );
	}

	/**
	 * Create a campaign.
	 *
	 * @param array<string, mixed> $data Sanitized campaign data.
	 */
	public function create( array $data ): int {
		$title = $this->get_data_string( $data, 'title' );

		$campaign_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $campaign_id ) ) {
			return 0;
		}

		$this->save_meta( (int) $campaign_id, $data );

		return (int) $campaign_id;
	}

	/**
	 * Update an existing campaign.
	 *
	 * @param int                  $campaign_id Campaign id.
	 * @param array<string, mixed> $data Sanitized campaign data.
	 */
	public function update( int $campaign_id, array $data ): bool {
		if ( ! $this->find( $campaign_id ) ) {
			return false;
		}

		$title = $this->get_data_string( $data, 'title' );

		$result = wp_update_post(
			array(
				'ID'          => $campaign_id,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return false;
		}

		$this->save_meta( $campaign_id, $data );

		return true;
	}

	/**
	 * Update only the internal campaign status meta.
	 *
	 * @param int    $campaign_id Campaign id.
	 * @param string $status Status.
	 */
	public function update_status( int $campaign_id, string $status ): bool {
		$post = get_post( $campaign_id );

		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || ! $this->status_service->exists( $status ) ) {
			return false;
		}

		update_post_meta( $campaign_id, Campaign::META_STATUS, $status );

		$result = wp_update_post(
			array(
				'ID' => $campaign_id,
			),
			true
		);

		return ! is_wp_error( $result );
	}

	/**
	 * Move a campaign to the native WordPress trash.
	 *
	 * @param int $campaign_id Campaign id.
	 */
	public function trash( int $campaign_id ): bool {
		$post = get_post( $campaign_id );

		if ( ! $post || self::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return false;
		}

		$result = wp_trash_post( $campaign_id );

		return false !== $result && null !== $result;
	}

	/**
	 * Save campaign meta values.
	 *
	 * @param int                  $campaign_id Campaign id.
	 * @param array<string, mixed> $data Sanitized campaign data.
	 */
	private function save_meta( int $campaign_id, array $data ): void {
		update_post_meta( $campaign_id, Campaign::META_TYPE, $data['type'] );
		if ( array_key_exists( 'status', $data ) ) {
			update_post_meta( $campaign_id, Campaign::META_STATUS, $data['status'] );
		}
		update_post_meta( $campaign_id, Campaign::META_MESSAGE, $data['message'] );
		update_post_meta( $campaign_id, Campaign::META_TOP_LABEL, $data['top_label'] );
		update_post_meta( $campaign_id, Campaign::META_HIGHLIGHT_TEXT, $data['highlight_text'] );
		update_post_meta( $campaign_id, Campaign::META_HIGHLIGHT_SIZE, $data['highlight_size'] );
		update_post_meta( $campaign_id, Campaign::META_HIGHLIGHT_COLOR, $data['highlight_color'] );
		update_post_meta( $campaign_id, Campaign::META_HIGHLIGHT_WEIGHT, $data['highlight_weight'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_TEXT, $data['button_text'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_URL, $data['button_url'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_TARGET, $data['button_target'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_ENABLED, ! empty( $data['button_enabled'] ) ? '1' : '0' );
		update_post_meta( $campaign_id, Campaign::META_DISPLAY_SCOPE, $data['display_scope'] );
		update_post_meta( $campaign_id, Campaign::META_PAGE_IDS, $data['page_ids'] );
		update_post_meta( $campaign_id, Campaign::META_TRIGGER_TYPE, $data['trigger_type'] );
		update_post_meta( $campaign_id, Campaign::META_DELAY_SECONDS, $data['delay_seconds'] );
		update_post_meta( $campaign_id, Campaign::META_SCROLL_PERCENT, $data['scroll_percent'] );
		update_post_meta( $campaign_id, Campaign::META_FREQUENCY_TYPE, $data['frequency_type'] );
		update_post_meta( $campaign_id, Campaign::META_FREQUENCY_DAYS, $data['frequency_days'] );
		update_post_meta( $campaign_id, Campaign::META_BG_COLOR, $data['bg_color'] );
		update_post_meta( $campaign_id, Campaign::META_TITLE_COLOR, $data['title_color'] );
		update_post_meta( $campaign_id, Campaign::META_TEXT_COLOR, $data['text_color'] );
		update_post_meta( $campaign_id, Campaign::META_ACCENT_COLOR, $data['accent_color'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_TEXT_COLOR, $data['button_text_color'] );
		update_post_meta( $campaign_id, Campaign::META_CLOSE_COLOR, $data['close_color'] );
		update_post_meta( $campaign_id, Campaign::META_CORNER_STYLE, $data['corner_style'] );
		update_post_meta( $campaign_id, Campaign::META_CAMPAIGN_FORMAT, $data['campaign_format'] );
		update_post_meta( $campaign_id, Campaign::META_BUTTON_RADIUS, $data['button_radius'] );
		update_post_meta( $campaign_id, Campaign::META_STYLE_PRESET, $data['style_preset'] );
		update_post_meta( $campaign_id, Campaign::META_SPACING_PRESET, $data['spacing_preset'] );
		update_post_meta( $campaign_id, Campaign::META_TYPOGRAPHY_PRESET, $data['typography_preset'] );
		update_post_meta( $campaign_id, Campaign::META_ANIMATION, $data['animation'] );
		update_post_meta( $campaign_id, Campaign::META_TEXT_ALIGNMENT, $data['text_alignment'] );
		update_post_meta( $campaign_id, Campaign::META_START_DATE, $data['start_date'] );
		update_post_meta( $campaign_id, Campaign::META_END_DATE, $data['end_date'] );
		update_post_meta( $campaign_id, Campaign::META_DEVICE_SCOPE, $data['device_scope'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_ID, $data['image_id'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_LAYOUT, $data['image_layout'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_POSITION_X, $data['image_position_x'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_POSITION_Y, $data['image_position_y'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_FRAME_SIZE, $data['image_frame_size'] );
		$this->save_optional_meta( $campaign_id, Campaign::META_MOBILE_IMAGE_HEIGHT, $this->image_framing_service->normalize_optional_mobile_height( $data['mobile_image_height'] ?? null ) );
		$this->save_optional_meta( $campaign_id, Campaign::META_MOBILE_IMAGE_POSITION_X, $this->image_framing_service->normalize_optional_position( $data['mobile_image_position_x'] ?? null ) );
		$this->save_optional_meta( $campaign_id, Campaign::META_MOBILE_IMAGE_POSITION_Y, $this->image_framing_service->normalize_optional_position( $data['mobile_image_position_y'] ?? null ) );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_OVERLAY, $data['image_overlay'] );
		update_post_meta( $campaign_id, Campaign::META_IMAGE_OVERLAY_COLOR, $data['image_overlay_color'] );
		update_post_meta( $campaign_id, Campaign::META_TRUST_TEXT, $data['trust_text'] );
	}

	/**
	 * Map a WordPress post to a campaign domain object.
	 *
	 * @param \WP_Post $post Post.
	 */
	private function map_post_to_campaign( \WP_Post $post ): Campaign {
		$type                    = $this->type_service->normalize( get_post_meta( $post->ID, Campaign::META_TYPE, true ) );
		$status                  = $this->status_service->normalize( get_post_meta( $post->ID, Campaign::META_STATUS, true ) );
		$scope                   = $this->display_rules_service->normalize_scope( get_post_meta( $post->ID, Campaign::META_DISPLAY_SCOPE, true ) );
		$page_ids                = $this->display_rules_service->sanitize_page_ids( get_post_meta( $post->ID, Campaign::META_PAGE_IDS, true ) );
		$trigger_type            = $this->display_timing_service->normalize_trigger( get_post_meta( $post->ID, Campaign::META_TRIGGER_TYPE, true ) );
		$delay_seconds           = $this->display_timing_service->normalize_delay_seconds( get_post_meta( $post->ID, Campaign::META_DELAY_SECONDS, true ) );
		$scroll_percent          = $this->display_timing_service->normalize_scroll_percent( get_post_meta( $post->ID, Campaign::META_SCROLL_PERCENT, true ) );
		$frequency_type          = $this->frequency_service->normalize_type( get_post_meta( $post->ID, Campaign::META_FREQUENCY_TYPE, true ) );
		$frequency_days          = $this->frequency_service->normalize_days( get_post_meta( $post->ID, Campaign::META_FREQUENCY_DAYS, true ) );
		$bg_color                = $this->visual_style_service->normalize_bg_color( get_post_meta( $post->ID, Campaign::META_BG_COLOR, true ) );
		$text_color              = $this->visual_style_service->normalize_text_color( get_post_meta( $post->ID, Campaign::META_TEXT_COLOR, true ) );
		$title_color_raw         = get_post_meta( $post->ID, Campaign::META_TITLE_COLOR, true );
		$title_color_value       = is_scalar( $title_color_raw ) ? trim( (string) $title_color_raw ) : '';
		$title_color             = '' === $title_color_value ? $text_color : $this->visual_style_service->normalize_title_color( $title_color_raw );
		$accent_color            = $this->visual_style_service->normalize_accent_color( get_post_meta( $post->ID, Campaign::META_ACCENT_COLOR, true ) );
		$highlight_color         = metadata_exists( 'post', $post->ID, Campaign::META_HIGHLIGHT_COLOR )
			? $this->visual_style_service->normalize_highlight_color( get_post_meta( $post->ID, Campaign::META_HIGHLIGHT_COLOR, true ) )
			: $accent_color;
		$highlight_weight        = metadata_exists( 'post', $post->ID, Campaign::META_HIGHLIGHT_WEIGHT )
			? $this->visual_style_service->normalize_highlight_weight( get_post_meta( $post->ID, Campaign::META_HIGHLIGHT_WEIGHT, true ) )
			: VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT;
		$button_text_color       = $this->visual_style_service->normalize_button_text_color( get_post_meta( $post->ID, Campaign::META_BUTTON_TEXT_COLOR, true ) );
		$close_color             = $this->visual_style_service->normalize_close_color( get_post_meta( $post->ID, Campaign::META_CLOSE_COLOR, true ) );
		$corner_style            = $this->visual_style_service->normalize_corner_style( get_post_meta( $post->ID, Campaign::META_CORNER_STYLE, true ) );
		$campaign_format         = $this->visual_style_service->normalize_campaign_format( get_post_meta( $post->ID, Campaign::META_CAMPAIGN_FORMAT, true ) );
		$button_radius           = $this->visual_style_service->normalize_button_radius( get_post_meta( $post->ID, Campaign::META_BUTTON_RADIUS, true ) );
		$style_preset            = metadata_exists( 'post', $post->ID, Campaign::META_STYLE_PRESET )
			? $this->visual_style_service->normalize_style_preset( get_post_meta( $post->ID, Campaign::META_STYLE_PRESET, true ) )
			: VisualStyleService::LEGACY_VALUE;
		$spacing_preset          = metadata_exists( 'post', $post->ID, Campaign::META_SPACING_PRESET )
			? $this->visual_style_service->normalize_spacing_preset( get_post_meta( $post->ID, Campaign::META_SPACING_PRESET, true ) )
			: VisualStyleService::LEGACY_VALUE;
		$typography_preset       = metadata_exists( 'post', $post->ID, Campaign::META_TYPOGRAPHY_PRESET )
			? $this->visual_style_service->normalize_typography_preset( get_post_meta( $post->ID, Campaign::META_TYPOGRAPHY_PRESET, true ) )
			: VisualStyleService::LEGACY_VALUE;
		$animation               = metadata_exists( 'post', $post->ID, Campaign::META_ANIMATION )
			? $this->visual_style_service->normalize_animation( get_post_meta( $post->ID, Campaign::META_ANIMATION, true ) )
			: VisualStyleService::LEGACY_VALUE;
		$text_alignment          = $this->visual_style_service->normalize_text_alignment( get_post_meta( $post->ID, Campaign::META_TEXT_ALIGNMENT, true ) );
		$start_date              = $this->schedule_service->normalize_date( get_post_meta( $post->ID, Campaign::META_START_DATE, true ) );
		$end_date                = $this->schedule_service->normalize_date( get_post_meta( $post->ID, Campaign::META_END_DATE, true ) );
		$device_scope            = $this->device_rules_service->normalize_scope( get_post_meta( $post->ID, Campaign::META_DEVICE_SCOPE, true ) );
		$image_id                = $this->campaign_image_service->normalize_image_id( get_post_meta( $post->ID, Campaign::META_IMAGE_ID, true ) );
		$image_layout            = $this->campaign_image_service->normalize_layout( get_post_meta( $post->ID, Campaign::META_IMAGE_LAYOUT, true ) );
		$image_position          = $this->campaign_image_service->normalize_position( get_post_meta( $post->ID, Campaign::META_IMAGE_POSITION, true ) );
		$image_position_x        = metadata_exists( 'post', $post->ID, Campaign::META_IMAGE_POSITION_X )
			? $this->campaign_image_service->normalize_position_x( get_post_meta( $post->ID, Campaign::META_IMAGE_POSITION_X, true ) )
			: $this->campaign_image_service->position_to_x( $image_position );
		$image_position_y        = metadata_exists( 'post', $post->ID, Campaign::META_IMAGE_POSITION_Y )
			? $this->campaign_image_service->normalize_position_y( get_post_meta( $post->ID, Campaign::META_IMAGE_POSITION_Y, true ) )
			: CampaignImageService::DEFAULT_POSITION_Y;
		$image_frame_size        = $this->image_framing_service->normalize_desktop_frame_size( get_post_meta( $post->ID, Campaign::META_IMAGE_FRAME_SIZE, true ) );
		$mobile_image_height     = metadata_exists( 'post', $post->ID, Campaign::META_MOBILE_IMAGE_HEIGHT )
			? $this->image_framing_service->normalize_optional_mobile_height( get_post_meta( $post->ID, Campaign::META_MOBILE_IMAGE_HEIGHT, true ) )
			: null;
		$mobile_image_position_x = metadata_exists( 'post', $post->ID, Campaign::META_MOBILE_IMAGE_POSITION_X )
			? $this->image_framing_service->normalize_optional_position( get_post_meta( $post->ID, Campaign::META_MOBILE_IMAGE_POSITION_X, true ) )
			: null;
		$mobile_image_position_y = metadata_exists( 'post', $post->ID, Campaign::META_MOBILE_IMAGE_POSITION_Y )
			? $this->image_framing_service->normalize_optional_position( get_post_meta( $post->ID, Campaign::META_MOBILE_IMAGE_POSITION_Y, true ) )
			: null;
		$image_overlay           = $this->campaign_image_service->normalize_overlay( get_post_meta( $post->ID, Campaign::META_IMAGE_OVERLAY, true ) );
		$image_overlay_color     = $this->campaign_image_service->normalize_overlay_color( get_post_meta( $post->ID, Campaign::META_IMAGE_OVERLAY_COLOR, true ) );
		$date_format             = get_option( 'date_format' );
		$date_format             = is_string( $date_format ) ? $date_format : '';
		$modified_date           = get_the_modified_date( $date_format, $post );
		$modified_date           = is_string( $modified_date ) ? $modified_date : '';
		$button_text             = $this->get_meta_string( (int) $post->ID, Campaign::META_BUTTON_TEXT );
		$button_url              = $this->get_meta_string( (int) $post->ID, Campaign::META_BUTTON_URL );
		$button_target           = $this->normalize_button_target( $this->get_meta_string( (int) $post->ID, Campaign::META_BUTTON_TARGET ) );
		$button_enabled          = $this->get_button_enabled( (int) $post->ID, $button_text, $button_url );

		return new Campaign(
			(int) $post->ID,
			(string) get_the_title( $post ),
			$type,
			$status,
			$this->get_meta_string( (int) $post->ID, Campaign::META_MESSAGE ),
			$this->get_meta_string( (int) $post->ID, Campaign::META_TOP_LABEL ),
			$button_text,
			$button_url,
			$button_target,
			$button_enabled,
			$modified_date,
			$scope,
			$page_ids,
			$trigger_type,
			$delay_seconds,
			$scroll_percent,
			$frequency_type,
			$frequency_days,
			$bg_color,
			$text_color,
			$accent_color,
			$button_text_color,
			$close_color,
			$corner_style,
			$campaign_format,
			$button_radius,
			$start_date,
			$end_date,
			$device_scope,
			$image_id,
			$image_layout,
			$image_position,
			$image_position_x,
			$image_position_y,
			$image_overlay,
			$image_overlay_color,
			$this->get_meta_string( (int) $post->ID, Campaign::META_TRUST_TEXT ),
			$title_color,
			$image_frame_size,
			$mobile_image_height,
			$mobile_image_position_x,
			$mobile_image_position_y,
			$style_preset,
			$spacing_preset,
			$typography_preset,
			$animation,
			$this->get_meta_string( (int) $post->ID, Campaign::META_HIGHLIGHT_TEXT ),
			$this->visual_style_service->normalize_highlight_size( get_post_meta( $post->ID, Campaign::META_HIGHLIGHT_SIZE, true ) ),
			$highlight_color,
			$highlight_weight,
			$text_alignment
		);
	}

	/**
	 * Persist an optional override or remove it to restore inheritance.
	 *
	 * @param int      $campaign_id Campaign id.
	 * @param string   $meta_key Meta key.
	 * @param int|null $value Optional sanitized value.
	 */
	private function save_optional_meta( int $campaign_id, string $meta_key, ?int $value ): void {
		if ( null === $value ) {
			delete_post_meta( $campaign_id, $meta_key );
			return;
		}

		update_post_meta( $campaign_id, $meta_key, $value );
	}

	/**
	 * Read a scalar string from prepared campaign data.
	 *
	 * @param array<string, mixed> $data Prepared campaign data.
	 * @param string               $key Key.
	 * @param string               $default_value Default value.
	 */
	private function get_data_string( array $data, string $key, string $default_value = '' ): string {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? (string) $value : $default_value;
	}

	/**
	 * Read a scalar string from campaign post meta.
	 *
	 * @param int    $post_id Post id.
	 * @param string $meta_key Meta key.
	 */
	private function get_meta_string( int $post_id, string $meta_key ): string {
		$value = get_post_meta( $post_id, $meta_key, true );

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Read the explicit CTA state, with legacy inference for older campaigns.
	 *
	 * @param int    $post_id Post id.
	 * @param string $button_text Button text.
	 * @param string $button_url Button URL.
	 */
	private function get_button_enabled( int $post_id, string $button_text, string $button_url ): bool {
		if ( ! metadata_exists( 'post', $post_id, Campaign::META_BUTTON_ENABLED ) ) {
			return '' !== trim( $button_text ) || '' !== trim( $button_url );
		}

		$value = get_post_meta( $post_id, Campaign::META_BUTTON_ENABLED, true );

		return in_array( $value, array( true, 1, '1', 'true', 'on' ), true );
	}

	/**
	 * Normalize the saved button target.
	 *
	 * @param string $target Raw target.
	 */
	private function normalize_button_target( string $target ): string {
		return in_array( $target, array( 'same', 'new' ), true ) ? $target : 'same';
	}
}
