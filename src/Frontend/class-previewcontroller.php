<?php
/**
 * Protected frontend preview controller.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

use BellePopups\Repository\CampaignRepository;
use BellePopups\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders one nonce-protected campaign through the public renderer.
 */
final class PreviewController {
	public const QUERY_ARG = 'bellepopups_preview_campaign';

	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 */
	private CampaignRepository $repository;

	/**
	 * Frontend assets.
	 *
	 * @var Assets
	 */
	private Assets $assets;

	/**
	 * Campaign renderer.
	 *
	 * @var CampaignRenderer
	 */
	private CampaignRenderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository $repository Campaign repository.
	 * @param Assets             $assets Frontend assets.
	 * @param CampaignRenderer   $renderer Campaign renderer.
	 */
	public function __construct( CampaignRepository $repository, Assets $assets, CampaignRenderer $renderer ) {
		$this->repository = $repository;
		$this->assets     = $assets;
		$this->renderer   = $renderer;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'render_preview' ), 0 );
	}

	/**
	 * Check whether the current request is a BellePopups isolated preview.
	 */
	public static function is_preview_request(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is verified before rendering the protected preview.
		return isset( $_GET[ self::QUERY_ARG ] );
	}

	/**
	 * Build a nonce-protected frontend preview URL.
	 *
	 * @param int $campaign_id Campaign id.
	 */
	public static function get_preview_url( int $campaign_id ): string {
		$campaign_id = absint( $campaign_id );
		$url         = add_query_arg( self::QUERY_ARG, $campaign_id, home_url( '/' ) );

		return wp_nonce_url( $url, self::nonce_action( $campaign_id ) );
	}

	/**
	 * Render one campaign through the public frontend assets and renderer.
	 */
	public function render_preview(): void {
		if ( ! self::is_preview_request() ) {
			return;
		}

		$campaign_id   = isset( $_GET[ self::QUERY_ARG ] ) ? absint( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : 0;
		$nonce         = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		$preview_title = sprintf(
			/* translators: %s: product brand name. */
			__( '%s preview', 'bellepopups' ),
			BELLEPOPUPS_BRAND_NAME
		);

		if ( $campaign_id <= 0 || ! is_user_logged_in() || ! current_user_can( Capabilities::manage_plugin() ) || ! wp_verify_nonce( $nonce, self::nonce_action( $campaign_id ) ) ) {
			wp_die( esc_html__( 'You are not allowed to preview this campaign.', 'bellepopups' ), esc_html( $preview_title ), array( 'response' => 403 ) );
		}

		$campaign = $this->repository->find( $campaign_id );

		if ( null === $campaign ) {
			wp_die( esc_html__( 'Campaign not found.', 'bellepopups' ), esc_html( $preview_title ), array( 'response' => 404 ) );
		}

		$isolated_preview_label = sprintf(
			/* translators: %s: product brand name. */
			__( '%s isolated preview', 'bellepopups' ),
			BELLEPOPUPS_BRAND_NAME
		);

		$pending = get_post_meta( $campaign_id, \BellePopups\Canvas::DRAFT, true );
		$preview_trigger = $pending['data']['trigger_type'] ?? $campaign->get_trigger_type();
		$this->renderer->set_campaigns( array( $campaign ) );
		$this->assets->enqueue();

		status_header( 200 );
		nocache_headers();

		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>" />
			<meta name="viewport" content="width=device-width, initial-scale=1" />
			<title><?php echo esc_html( sprintf( '%s - %s', $preview_title, $campaign->get_title() ) ); ?></title>
			<?php wp_head(); ?>
		</head>
		<body <?php body_class( 'bellepopups-isolated-preview' ); ?>>
			<?php if ( 'on_click' === $preview_trigger ) : ?>
				<a class="bpc-test-trigger" href="#bellepopups-<?php echo (int) $campaign_id; ?>">Abrir popup de prueba</a>
			<?php endif; ?>
			<main class="bellepopups-isolated-preview__page" aria-label="<?php echo esc_attr( $isolated_preview_label ); ?>">
				<div class="bellepopups-isolated-preview__content" aria-hidden="true">
					<span></span>
					<span></span>
					<span></span>
				</div>
			</main>
			<?php $this->renderer->render(); ?>
			<?php wp_footer(); ?>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Build a nonce action for a campaign preview.
	 *
	 * @param int $campaign_id Campaign id.
	 */
	private static function nonce_action( int $campaign_id ): string {
		return 'bellepopups_preview_campaign_' . absint( $campaign_id );
	}
}
