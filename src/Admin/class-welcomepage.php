<?php
/**
 * Welcome screen.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Support\AssetVersion;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Welcome page.
 */
final class WelcomePage {
	/**
	 * Render the initial admin screen.
	 */
	public function render(): void {
		$new_url      = admin_url( 'admin.php?page=bellepopups-campaigns&action=new' );
		$presets_url  = admin_url( 'admin.php?page=bellepopups-templates' );
		$demo_classes = implode(
			' ',
			array(
				'bellepopups-welcome-demo',
				'bellepopups-live-preview',
				'bellepopups-live-preview--modal',
				'bellepopups-live-preview--format-square',
				'bellepopups-live-preview--button-pill',
				'bellepopups-live-preview--image-background',
				'bellepopups-live-preview--has-image',
				'bellepopups-live-preview--welcome',
				'is-desktop-preview',
			)
		);
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--welcome">
			<h1 class="screen-reader-text"><?php echo esc_html( BELLEPOPUPS_BRAND_NAME ); ?></h1>

			<section class="bellepopups-welcome-hero" aria-labelledby="bellepopups-title">
				<div class="bellepopups-welcome-hero__content">
					<div class="bellepopups-welcome-hero__brand">
						<span class="bellepopups-welcome-hero__mark" aria-hidden="true">
							<img src="<?php echo esc_url( AssetVersion::url( 'assets/images/bellepopups-icon.png' ) ); ?>" alt="" />
						</span>
						<span class="bellepopups-welcome-hero__wordmark" aria-label="<?php echo esc_attr( BELLEPOPUPS_BRAND_NAME ); ?>">
							<span class="bellepopups-welcome-hero__wordmark-light"><?php echo esc_html( substr( BELLEPOPUPS_BRAND_NAME, 0, 5 ) ); ?></span><span class="bellepopups-welcome-hero__wordmark-strong"><?php echo esc_html( substr( BELLEPOPUPS_BRAND_NAME, 5 ) ); ?></span>
						</span>
					</div>

					<div id="bellepopups-title" class="bellepopups-welcome-hero__title" role="heading" aria-level="2">
						<span class="bellepopups-welcome-hero__title-strong"><?php echo esc_html__( 'Professional popups, without complications', 'bellepopups' ); ?></span>
						<span class="bellepopups-welcome-hero__title-light"><?php echo esc_html__( 'Ready for every screen.', 'bellepopups' ); ?></span>
						<span class="bellepopups-welcome-hero__title-mobile-strong"><?php echo esc_html__( 'Professional popups', 'bellepopups' ); ?></span>
						<span class="bellepopups-welcome-hero__title-mobile-light"><?php echo esc_html__( 'without complications.', 'bellepopups' ); ?></span>
					</div>

					<p class="bellepopups-welcome-hero__lead">
						<?php echo esc_html__( 'Start with a useful template, choose a safe visual style, and check the responsive preview. Accessibility is built in.', 'bellepopups' ); ?>
					</p>

					<div class="bellepopups-welcome-hero__actions">
						<a class="button button-primary bellepopups-button-primary" href="<?php echo esc_url( $new_url ); ?>">
							<?php echo esc_html__( 'Create campaign', 'bellepopups' ); ?>
						</a>
						<a class="button bellepopups-button-secondary" href="<?php echo esc_url( $presets_url ); ?>">
							<?php echo esc_html__( 'View templates', 'bellepopups' ); ?>
						</a>
					</div>
				</div>

				<div class="<?php echo esc_attr( $demo_classes ); ?>" aria-hidden="true">
					<div class="bellepopups-live-preview__stage">
						<div class="bellepopups-live-preview__browser">
							<span></span>
							<span></span>
							<span></span>
						</div>
						<div class="bellepopups-live-preview__screen">
							<div class="bellepopups-live-preview__campaign">
								<span class="bellepopups-live-preview__image bellepopups-welcome-demo__image"></span>
								<span class="bellepopups-live-preview__image-overlay bellepopups-welcome-demo__image-overlay"></span>
								<span class="bellepopups-live-preview__close bellepopups-welcome-demo__close">
									<span aria-hidden="true">&times;</span>
								</span>
								<div class="bellepopups-live-preview__content">
									<p class="bellepopups-live-preview__message"><?php echo esc_html__( '20% off', 'bellepopups' ); ?></p>
									<p class="bellepopups-live-preview__trust"><?php echo esc_html__( 'Offer valid until August 31.', 'bellepopups' ); ?></p>
									<span class="bellepopups-live-preview__button">
										<?php echo esc_html__( 'Book now', 'bellepopups' ); ?>
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</section>
		</div>
		<?php
	}
}
