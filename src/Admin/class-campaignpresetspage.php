<?php
/**
 * Campaign presets admin screen.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Service\CampaignPresetService;
use BellePopups\Service\VisualStyleService;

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
	 * Constructor.
	 *
	 * @param CampaignPresetService $preset_service Campaign preset service.
	 */
	public function __construct( CampaignPresetService $preset_service ) {
		$this->preset_service = $preset_service;
	}

	/**
	 * Render the presets screen.
	 */
	public function render(): void {
		$campaigns_url = admin_url( 'admin.php?page=bellepopups-campaigns' );
		$presets       = $this->preset_service->get_presets();
		$categories    = $this->get_template_categories( $presets );
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--presets">
			<header class="bellepopups-templates-hero">
				<div class="bellepopups-templates-hero__content">
					<h1 class="bellepopups-templates-hero__title"><?php echo esc_html__( 'Ready-to-use templates', 'bellepopups' ); ?></h1>
					<p class="bellepopups-templates-hero__tagline"><?php echo esc_html__( 'for aesthetics, beauty, and wellness.', 'bellepopups' ); ?></p>
					<p class="bellepopups-templates-hero__subtitle"><?php echo esc_html__( 'Choose a template and create it as a draft to review before publishing.', 'bellepopups' ); ?></p>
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
					<?php $this->render_preset_card( $preset_id, $preset ); ?>
				<?php endforeach; ?>
			</div>

			<?php $this->render_template_preview(); ?>
		</div>
		<?php
	}

	/**
	 * Render one preset card.
	 *
	 * @param string               $preset_id Preset id.
	 * @param array<string, mixed> $preset Preset.
	 */
	private function render_preset_card( string $preset_id, array $preset ): void {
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
		$preview_data = $this->get_preview_data( $preset );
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
			<?php $this->render_preset_preview( $preset_id ); ?>

			<div class="bellepopups-preset-card__body">
				<span class="bellepopups-preset-card__tag"><?php echo esc_html( $use ); ?></span>
				<h2><?php echo esc_html( $name ); ?></h2>
				<p><?php echo esc_html( $description ); ?></p>

				<div class="bellepopups-preset-card__meta" aria-label="<?php echo esc_attr( $meta_label ); ?>">
					<span><?php echo esc_html( $format_label ); ?></span>
					<span class="bellepopups-preset-card__meta-separator" aria-hidden="true">&middot;</span>
					<span><?php echo esc_html( $objective ); ?></span>
				</div>

				<div class="bellepopups-template-card__actions">
					<button type="button" class="button bellepopups-template-card__preview-button" data-bellepopups-template-preview-trigger data-bellepopups-template-preview="<?php echo esc_attr( $preview_json ); ?>">
						<?php echo esc_html__( 'Preview', 'bellepopups' ); ?>
					</button>
					<a class="button bellepopups-template-card__button" href="<?php echo esc_url( $use_url ); ?>">
						<?php echo esc_html__( 'Use template', 'bellepopups' ); ?>
					</a>
				</div>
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
			'beauty_gift_card'      => 'shop-gift-cards',
			'limited_beauty_course' => 'courses',
			'new_treatment'         => 'trust',
			'last_appointments'     => 'bookings',
			'bridal_events'         => 'trust',
			'summer_skin'           => 'seasonal',
			'black_friday_beauty'   => 'seasonal',
		);

		return $categories[ $preset_id ] ?? sanitize_key( $preset_id );
	}

	/**
	 * Render a static thumbnail for a preset.
	 *
	 * @param string $preset_id Preset id.
	 */
	private function render_preset_preview( string $preset_id ): void {
		$filename  = $this->preset_service->get_thumbnail_filename( $preset_id );
		$image_url = BELLEPOPUPS_URL . 'assets/images/campaign-presets/' . $filename;
		?>
		<div class="bellepopups-template-preview" aria-hidden="true">
			<img src="<?php echo esc_url( $image_url ); ?>" alt="" width="640" height="395" loading="lazy" decoding="async" />
		</div>
		<?php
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
	 * Render the reusable interactive preview used by template cards.
	 */
	private function render_template_preview(): void {
		?>
		<div class="bellepopups-test-preview bellepopups-template-preview-run" data-bellepopups-template-preview-root hidden>
			<div class="bellepopups-test-preview__overlay bellepopups-template-preview-run__overlay" data-bellepopups-template-preview-overlay hidden></div>
			<section class="bellepopups-test-preview__campaign bellepopups-template-preview-run__campaign" data-bellepopups-template-preview-campaign role="status" aria-live="polite" aria-hidden="true">
				<span class="bellepopups-test-preview__badge bellepopups-template-preview-run__badge"><?php echo esc_html__( 'Template preview', 'bellepopups' ); ?></span>
				<span class="bellepopups-test-preview__image bellepopups-template-preview-run__image" data-bellepopups-template-preview-image hidden></span>
				<span class="bellepopups-test-preview__image-overlay bellepopups-template-preview-run__image-overlay" data-bellepopups-template-preview-image-overlay hidden></span>
				<button type="button" class="bellepopups-test-preview__close bellepopups-template-preview-run__close" data-bellepopups-template-preview-close aria-label="<?php echo esc_attr__( 'Close preview', 'bellepopups' ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
				<div class="bellepopups-test-preview__content bellepopups-template-preview-run__content">
					<p class="bellepopups-test-preview__message bellepopups-template-preview-run__message" data-bellepopups-template-preview-message></p>
					<p class="bellepopups-test-preview__trust bellepopups-template-preview-run__trust" data-bellepopups-template-preview-trust hidden></p>
					<span class="bellepopups-test-preview__button bellepopups-template-preview-run__button" data-bellepopups-template-preview-button hidden></span>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Get preset data for the interactive admin preview.
	 *
	 * @param array<string, mixed> $preset Preset.
	 * @return array<string, mixed>
	 */
	private function get_preview_data( array $preset ): array {
		$data        = isset( $preset['data'] ) && is_array( $preset['data'] ) ? $preset['data'] : array();
		$button_text = trim( $this->get_string_value( $data, 'button_text' ) );
		$message     = trim( $this->get_string_value( $data, 'message' ) );
		$name        = $this->get_string_value( $preset, 'name' );

		return array(
			'title'           => $name,
			'type'            => sanitize_key( $this->get_string_value( $data, 'type', 'modal' ) ),
			'message'         => '' !== $message ? $message : $name,
			'topLabel'        => $this->get_string_value( $data, 'top_label' ),
			'buttonText'      => '' !== $button_text ? $button_text : __( 'Learn more', 'bellepopups' ),
			'hasButton'       => true,
			'trustText'       => $this->get_string_value( $data, 'trust_text' ),
			'bgColor'         => $this->get_string_value( $data, 'bg_color', '#ffffff' ),
			'titleColor'      => $this->get_string_value( $data, 'title_color', $this->get_string_value( $data, 'text_color', '#101010' ) ),
			'textColor'       => $this->get_string_value( $data, 'text_color', '#101010' ),
			'accentColor'     => $this->get_string_value( $data, 'accent_color', '#d0963f' ),
			'buttonTextColor' => $this->get_string_value( $data, 'button_text_color', VisualStyleService::DEFAULT_BUTTON_TEXT_COLOR ),
			'closeColor'      => $this->get_string_value( $data, 'close_color', '#101010' ),
			'cornerStyle'     => sanitize_key( $this->get_string_value( $data, 'corner_style', 'soft' ) ),
			'format'          => sanitize_key( $this->get_string_value( $data, 'campaign_format', 'auto' ) ),
			'buttonRadius'    => sanitize_key( $this->get_string_value( $data, 'button_radius', 'soft' ) ),
			'image'           => array(
				'id'           => 0,
				'url'          => '',
				'alt'          => '',
				'layout'       => sanitize_key( $this->get_string_value( $data, 'image_layout', 'none' ) ),
				'position'     => sanitize_key( $this->get_string_value( $data, 'image_position', 'center' ) ),
				'positionX'    => $this->get_absint_value( $data, 'image_position_x', 50 ),
				'positionY'    => $this->get_absint_value( $data, 'image_position_y', 50 ),
				'overlay'      => $this->get_absint_value( $data, 'image_overlay', 25 ),
				'overlayColor' => $this->get_string_value( $data, 'image_overlay_color', '#101010' ),
			),
		);
	}

	/**
	 * Read a scalar string from preset data.
	 *
	 * @param array<string, mixed> $data Preset data.
	 * @param string               $key Key.
	 * @param string               $default_value Default value.
	 */
	private function get_string_value( array $data, string $key, string $default_value = '' ): string {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? (string) $value : $default_value;
	}

	/**
	 * Read an absolute integer from preset data.
	 *
	 * @param array<string, mixed> $data Preset data.
	 * @param string               $key Key.
	 * @param int                  $default_value Default value.
	 */
	private function get_absint_value( array $data, string $key, int $default_value ): int {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? absint( $value ) : $default_value;
	}
}
