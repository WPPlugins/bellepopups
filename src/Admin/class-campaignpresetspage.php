<?php
/**
 * Campaign presets admin screen.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Domain\Campaign;
use BellePopups\Frontend\CampaignRenderer;
use BellePopups\Rendering\CampaignRenderContext;
use BellePopups\Service\CampaignPresetService;
use BellePopups\Support\AssetVersion;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign presets page.
 */
final class CampaignPresetsPage {
	/**
	 * Campaign preset definitions.
	 *
	 * @var CampaignPresetService
	 * @param CampaignPresetService $preset_service Preset service.
	 */
	private CampaignPresetService $preset_service;

	/**
	 * Canonical campaign renderer.
	 *
	 * @var CampaignRenderer
	 */
	private CampaignRenderer $campaign_renderer;

	/**
	 * Constructor.
	 *
	 * @param CampaignPresetService $preset_service Campaign preset service.
	 * @param CampaignRenderer      $campaign_renderer Canonical campaign renderer.
	 */
	public function __construct( CampaignPresetService $preset_service, CampaignRenderer $campaign_renderer ) {
		$this->preset_service    = $preset_service;
		$this->campaign_renderer = $campaign_renderer;
	}

	/**
	 * Render the presets screen.
	 */
	public function render(): void {
		$campaigns_url = admin_url( 'admin.php?page=bellepopups-campaigns' );
		$presets       = $this->preset_service->get_presets();
		$categories    = $this->get_template_categories( $presets );
		$preview_shell = $this->get_canonical_preview_markup();
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--presets">
			<header class="bellepopups-templates-hero">
				<div class="bellepopups-templates-hero__content">
					<h1 class="bellepopups-templates-hero__title"><?php echo esc_html__( 'Ready-to-use templates', 'bellepopups' ); ?></h1>
					<p class="bellepopups-templates-hero__tagline"><?php echo esc_html__( 'Choose a template, add an image, and create a professional campaign in minutes.', 'bellepopups' ); ?></p>
				</div>

				<a class="button bellepopups-button-secondary" href="<?php echo esc_url( $campaigns_url ); ?>">
					<?php echo esc_html__( 'Back to campaigns', 'bellepopups' ); ?>
				</a>
			</header>

			<div class="bellepopups-templates-guide" data-bellepopups-template-filters aria-label="<?php echo esc_attr__( 'Filter templates by use', 'bellepopups' ); ?>">
				<button type="button" class="bellepopups-templates-filter is-active" data-bellepopups-template-filter="all" aria-pressed="true"><?php echo esc_html__( 'All templates', 'bellepopups' ); ?></button>
				<?php foreach ( $categories as $slug => $label ) : ?>
					<button type="button" class="bellepopups-templates-filter" data-bellepopups-template-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>

			<div class="bellepopups-presets-grid">
				<?php foreach ( $presets as $preset_id => $preset ) : ?>
					<?php $this->render_preset_card( $preset_id, $preset, $preview_shell ); ?>
				<?php endforeach; ?>
			</div>

			<?php $this->render_template_preview( $preview_shell ); ?>
		</div>
		<?php
	}

