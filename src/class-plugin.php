<?php
/**
 * Main plugin bootstrap.
 *
 * @package BellePopups
 */

namespace BellePopups;

use BellePopups\Admin\AdminMenu;
use BellePopups\Admin\Assets;
use BellePopups\Admin\CampaignFormPage;
use BellePopups\Admin\CampaignPresetsPage;
use BellePopups\Admin\CampaignsPage;
use BellePopups\Frontend\Assets as FrontendAssets;
use BellePopups\Frontend\CampaignRenderer;
use BellePopups\Frontend\Frontend;
use BellePopups\Frontend\PreviewController;
use BellePopups\Frontend\VisualEditingContext;
use BellePopups\PostType\CampaignPostType;
use BellePopups\Repository\CampaignRepository;
use BellePopups\Service\CampaignActionService;
use BellePopups\Service\CampaignConflictService;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\CampaignPresetService;
use BellePopups\Service\CampaignSaveService;
use BellePopups\Service\CampaignStatusService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\CampaignValidationService;
use BellePopups\Service\DisplayRulesService;
use BellePopups\Service\DisplayTimingService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\FrequencyService;
use BellePopups\Service\ImageFramingService;
use BellePopups\Service\ScheduleService;
use BellePopups\Service\VisualStyleService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin.
 */
final class Plugin {
	/**
	 * Plugin singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Tracks whether hooks were already registered.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Get the plugin instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register plugin hooks.
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		$this->initialized = true;

		add_action( 'init', array( $this, 'load_textdomain' ), 0 );

		$campaign_type_service   = new CampaignTypeService();
		$campaign_status_service = new CampaignStatusService();
		$display_rules_service   = new DisplayRulesService();
		$display_timing_service  = new DisplayTimingService();
		$device_rules_service    = new DeviceRulesService();
		$frequency_service       = new FrequencyService();
		$visual_style_service    = new VisualStyleService();
		$schedule_service        = new ScheduleService();
		$campaign_image_service  = new CampaignImageService();
		$image_framing_service   = new ImageFramingService( $campaign_image_service );
		$campaign_preset_service = new CampaignPresetService();
		$campaign_repository     = new CampaignRepository( $campaign_type_service, $campaign_status_service, $display_rules_service, $display_timing_service, $device_rules_service, $frequency_service, $visual_style_service, $schedule_service, $campaign_image_service, $image_framing_service );
		$campaign_validation     = new CampaignValidationService( $campaign_type_service, $campaign_status_service, $display_rules_service, $display_timing_service, $device_rules_service, $frequency_service, $visual_style_service, $schedule_service, $campaign_image_service, $image_framing_service );
		$campaign_conflicts      = new CampaignConflictService( $campaign_repository, $display_rules_service, $device_rules_service, $schedule_service );
		$campaign_save_service   = new CampaignSaveService( $campaign_repository, $campaign_validation, $campaign_conflicts );
		$campaign_post_type      = new CampaignPostType( $campaign_type_service, $campaign_status_service, $display_rules_service, $display_timing_service, $device_rules_service, $frequency_service, $visual_style_service, $schedule_service, $campaign_image_service, $image_framing_service );
		$campaign_renderer       = new CampaignRenderer( $campaign_type_service, $device_rules_service, $campaign_image_service, $visual_style_service, $image_framing_service );

		$campaign_post_type->register_hooks();

		if ( is_admin() ) {
			$assets                = new Assets();
			$welcome_page          = new Admin\WelcomePage();
			$campaign_actions      = new CampaignActionService( $campaign_repository, $campaign_status_service, $campaign_conflicts );
			$campaign_form_page    = new CampaignFormPage( $campaign_repository, $campaign_save_service, $campaign_preset_service, $campaign_type_service, $campaign_status_service, $display_rules_service, $display_timing_service, $device_rules_service, $frequency_service, $visual_style_service, $campaign_image_service, $campaign_renderer, $image_framing_service );
			$campaign_presets_page = new CampaignPresetsPage( $campaign_preset_service, $campaign_renderer );
			$campaigns_page        = new CampaignsPage( $campaign_repository, $campaign_type_service, $campaign_status_service, $device_rules_service, $schedule_service, $campaign_form_page, $campaign_presets_page, $campaign_renderer );
			$admin_menu            = new AdminMenu( $welcome_page, $campaigns_page );

			$admin_menu->register_hooks();
			$assets->register_hooks();
			$campaign_actions->register_hooks();
			$campaign_form_page->register_hooks();
		} else {
			$frontend_assets        = new FrontendAssets();
			$visual_editing_context = new VisualEditingContext();
			$frontend               = new Frontend( $campaign_repository, $frontend_assets, $campaign_renderer, $display_rules_service, $schedule_service, $visual_editing_context );
			$preview                = new PreviewController( $campaign_repository, $frontend_assets, $campaign_renderer );

			$frontend->register_hooks();
			$preview->register_hooks();
		}
	}

	/**
	 * Load official translations first and use the bundled catalog as fallback.
	 */
	public function load_textdomain(): void {
		if ( is_textdomain_loaded( 'bellepopups' ) ) {
			return;
		}

		$locale            = determine_locale();
		$catalog_basename  = 'bellepopups-' . $locale;
		$external_basepath = WP_LANG_DIR . '/plugins/' . $catalog_basename;

		if ( is_readable( $external_basepath . '.l10n.php' ) || is_readable( $external_basepath . '.mo' ) ) {
			load_textdomain( 'bellepopups', $external_basepath . '.mo', $locale );
		}

		$bundled_mo = BELLEPOPUPS_PATH . 'languages/' . $catalog_basename . '.mo';
		if ( is_readable( $bundled_mo ) ) {
			load_textdomain( 'bellepopups', $bundled_mo, $locale );
		}
	}
}
