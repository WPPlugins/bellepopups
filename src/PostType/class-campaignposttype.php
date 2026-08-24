<?php
/**
 * Campaign post type registration.
 *
 * @package BellePopups
 */

namespace BellePopups\PostType;

use BellePopups\Domain\Campaign;
use BellePopups\Repository\CampaignRepository;
use BellePopups\Service\CampaignStatusService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\ImageFramingService;
use BellePopups\Service\DisplayRulesService;
use BellePopups\Service\DisplayTimingService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\FrequencyService;
use BellePopups\Service\ScheduleService;
use BellePopups\Service\VisualStyleService;
use BellePopups\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign post type.
 */
final class CampaignPostType {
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
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the private campaign post type.
	 */
	public function register(): void {
		register_post_type(
			CampaignRepository::POST_TYPE,
			array(
				'labels'              => $this->get_labels(),
				'description'         => sprintf(
					/* translators: %s: product brand name. */
					__( 'Internal visual campaigns for %s.', 'bellepopups' ),
					BELLEPOPUPS_BRAND_NAME
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'query_var'           => false,
				'rewrite'             => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'supports'            => array( 'title' ),
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => CampaignRepository::POST_TYPE,
				'capabilities'        => $this->get_capabilities(),
				'map_meta_cap'        => false,
			)
		);

		$this->register_meta();
	}

	/**
	 * Return Spanish labels for internal campaign management.
	 *
	 * @return array<string, string>
	 */
	private function get_labels(): array {
		return array(
			'name'                  => _x( 'Campaigns', 'post type general name', 'bellepopups' ),
			'singular_name'         => _x( 'Campaign', 'post type singular name', 'bellepopups' ),
			'add_new'               => __( 'Add campaign', 'bellepopups' ),
			'add_new_item'          => __( 'Add new campaign', 'bellepopups' ),
			'edit_item'             => __( 'Edit campaign', 'bellepopups' ),
			'new_item'              => __( 'New campaign', 'bellepopups' ),
			'view_item'             => __( 'View campaign', 'bellepopups' ),
			'view_items'            => __( 'View campaigns', 'bellepopups' ),
			'search_items'          => __( 'Search campaigns', 'bellepopups' ),
			'not_found'             => __( 'No campaigns yet.', 'bellepopups' ),
			'not_found_in_trash'    => __( 'No campaigns in the trash.', 'bellepopups' ),
			'all_items'             => __( 'All campaigns', 'bellepopups' ),
			'archives'              => __( 'Campaign archives', 'bellepopups' ),
			'attributes'            => __( 'Campaign attributes', 'bellepopups' ),
			'insert_into_item'      => __( 'Insert into campaign', 'bellepopups' ),
			'uploaded_to_this_item' => __( 'Uploaded to this campaign', 'bellepopups' ),
			'filter_items_list'     => __( 'Filter campaigns', 'bellepopups' ),
			'items_list_navigation' => __( 'Campaign navigation', 'bellepopups' ),
			'items_list'            => __( 'Campaign list', 'bellepopups' ),
			'item_published'        => __( 'Campaign published.', 'bellepopups' ),
			'item_updated'          => __( 'Campaign updated.', 'bellepopups' ),
		);
	}

	/**
	 * Restrict internal campaign access to plugin managers for now.
	 *
	 * @return array<string, string>
	 */
	private function get_capabilities(): array {
		$capability = Capabilities::manage_plugin();

		return array(
			'edit_post'              => $capability,
			'read_post'              => $capability,
			'delete_post'            => $capability,
			'edit_posts'             => $capability,
			'edit_others_posts'      => $capability,
			'delete_posts'           => $capability,
			'publish_posts'          => $capability,
			'read_private_posts'     => $capability,
			'delete_private_posts'   => $capability,
			'delete_published_posts' => $capability,
			'delete_others_posts'    => $capability,
			'edit_private_posts'     => $capability,
			'edit_published_posts'   => $capability,
			'create_posts'           => $capability,
		);
	}

	/**
	 * Register internal campaign meta prepared for future editors.
	 */
	private function register_meta(): void {
		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TYPE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => CampaignTypeService::DEFAULT_TYPE,
				'sanitize_callback' => array( $this->type_service, 'normalize' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_STATUS,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => CampaignStatusService::DEFAULT_STATUS,
				'sanitize_callback' => array( $this->status_service, 'normalize' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_MESSAGE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TOP_LABEL,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize_top_label_meta' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_HIGHLIGHT_TEXT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize_highlight_text_meta' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_HIGHLIGHT_SIZE,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_HIGHLIGHT_SIZE,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_highlight_size' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_TEXT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_URL,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_TARGET,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'same',
				'sanitize_callback' => array( $this, 'sanitize_button_target' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_ENABLED,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'sanitize_callback' => array( $this, 'sanitize_button_enabled' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_DISPLAY_SCOPE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => DisplayRulesService::DEFAULT_SCOPE,
				'sanitize_callback' => array( $this->display_rules_service, 'normalize_scope' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_PAGE_IDS,
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => array( $this->display_rules_service, 'sanitize_page_ids' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TRIGGER_TYPE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => DisplayTimingService::DEFAULT_TRIGGER,
				'sanitize_callback' => array( $this->display_timing_service, 'normalize_trigger' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_DELAY_SECONDS,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => DisplayTimingService::DEFAULT_DELAY,
				'sanitize_callback' => array( $this->display_timing_service, 'normalize_delay_seconds' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_SCROLL_PERCENT,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => DisplayTimingService::DEFAULT_SCROLL,
				'sanitize_callback' => array( $this->display_timing_service, 'normalize_scroll_percent' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_FREQUENCY_TYPE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => FrequencyService::DEFAULT_TYPE,
				'sanitize_callback' => array( $this->frequency_service, 'normalize_type' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_FREQUENCY_DAYS,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => FrequencyService::DEFAULT_DAYS,
				'sanitize_callback' => array( $this->frequency_service, 'normalize_days' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BG_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_BG_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_bg_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TITLE_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_TITLE_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_title_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TEXT_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_TEXT_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_text_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_ACCENT_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_ACCENT_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_accent_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_HIGHLIGHT_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_HIGHLIGHT_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_highlight_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		$controlled_visual_meta = array(
			Campaign::META_STYLE_PRESET      => array( VisualStyleService::DEFAULT_STYLE_PRESET, 'normalize_style_preset' ),
			Campaign::META_SPACING_PRESET    => array( VisualStyleService::DEFAULT_SPACING_PRESET, 'normalize_spacing_preset' ),
			Campaign::META_TYPOGRAPHY_PRESET => array( VisualStyleService::DEFAULT_TYPOGRAPHY_PRESET, 'normalize_typography_preset' ),
			Campaign::META_ANIMATION         => array( VisualStyleService::DEFAULT_ANIMATION, 'normalize_animation' ),
			Campaign::META_TEXT_ALIGNMENT    => array( VisualStyleService::DEFAULT_TEXT_ALIGNMENT, 'normalize_text_alignment' ),
			Campaign::META_HIGHLIGHT_WEIGHT  => array( VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT, 'normalize_highlight_weight' ),
		);

		foreach ( $controlled_visual_meta as $meta_key => $meta_config ) {
			register_post_meta(
				CampaignRepository::POST_TYPE,
				$meta_key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => $meta_config[0],
					'sanitize_callback' => array( $this->visual_style_service, $meta_config[1] ),
					'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
					'show_in_rest'      => false,
				)
			);
		}

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_TEXT_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_BUTTON_TEXT_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_button_text_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_CLOSE_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_CLOSE_COLOR,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_close_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_CORNER_STYLE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_CORNER_STYLE,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_corner_style' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_CAMPAIGN_FORMAT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_CAMPAIGN_FORMAT,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_campaign_format' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_BUTTON_RADIUS,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => VisualStyleService::DEFAULT_BUTTON_RADIUS,
				'sanitize_callback' => array( $this->visual_style_service, 'normalize_button_radius' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_START_DATE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => ScheduleService::DEFAULT_START_DATE,
				'sanitize_callback' => array( $this->schedule_service, 'normalize_date' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_END_DATE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => ScheduleService::DEFAULT_END_DATE,
				'sanitize_callback' => array( $this->schedule_service, 'normalize_date' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_DEVICE_SCOPE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => DeviceRulesService::DEFAULT_SCOPE,
				'sanitize_callback' => array( $this->device_rules_service, 'normalize_scope' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_ID,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_IMAGE_ID,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_image_id' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_LAYOUT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_LAYOUT,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_layout' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_POSITION,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_POSITION,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_position' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_POSITION_X,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_POSITION_X,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_position_x' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_POSITION_Y,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_POSITION_Y,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_position_y' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_FRAME_SIZE,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => ImageFramingService::DEFAULT_DESKTOP_FRAME_SIZE,
				'sanitize_callback' => array( $this->image_framing_service, 'normalize_desktop_frame_size' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		foreach (
			array(
				Campaign::META_MOBILE_IMAGE_HEIGHT     => 'normalize_optional_mobile_height',
				Campaign::META_MOBILE_IMAGE_POSITION_X => 'normalize_optional_position',
				Campaign::META_MOBILE_IMAGE_POSITION_Y => 'normalize_optional_position',
			) as $meta_key => $sanitize_callback
		) {
			register_post_meta(
				CampaignRepository::POST_TYPE,
				$meta_key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'sanitize_callback' => array( $this->image_framing_service, $sanitize_callback ),
					'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
					'show_in_rest'      => false,
				)
			);
		}

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_OVERLAY,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_OVERLAY,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_overlay' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_IMAGE_OVERLAY_COLOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => CampaignImageService::DEFAULT_OVERLAY_COLOR,
				'sanitize_callback' => array( $this->campaign_image_service, 'normalize_overlay_color' ),
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);

		register_post_meta(
			CampaignRepository::POST_TYPE,
			Campaign::META_TRUST_TEXT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( $this, 'can_manage_campaign_meta' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Check access for internal campaign meta.
	 *
	 * @param mixed ...$args WordPress auth callback arguments.
	 */
	public function can_manage_campaign_meta( ...$args ): bool {
		unset( $args );

		return current_user_can( Capabilities::manage_plugin() );
	}

	/**
	 * Normalize the CTA enabled flag for campaign meta.
	 *
	 * @param mixed $value Raw value.
	 */
	public function sanitize_button_enabled( $value ): bool {
		return in_array( $value, array( true, 1, '1', 'true', 'on' ), true );
	}

	/**
	 * Sanitize the optional top label for campaign meta.
	 *
	 * @param mixed $value Raw value.
	 */
	public function sanitize_top_label_meta( $value ): string {
		$value = is_scalar( $value ) ? sanitize_text_field( wp_unslash( (string) $value ) ) : '';

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, 40 );
		}

		return substr( $value, 0, 40 );
	}

	/**
	 * Sanitize the optional short promotional value for campaign meta.
	 *
	 * @param mixed $value Raw value.
	 */
	public function sanitize_highlight_text_meta( $value ): string {
		$value = is_scalar( $value ) ? sanitize_text_field( wp_unslash( (string) $value ) ) : '';

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, 6 );
		}

		return substr( $value, 0, 6 );
	}

	/**
	 * Normalize the CTA browser target for campaign meta.
	 *
	 * @param mixed $value Raw value.
	 */
	public function sanitize_button_target( $value ): string {
		$target = is_scalar( $value ) ? (string) $value : '';

		return in_array( $target, array( 'same', 'new' ), true ) ? $target : 'same';
	}
}