	/**
	 * Render one preset card.
	 *
	 * @param string               $preset_id Preset id.
	 * @param array<string, mixed> $preset Preset.
	 * @param string               $preview_shell Base64-encoded canonical preview markup.
	 */
	private function render_preset_card( string $preset_id, array $preset, string $preview_shell ): void {
		$data         = isset( $preset['data'] ) && is_array( $preset['data'] ) ? $preset['data'] : array();
		$type         = sanitize_key( $this->get_string_value( $data, 'type', 'modal' ) );
		$format_label = $this->get_string_value( $preset, 'format_label', $this->get_format_label( $type ) );
		$objective    = $this->get_string_value( $preset, 'objective', $this->get_string_value( $preset, 'use' ) );
		$use          = $this->get_string_value( $preset, 'use' );
		$category     = $this->get_preset_category_slug( $preset_id );
		$name         = $this->get_string_value( $preset, 'name' );
		$description  = $this->get_string_value( $preset, 'description' );
		$meta_label   = sprintf(
			/* translators: 1: campaign format, 2: campaign objective. */
			__( 'Format: %1$s. Goal: %2$s.', 'bellepopups' ),
			$format_label,
			$objective
		);
		$preview_data = $this->preset_service->get_preview_data( $preset_id );
		$preview_json = wp_json_encode( $preview_data );
		$preview_json = is_string( $preview_json ) ? $preview_json : '{}';
		$use_url      = admin_url(
			add_query_arg(
				array(
					'page'   => 'bellepopups-campaigns',
					'action' => 'new',
					'preset' => sanitize_key( $preset_id ),
				),
				'admin.php'
			)
		);
		?>
		<section class="bellepopups-preset-card bellepopups-preset-card--<?php echo esc_attr( sanitize_html_class( $preset_id ) ); ?>" data-bellepopups-template-card data-bellepopups-template-category="<?php echo esc_attr( $category ); ?>">
			<div class="bellepopups-preset-card__body">
				<span class="bellepopups-preset-card__tag"><?php echo esc_html( $use ); ?></span>
				<h2><?php echo esc_html( $name ); ?></h2>
				<p><?php echo esc_html( $description ); ?></p>

				<div class="bellepopups-preset-card__meta" aria-label="<?php echo esc_attr( $meta_label ); ?>">
					<span><?php echo esc_html( $format_label ); ?></span>
					<span class="bellepopups-preset-card__meta-separator" aria-hidden="true">&middot;</span>
					<span><?php echo esc_html( $objective ); ?></span>
				</div>
			</div>

			<?php $this->render_preset_preview( $preset_id, $preview_json, $preview_shell ); ?>

			<div class="bellepopups-template-card__actions">
				<button type="button" class="button bellepopups-template-card__preview-button" data-bellepopups-template-preview-trigger data-bellepopups-template-preview="<?php echo esc_attr( $preview_json ); ?>">
					<?php echo esc_html__( 'Preview', 'bellepopups' ); ?>
				</button>
				<a class="button bellepopups-template-card__button" href="<?php echo esc_url( $use_url ); ?>">
					<?php echo esc_html__( 'Use template', 'bellepopups' ); ?>
				</a>
			</div>
		</section>
		<?php
	}

	/**
	 * Get template categories from current presets.
	 *
	 * @param array<string, array<string, mixed>> $presets Presets.
	 * @return array<string, string>
	 */
	private function get_template_categories( array $presets ): array {
		$categories = array();

		foreach ( $presets as $preset_id => $preset ) {
			if ( ! is_array( $preset ) ) {
				continue;
			}

			$slug = $this->get_preset_category_slug( (string) $preset_id );

			if ( isset( $categories[ $slug ] ) ) {
				continue;
			}

			$label = $this->get_string_value( $preset, 'use' );

			if ( '' !== $label ) {
				$categories[ $slug ] = $label;
			}
		}

		return $categories;
	}

	/**
	 * Get the stable category slug for a preset.
	 *
	 * @param string $preset_id Preset id.
	 */
	private function get_preset_category_slug( string $preset_id ): string {
		$categories = array(
			'book_appointment'      => 'bookings',
			'free_consultation'     => 'consultation',
			'facial_promo'          => 'promotions',
			'treatment_discount'    => 'promotions',
			'flash_promotion'       => 'promotions',
			'beauty_gift_card'      => 'shop-gift-cards',
			'limited_beauty_course' => 'courses',
			'new_treatment'         => 'trust',
			'last_appointments'     => 'bookings',
			'bridal_events'         => 'trust',
			'summer_skin'           => 'seasonal',
			'black_friday_beauty'   => 'seasonal',
			'email_signup'          => 'email',
			'important_notice'      => 'notices',
			'holiday_closure'       => 'notices',
			'waiting_list'          => 'bookings',
			'whatsapp_contact'      => 'contact',
		);

		return $categories[ $preset_id ] ?? sanitize_key( $preset_id );
	}

