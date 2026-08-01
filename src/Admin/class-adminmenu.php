<?php
/**
 * Admin menu registration.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu.
 */
final class AdminMenu {
	/**
	 * Admin page renderer.
	 *
	 * @var WelcomePage
	 * @param WelcomePage $welcome_page Welcome page.
	 * @param CampaignsPage $campaigns_page Campaigns page.
	 */
	private WelcomePage $welcome_page;

	/**
	 * Campaigns page renderer.
	 *
	 * @var CampaignsPage
	 */
	private CampaignsPage $campaigns_page;

	/**
	 * Constructor.
	 *
	 * @param WelcomePage   $welcome_page Welcome page.
	 * @param CampaignsPage $campaigns_page Campaigns page.
	 */
	public function __construct( WelcomePage $welcome_page, CampaignsPage $campaigns_page ) {
		$this->welcome_page   = $welcome_page;
		$this->campaigns_page = $campaigns_page;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_filter( 'submenu_file', array( $this, 'filter_submenu_file' ) );
	}

	/**
	 * Register the main BellePopups admin menu.
	 */
	public function register_menu(): void {
		add_menu_page(
			esc_html__( 'BellePopups', 'bellepopups' ),
			esc_html__( 'BellePopups', 'bellepopups' ),
			Capabilities::manage_plugin(),
			'bellepopups',
			array( $this->welcome_page, 'render' ),
			'none',
			56
		);

		add_submenu_page(
			'bellepopups',
			esc_html__( 'Create campaign', 'bellepopups' ),
			esc_html__( 'Create campaign', 'bellepopups' ),
			Capabilities::manage_plugin(),
			$this->get_create_campaign_menu_slug()
		);

		add_submenu_page(
			'bellepopups',
			esc_html__( 'My campaigns', 'bellepopups' ),
			esc_html__( 'My campaigns', 'bellepopups' ),
			Capabilities::manage_plugin(),
			'bellepopups-campaigns',
			array( $this->campaigns_page, 'render' )
		);

		add_submenu_page(
			'bellepopups',
			esc_html__( 'Templates', 'bellepopups' ),
			esc_html__( 'Templates', 'bellepopups' ),
			Capabilities::manage_plugin(),
			'bellepopups-templates',
			array( $this->campaigns_page, 'render_presets' )
		);
	}

	/**
	 * Keep the visible submenu state aligned with the current campaign action.
	 *
	 * @param mixed $submenu_file Current submenu file.
	 */
	public function filter_submenu_file( $submenu_file ): string {
		$submenu_file = is_string( $submenu_file ) ? $submenu_file : '';
		$page         = sanitize_key( (string) filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

		if ( 'bellepopups-templates' === $page ) {
			return 'bellepopups-templates';
		}

		if ( 'bellepopups-campaigns' !== $page ) {
			return $submenu_file;
		}

		$action      = sanitize_key( (string) filter_input( INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );
		$campaign_id = absint( filter_input( INPUT_GET, 'campaign_id', FILTER_VALIDATE_INT ) );

		if ( 'new' === $action && 0 === $campaign_id ) {
			return $this->get_create_campaign_menu_slug();
		}

		return 'bellepopups-campaigns';
	}

	/**
	 * Get the native URL used to render a new campaign in the existing editor.
	 */
	private function get_create_campaign_menu_slug(): string {
		return 'admin.php?page=bellepopups-campaigns&action=new';
	}
}