	/**
	 * Render one canonical campaign snapshot from the preset preview data.
	 *
	 * @param string $preset_id Preset id.
	 * @param string $preview_json Encoded preset preview data.
	 * @param string $preview_shell Base64-encoded canonical preview markup.
	 */
	private function render_preset_preview( string $preset_id, string $preview_json, string $preview_shell ): void {
		?>
		<div class="bellepopups-template-preview bellepopups-template-thumbnail" data-bellepopups-template-thumbnail="<?php echo esc_attr( sanitize_key( $preset_id ) ); ?>" data-bellepopups-template-thumbnail-config="<?php echo esc_attr( $preview_json ); ?>" aria-hidden="true">
			<div class="bellepopups-template-thumbnail__stage bellepopups-canonical-preview-host">
				<iframe
					class="bellepopups-template-thumbnail__frame bellepopups-canonical-preview-frame"
					data-bellepopups-template-thumbnail-frame
					data-bellepopups-frontend-css="<?php echo esc_url( AssetVersion::url( 'assets/css/frontend.css' ) ); ?>"
					data-bellepopups-canonical-markup="<?php echo esc_attr( $preview_shell ); ?>"
					data-bellepopups-close-label="<?php echo esc_attr__( 'Close campaign', 'bellepopups' ); ?>"
					data-preview-device="desktop"
					title="<?php echo esc_attr__( 'Template design preview', 'bellepopups' ); ?>"
					tabindex="-1"
					aria-hidden="true"
				></iframe>
			</div>
		</div>
		<?php
	}

	/**
	 * Build the shared empty canonical surface populated by JavaScript per preset.
	 */
	private function get_canonical_preview_markup(): string {
		$campaign = new Campaign( 0, '', 'modal', 'draft' );
		$markup   = $this->campaign_renderer->render_surface( $campaign, CampaignRenderContext::editor( 880 ) );

		return base64_encode( $markup ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Safe transport through an escaped data attribute.
	}

	/**
	 * Get a readable campaign format label.
	 *
	 * @param string $type Type.
	 */
	private function get_format_label( string $type ): string {
		$labels = array(
			'modal'           => __( 'Centered popup', 'bellepopups' ),
			'top_bar'         => __( 'Top bar', 'bellepopups' ),
			'bottom_bar'      => __( 'Bottom bar', 'bellepopups' ),
			'floating_banner' => __( 'Floating banner', 'bellepopups' ),
			'slide_in'        => __( 'Side notice', 'bellepopups' ),
			'compact_notice'  => __( 'Compact notice', 'bellepopups' ),
		);

		return $labels[ $type ] ?? __( 'Centered popup', 'bellepopups' );
	}

	/**
	 * Read a scalar string from preset data.
	 *
	 * @param array<string, mixed> $data Data.
	 * @param string               $key Key.
	 * @param string               $default_value Default value.
	 */
	private function get_string_value( array $data, string $key, string $default_value = '' ): string {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? (string) $value : $default_value;
	}

	/**
	 * Render the reusable canonical preview used by template cards.
	 *
	 * @param string $preview_shell Base64-encoded canonical preview markup.
	 */
	private function render_template_preview( string $preview_shell ): void {
		?>
		<div class="bellepopups-test-preview bellepopups-template-preview-run" data-bellepopups-template-preview-root hidden>
			<div class="bellepopups-test-preview__overlay bellepopups-template-preview-run__overlay" data-bellepopups-template-preview-overlay hidden></div>
			<section class="bellepopups-canonical-test-shell bellepopups-template-preview-run__shell" data-bellepopups-template-preview-shell role="dialog" aria-modal="true" aria-label="<?php echo esc_attr__( 'Template preview', 'bellepopups' ); ?>">
				<span class="bellepopups-test-preview__badge bellepopups-template-preview-run__badge"><?php echo esc_html__( 'Template preview', 'bellepopups' ); ?></span>
				<button type="button" class="bellepopups-test-preview__close bellepopups-template-preview-run__close" data-bellepopups-template-preview-close aria-label="<?php echo esc_attr__( 'Close preview', 'bellepopups' ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
				<div class="bellepopups-canonical-test-host bellepopups-template-preview-run__host" data-bellepopups-template-preview-frame-host>
					<iframe
						class="bellepopups-template-preview-run__frame bellepopups-canonical-preview-frame"
						data-bellepopups-template-preview-frame
						data-bellepopups-frontend-css="<?php echo esc_url( AssetVersion::url( 'assets/css/frontend.css' ) ); ?>"
						data-bellepopups-canonical-markup="<?php echo esc_attr( $preview_shell ); ?>"
						data-bellepopups-close-label="<?php echo esc_attr__( 'Close campaign', 'bellepopups' ); ?>"
						data-preview-device="desktop"
						title="<?php echo esc_attr__( 'Full template design preview', 'bellepopups' ); ?>"
						tabindex="-1"
						aria-hidden="true"
					></iframe>
				</div>
			</section>
		</div>
		<?php
	}
}
