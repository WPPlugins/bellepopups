<?php
/**
 * Campaigns admin list screen.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Domain\Campaign;
use BellePopups\Repository\CampaignRepository;
use BellePopups\Service\CampaignActionService;
use BellePopups\Service\CampaignPresetService;
use BellePopups\Service\CampaignStatusService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\ScheduleService;
use BellePopups\Support\Nonce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaigns page.
 */
final class CampaignsPage {
	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 * @param CampaignRepository $repository Repository.
	 * @param CampaignPresetService $preset_service Preset service.
	 * @param CampaignTypeService $type_service Type service.
	 * @param CampaignStatusService $status_service Status service.
	 * @param DeviceRulesService $device_rules_service Device rules service.
	 * @param ScheduleService $schedule_service Schedule service.
	 * @param CampaignFormPage $form_page Form page.
	 * @param CampaignPresetsPage $presets_page Presets page.
	 */
	private CampaignRepository $repository;

	/**
	 * Campaign preset definitions.
	 *
	 * @var CampaignPresetService
	 */
	private CampaignPresetService $preset_service;

	/**
	 * Campaign type definitions.
	 *
	 * @var CampaignTypeService
	 */
	private CampaignTypeService $type_service;

	/**
	 * Campaign status definitions.
	 *
	 * @var CampaignStatusService
	 */
	private CampaignStatusService $status_service;

	/**
	 * Device rule definitions.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Schedule definitions.
	 *
	 * @var ScheduleService
	 */
	private ScheduleService $schedule_service;

	/**
	 * Campaign form page renderer.
	 *
	 * @var CampaignFormPage
	 */
	private CampaignFormPage $form_page;

	/**
	 * Campaign presets page renderer.
	 *
	 * @var CampaignPresetsPage
	 */
	private CampaignPresetsPage $presets_page;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository    $repository Campaign repository.
	 * @param CampaignPresetService $preset_service Campaign preset service.
	 * @param CampaignTypeService   $type_service Campaign type service.
	 * @param CampaignStatusService $status_service Campaign status service.
	 * @param DeviceRulesService    $device_rules_service Device rules service.
	 * @param ScheduleService       $schedule_service Schedule service.
	 * @param CampaignFormPage      $form_page Campaign form page.
	 * @param CampaignPresetsPage   $presets_page Campaign presets page.
	 */
	public function __construct( CampaignRepository $repository, CampaignPresetService $preset_service, CampaignTypeService $type_service, CampaignStatusService $status_service, DeviceRulesService $device_rules_service, ScheduleService $schedule_service, CampaignFormPage $form_page, CampaignPresetsPage $presets_page ) {
		$this->repository           = $repository;
		$this->preset_service       = $preset_service;
		$this->type_service         = $type_service;
		$this->status_service       = $status_service;
		$this->device_rules_service = $device_rules_service;
		$this->schedule_service     = $schedule_service;
		$this->form_page            = $form_page;
		$this->presets_page         = $presets_page;
	}

	/**
	 * Render the campaigns screen.
	 */
	public function render(): void {
		$action      = sanitize_key( (string) filter_input( INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );
		$campaign_id = absint( filter_input( INPUT_GET, 'campaign_id', FILTER_VALIDATE_INT ) );
		$view        = sanitize_key( (string) filter_input( INPUT_GET, 'view', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

		if ( 'presets' === $view ) {
			$this->render_presets();
			return;
		}

		if ( 'new' === $action || 'edit' === $action ) {
			$this->form_page->render( $campaign_id );
			return;
		}

		$this->render_list();
	}

	/**
	 * Render the presets screen from the dedicated submenu or legacy URL.
	 */
	public function render_presets(): void {
		$this->presets_page->render();
	}

	/**
	 * Render the custom campaign list.
	 */
	private function render_list(): void {
		$campaigns   = $this->repository->all();
		$counts      = $this->repository->get_status_counts();
		$new_url     = admin_url( 'admin.php?page=bellepopups-campaigns&action=new' );
		$presets_url = admin_url( 'admin.php?page=bellepopups-campaigns&view=presets' );
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--campaigns">
			<h1 class="screen-reader-text"><?php echo esc_html__( 'Visual campaigns', 'bellepopups' ); ?></h1>

			<div class="bellepopups-page-header">
				<div>
					<div class="bellepopups-page-header__title" role="heading" aria-level="2">
						<span class="bellepopups-page-header__title-strong"><?php echo esc_html__( 'Visual campaigns', 'bellepopups' ); ?></span>
						<span class="bellepopups-page-header__title-light"><?php echo esc_html__( 'for bookings and promotions.', 'bellepopups' ); ?></span>
					</div>
					<p><?php echo esc_html__( 'Create, review, and publish popups, banners, and notices from one panel.', 'bellepopups' ); ?></p>
				</div>

				<div class="bellepopups-header-actions">
					<a class="button button-primary bellepopups-button-primary" href="<?php echo esc_url( $new_url ); ?>">
						<?php echo esc_html__( 'Create campaign', 'bellepopups' ); ?>
					</a>
					<a class="button bellepopups-button-secondary" href="<?php echo esc_url( $presets_url ); ?>">
						<?php echo esc_html__( 'Create from template', 'bellepopups' ); ?>
					</a>
				</div>
			</div>

			<?php $this->render_action_notice(); ?>

			<?php if ( empty( $campaigns ) ) : ?>
				<section class="bellepopups-empty" aria-labelledby="bellepopups-empty-title">
					<h2 id="bellepopups-empty-title">
						<?php echo esc_html__( 'You have not created any campaigns yet', 'bellepopups' ); ?>
					</h2>
					<p>
						<?php echo esc_html__( 'Start from scratch or use a template.', 'bellepopups' ); ?>
					</p>
					<a class="button button-primary bellepopups-button-primary" href="<?php echo esc_url( $new_url ); ?>">
						<?php echo esc_html__( 'Create campaign', 'bellepopups' ); ?>
					</a>
					<a class="button bellepopups-button-secondary" href="<?php echo esc_url( $presets_url ); ?>">
						<?php echo esc_html__( 'Create from template', 'bellepopups' ); ?>
					</a>
				</section>
			<?php else : ?>
				<section class="bellepopups-list-summary" aria-label="<?php echo esc_attr__( 'Campaign summary', 'bellepopups' ); ?>">
					<div>
						<strong><?php echo esc_html( (string) $counts['total'] ); ?></strong>
						<span><?php echo esc_html__( 'Total', 'bellepopups' ); ?></span>
					</div>
					<div>
						<strong><?php echo esc_html( (string) $counts['active'] ); ?></strong>
						<span><?php echo esc_html__( 'Active', 'bellepopups' ); ?></span>
					</div>
					<div>
						<strong><?php echo esc_html( (string) $counts['paused'] ); ?></strong>
						<span><?php echo esc_html__( 'Paused', 'bellepopups' ); ?></span>
					</div>
					<div>
						<strong><?php echo esc_html( (string) $counts['draft'] ); ?></strong>
						<span><?php echo esc_html__( 'Draft', 'bellepopups' ); ?></span>
					</div>
				</section>

				<div class="bellepopups-table-wrap">
					<table class="widefat striped bellepopups-table">
						<thead>
							<tr>
								<th scope="col"><?php echo esc_html__( 'View', 'bellepopups' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Name', 'bellepopups' ); ?></th>
								<th scope="col" colspan="2"><?php echo esc_html__( 'Summary', 'bellepopups' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Last update', 'bellepopups' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Actions', 'bellepopups' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $campaigns as $campaign ) : ?>
								<?php $this->render_card( $campaign ); ?>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php $this->render_list_preview(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render one campaign card.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function render_card( Campaign $campaign ): void {
		$edit_url      = $this->get_edit_url( $campaign );
		$type          = $campaign->get_type();
		$type_label    = $this->type_service->get_label( $type );
		$status        = $campaign->get_status();
		$status_label  = $this->status_service->get_label( $status );
		$status_action = $this->get_status_action( $campaign );
		$schedule_note = $this->get_schedule_note( $campaign );
		$preview_json  = wp_json_encode( $this->get_preview_data( $campaign ) );
		$preview_json  = is_string( $preview_json ) ? $preview_json : '{}';
		?>
		<tr class="bellepopups-campaign-card-row bellepopups-campaign-card-row--<?php echo esc_attr( $status ); ?>">
			<td class="bellepopups-campaign-cell bellepopups-campaign-cell--preview">
				<?php $this->render_type_preview( $campaign, $type_label ); ?>
			</td>
			<td class="bellepopups-campaign-cell bellepopups-campaign-cell--identity">
				<div class="bellepopups-campaign-card__title-row">
					<strong><?php echo esc_html( $campaign->get_title() ); ?></strong>
					<span class="bellepopups-status-pill bellepopups-status-pill--<?php echo esc_attr( $status ); ?>">
						<?php echo esc_html( $status_label ); ?>
					</span>
				</div>
				<p class="bellepopups-campaign-card__summary">
					<?php
					printf(
						/* translators: 1: campaign type label, 2: display scope label. */
						esc_html__( 'Type: %1$s · Location: %2$s.', 'bellepopups' ),
						esc_html( $type_label ),
						esc_html( $this->get_display_scope_label( $campaign ) )
					);
					?>
				</p>
			</td>
			<td class="bellepopups-campaign-cell bellepopups-campaign-cell--details" colspan="2">
				<div class="bellepopups-campaign-card__meta-grid">
					<?php $this->render_card_meta_item( __( 'Type', 'bellepopups' ), $type_label ); ?>
					<?php $this->render_card_meta_item( __( 'Where', 'bellepopups' ), $this->get_display_scope_label( $campaign ) ); ?>
					<?php $this->render_card_meta_item( __( 'Device', 'bellepopups' ), $this->device_rules_service->get_short_label( $campaign->get_device_scope() ) ); ?>
					<?php $this->render_card_meta_item( __( 'Appearance timing', 'bellepopups' ), $this->get_trigger_label( $campaign ) ); ?>
					<?php $this->render_card_meta_item( __( 'Frequency', 'bellepopups' ), $this->get_frequency_label( $campaign ) ); ?>
					<?php $this->render_card_meta_item( __( 'Schedule', 'bellepopups' ), '' !== $schedule_note ? $schedule_note : __( 'No schedule', 'bellepopups' ) ); ?>
				</div>
			</td>
			<td class="bellepopups-campaign-cell bellepopups-campaign-cell--updated">
				<span class="bellepopups-campaign-card__meta-label"><?php echo esc_html__( 'Updated', 'bellepopups' ); ?></span>
				<span><?php echo esc_html( $campaign->get_modified_date() ); ?></span>
			</td>
			<td class="bellepopups-campaign-cell bellepopups-campaign-cell--actions">
				<div class="bellepopups-row-actions" aria-label="<?php echo esc_attr__( 'Campaign actions', 'bellepopups' ); ?>">
					<button type="button" class="button-link bellepopups-row-actions__preview" data-bellepopups-list-preview-trigger data-bellepopups-list-preview="<?php echo esc_attr( $preview_json ); ?>" data-bellepopups-frontend-preview-url="<?php echo esc_url( \BellePopups\Frontend\PreviewController::get_preview_url( $campaign->get_id() ) ); ?>">
						<?php echo esc_html__( 'Preview', 'bellepopups' ); ?>
					</button>

					<a href="<?php echo esc_url( $edit_url ); ?>">
						<?php echo esc_html__( 'Edit', 'bellepopups' ); ?>
					</a>

					<?php if ( null !== $status_action ) : ?>
						<a class="bellepopups-row-actions__status bellepopups-row-actions__status--<?php echo esc_attr( $status_action['action'] ); ?>" href="<?php echo esc_url( $status_action['url'] ); ?>" data-bellepopups-campaign-action>
							<?php echo esc_html( $status_action['label'] ); ?>
						</a>
					<?php endif; ?>

					<a class="bellepopups-row-actions__trash" href="<?php echo esc_url( $this->get_action_url( $campaign, CampaignActionService::ACTION_TRASH ) ); ?>" onclick="<?php echo esc_attr( sprintf( "return confirm('%s');", esc_js( __( 'Are you sure you want to move this campaign to the trash?', 'bellepopups' ) ) ) ); ?>">
						<?php echo esc_html__( 'Move to trash', 'bellepopups' ); ?>
					</a>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render one labeled metadata item inside a campaign card.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private function render_card_meta_item( string $label, string $value ): void {
		?>
		<div class="bellepopups-campaign-card__meta-item">
			<span><?php echo esc_html( $label ); ?></span>
			<strong><?php echo esc_html( $value ); ?></strong>
		</div>
		<?php
	}

	/**
	 * Get the single state action for one campaign card.
	 *
	 * @param Campaign $campaign Campaign.
	 *
	 * @return array{action:string,label:string,url:string}|null
	 */
	private function get_status_action( Campaign $campaign ): ?array {
		$status = $campaign->get_status();

		if ( $this->status_service->can_pause( $status ) ) {
			return array(
				'action' => CampaignActionService::ACTION_PAUSE,
				'label'  => __( 'Pause', 'bellepopups' ),
				'url'    => $this->get_action_url( $campaign, CampaignActionService::ACTION_PAUSE ),
			);
		}

		if ( $this->status_service->can_activate( $status ) ) {
			return array(
				'action' => CampaignActionService::ACTION_ACTIVATE,
				'label'  => __( 'Activate', 'bellepopups' ),
				'url'    => $this->get_action_url( $campaign, CampaignActionService::ACTION_ACTIVATE ),
			);
		}

		return null;
	}

	/**
	 * Render a visual identifier for the campaign type.
	 *
	 * @param Campaign $campaign   Campaign.
	 * @param string   $type_label Type label.
	 */
	private function render_type_preview( Campaign $campaign, string $type_label ): void {
		$type          = sanitize_key( $campaign->get_type() );
		$type_class    = sanitize_html_class( str_replace( '_', '-', $type ) );
		$format        = sanitize_key( $campaign->get_campaign_format() );
		$image_layout  = $this->get_supported_card_image_layout( $campaign );
		$image_url     = 'none' !== $image_layout ? $this->get_campaign_preview_image_url( $campaign, 'medium' ) : '';
		$image_layout  = '' !== $image_url ? $image_layout : 'none';
		$has_image     = '' !== $image_url;
		$thumbnail_url = BELLEPOPUPS_URL . 'assets/images/campaign-presets/' . $this->preset_service->get_type_thumbnail_filename( $type );
		$position_x    = $this->get_card_image_position_class( $campaign->get_image_position_x(), 'x' );
		$position_y    = $this->get_card_image_position_class( $campaign->get_image_position_y(), 'y' );
		$photo_alt     = $has_image && $campaign->get_image_id() > 0 ? get_post_meta( $campaign->get_image_id(), '_wp_attachment_image_alt', true ) : '';
		$photo_alt     = is_string( $photo_alt ) ? $photo_alt : '';
		$classes       = array(
			'bellepopups-campaign-type-preview',
			'bellepopups-campaign-type-preview--' . $type_class,
			'bellepopups-campaign-type-preview--format-' . sanitize_html_class( $format ),
			'bellepopups-campaign-type-preview--image-' . sanitize_html_class( $image_layout ),
			'bellepopups-campaign-type-preview--photo-x-' . $position_x,
			'bellepopups-campaign-type-preview--photo-y-' . $position_y,
		);

		if ( $has_image ) {
			$classes[] = 'bellepopups-campaign-type-preview--has-image';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" aria-label="<?php echo esc_attr( $type_label ); ?>" data-bellepopups-card-thumbnail>
			<div class="bellepopups-campaign-type-preview__frame" aria-hidden="true">
				<img class="bellepopups-campaign-type-preview__base" src="<?php echo esc_url( $thumbnail_url ); ?>" alt="" loading="lazy" decoding="async" data-bellepopups-card-thumbnail-base />
				<?php if ( $has_image ) : ?>
					<span class="bellepopups-campaign-type-preview__photo" data-bellepopups-card-thumbnail-photo>
						<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $photo_alt ); ?>" loading="lazy" decoding="async" />
					</span>
				<?php endif; ?>
			</div>
			<strong><?php echo esc_html( $type_label ); ?></strong>
		</div>
		<?php
	}

	/**
	 * Get a supported image layout for campaign-list thumbnails.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_supported_card_image_layout( Campaign $campaign ): string {
		$layout = sanitize_key( $campaign->get_image_layout() );
		$type   = sanitize_key( $campaign->get_type() );

		if ( 'none' === $layout ) {
			return 'none';
		}

		$layouts_by_type = array(
			'modal'           => array( 'background', 'top', 'side' ),
			'floating_banner' => array( 'background', 'top', 'side' ),
			'slide_in'        => array( 'background', 'top', 'side' ),
			'top_bar'         => array( 'background' ),
			'bottom_bar'      => array( 'background' ),
			'compact_notice'  => array( 'background' ),
		);

		$allowed_layouts = $layouts_by_type[ $type ] ?? array( 'background' );

		return in_array( $layout, $allowed_layouts, true ) ? $layout : 'none';
	}

	/**
	 * Convert a saved image position into a stable CSS bucket class.
	 *
	 * @param int    $position Position percentage.
	 * @param string $axis     Axis.
	 */
	private function get_card_image_position_class( int $position, string $axis ): string {
		if ( $position <= 33 ) {
			return 'x' === $axis ? 'left' : 'top';
		}

		if ( $position >= 67 ) {
			return 'x' === $axis ? 'right' : 'bottom';
		}

		return 'center';
	}

	/**
	 * Render the reusable campaign preview used by the list actions.
	 */
	private function render_list_preview(): void {
		?>
		<div class="bellepopups-test-preview bellepopups-list-preview" data-bellepopups-list-preview-root hidden>
			<div class="bellepopups-test-preview__overlay bellepopups-list-preview__overlay" data-bellepopups-list-preview-overlay hidden></div>
			<section class="bellepopups-test-preview__campaign bellepopups-list-preview__campaign" data-bellepopups-list-preview-campaign role="status" aria-live="polite" aria-hidden="true">
				<span class="bellepopups-test-preview__badge bellepopups-list-preview__badge"><?php echo esc_html__( 'Preview', 'bellepopups' ); ?></span>
				<span class="bellepopups-test-preview__image bellepopups-list-preview__image" data-bellepopups-list-preview-image hidden></span>
				<span class="bellepopups-test-preview__image-overlay bellepopups-list-preview__image-overlay" data-bellepopups-list-preview-image-overlay hidden></span>
				<div class="bellepopups-test-preview__content bellepopups-list-preview__content">
					<p class="bellepopups-test-preview__message bellepopups-list-preview__message" data-bellepopups-list-preview-message></p>
					<p class="bellepopups-test-preview__trust bellepopups-list-preview__trust" data-bellepopups-list-preview-trust hidden></p>
					<span class="bellepopups-test-preview__button bellepopups-list-preview__button" data-bellepopups-list-preview-button hidden></span>
					<button type="button" class="bellepopups-test-preview__close bellepopups-list-preview__close" data-bellepopups-list-preview-close aria-label="<?php echo esc_attr__( 'Close preview', 'bellepopups' ); ?>">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Get saved campaign data for the admin list preview.
	 *
	 * @param Campaign $campaign Campaign.
	 * @return array<string, mixed>
	 */
	private function get_preview_data( Campaign $campaign ): array {
		$image_id  = $campaign->get_image_id();
		$image_url = $this->get_campaign_preview_image_url( $campaign, 'large' );
		$image_alt = $image_id > 0 ? get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';

		return array(
			'id'              => $campaign->get_id(),
			'title'           => $campaign->get_title(),
			'type'            => $campaign->get_type(),
			'typeLabel'       => $this->type_service->get_label( $campaign->get_type() ),
			'status'          => $campaign->get_status(),
			'statusLabel'     => $this->status_service->get_label( $campaign->get_status() ),
			'message'         => '' !== trim( $campaign->get_message() ) ? $campaign->get_message() : __( 'This campaign does not have a main message yet.', 'bellepopups' ),
			'topLabel'        => $campaign->get_top_label(),
			'buttonText'      => $campaign->get_button_text(),
			'hasButton'       => $campaign->is_button_enabled() && ( '' !== trim( $campaign->get_button_text() ) || '' !== trim( $campaign->get_button_url() ) ),
			'trustText'       => $campaign->get_trust_text(),
			'bgColor'         => $campaign->get_bg_color(),
			'textColor'       => $campaign->get_text_color(),
			'accentColor'     => $campaign->get_accent_color(),
			'buttonTextColor' => $campaign->get_button_text_color(),
			'closeColor'      => $campaign->get_close_color(),
			'cornerStyle'     => $campaign->get_corner_style(),
			'format'          => $campaign->get_campaign_format(),
			'buttonRadius'    => $campaign->get_button_radius(),
			'image'           => array(
				'id'           => $image_id,
				'url'          => $image_url ? esc_url_raw( $image_url ) : '',
				'alt'          => is_string( $image_alt ) ? $image_alt : '',
				'layout'       => $campaign->get_image_layout(),
				'position'     => $campaign->get_image_position(),
				'positionX'    => $campaign->get_image_position_x(),
				'positionY'    => $campaign->get_image_position_y(),
				'overlay'      => $campaign->get_image_overlay(),
				'overlayColor' => $campaign->get_image_overlay_color(),
			),
		);
	}

	/**
	 * Get the image used by campaign list thumbnails and list previews.
	 *
	 * Real campaigns use their own uploaded image. Review/example campaigns use
	 * the bundled beauty cover so their thumbnail and modal preview stay coherent.
	 *
	 * @param Campaign $campaign Campaign.
	 * @param string   $size Image size.
	 */
	private function get_campaign_preview_image_url( Campaign $campaign, string $size ): string {
		if ( 'none' === sanitize_key( $campaign->get_image_layout() ) ) {
			return '';
		}

		if ( $this->uses_cover_reference( $campaign ) ) {
			return BELLEPOPUPS_URL . 'assets/images/bellepopups-welcome-beauty.jpg';
		}

		$image_id = $campaign->get_image_id();

		if ( $image_id <= 0 ) {
			return '';
		}

		$image_url = wp_get_attachment_image_url( $image_id, $size );

		return is_string( $image_url ) ? $image_url : '';
	}

	/**
	 * Whether the campaign is one of the local review examples.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function uses_cover_reference( Campaign $campaign ): bool {
		return 0 === strpos( $campaign->get_title(), 'BellePopups Review' );
	}

	/**
	 * Get a compact display scope label for the campaign card.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_display_scope_label( Campaign $campaign ): string {
		$scope      = sanitize_key( $campaign->get_display_scope() );
		$page_count = count( $campaign->get_page_ids() );

		if ( 'front_page' === $scope ) {
			return __( 'Homepage', 'bellepopups' );
		}

		if ( 'specific_pages' === $scope ) {
			return $page_count > 0
				? sprintf(
					/* translators: %d: number of selected locations. */
					_n( '%d location', '%d locations', $page_count, 'bellepopups' ),
					$page_count
				)
				: __( 'Specific locations', 'bellepopups' );
		}

		return __( 'Whole website', 'bellepopups' );
	}

	/**
	 * Get a compact trigger label for the campaign card.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_trigger_label( Campaign $campaign ): string {
		$trigger = sanitize_key( $campaign->get_trigger_type() );

		if ( 'after_delay' === $trigger ) {
			return sprintf(
				/* translators: %d: delay seconds. */
				__( 'After %d s', 'bellepopups' ),
				$campaign->get_delay_seconds()
			);
		}

		if ( 'on_scroll' === $trigger ) {
			return sprintf(
				/* translators: %d: scroll percentage. */
				__( 'At %d%% scroll', 'bellepopups' ),
				$campaign->get_scroll_percent()
			);
		}

		return __( 'On load', 'bellepopups' );
	}

	/**
	 * Get a compact frequency label for the campaign card.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_frequency_label( Campaign $campaign ): string {
		$frequency = sanitize_key( $campaign->get_frequency_type() );

		if ( 'session' === $frequency ) {
			return __( 'Once per session', 'bellepopups' );
		}

		if ( 'days' === $frequency ) {
			return sprintf(
				/* translators: %d: frequency days. */
				_n( '%d day', '%d days', $campaign->get_frequency_days(), 'bellepopups' ),
				$campaign->get_frequency_days()
			);
		}

		return __( 'Always', 'bellepopups' );
	}

	/**
	 * Build a compact schedule note for the admin list.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_schedule_note( Campaign $campaign ): string {
		$start_date = $campaign->get_start_date();
		$end_date   = $campaign->get_end_date();

		if ( '' === $start_date && '' === $end_date ) {
			return '';
		}

		$today = $this->schedule_service->get_today();

		if ( '' !== $start_date && $start_date > $today ) {
			return sprintf(
				/* translators: %s: campaign start date. */
				__( 'Scheduled from %s', 'bellepopups' ),
				$this->format_schedule_date( $start_date )
			);
		}

		if ( '' !== $end_date && $end_date < $today ) {
			return __( 'Schedule ended', 'bellepopups' );
		}

		if ( '' !== $end_date ) {
			return sprintf(
				/* translators: %s: campaign end date. */
				__( 'Ends on %s', 'bellepopups' ),
				$this->format_schedule_date( $end_date )
			);
		}

		return sprintf(
			/* translators: %s: campaign start date. */
			__( 'From %s', 'bellepopups' ),
			$this->format_schedule_date( $start_date )
		);
	}

	/**
	 * Format a schedule date for admin display.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 */
	private function format_schedule_date( string $date ): string {
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches ) ) {
			return $date;
		}

		if ( ! checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ) {
			return '';
		}

		$format  = get_option( 'date_format' );
		$display = wp_date(
			is_string( $format ) && '' !== $format ? $format : 'F j, Y',
			(int) gmmktime( 12, 0, 0, (int) $matches[2], (int) $matches[3], (int) $matches[1] )
		);

		return is_string( $display ) ? $display : $date;
	}

	/**
	 * Render a controlled action notice.
	 */
	private function render_action_notice(): void {
		$message_key = sanitize_key( (string) filter_input( INPUT_GET, 'bellepopups_message', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );
		$messages    = array(
			'activated' => array(
				'type' => 'success',
				'text' => __( 'Campaign activated successfully.', 'bellepopups' ),
			),
			'paused'    => array(
				'type' => 'success',
				'text' => __( 'Campaign paused successfully.', 'bellepopups' ),
			),
			'trashed'   => array(
				'type' => 'success',
				'text' => __( 'Campaign moved to trash.', 'bellepopups' ),
			),
			'error'     => array(
				'type' => 'error',
				'text' => __( 'The action could not be completed.', 'bellepopups' ),
			),
			'denied'    => array(
				'type' => 'error',
				'text' => __( 'The campaign does not exist or you do not have permission to modify it.', 'bellepopups' ),
			),
			'conflict'  => array(
				'type' => 'error',
				'text' => __( 'You already have an active campaign for the same location, device, and period. Change these settings or pause the existing campaign before activating this one.', 'bellepopups' ),
			),
		);

		if ( ! isset( $messages[ $message_key ] ) ) {
			return;
		}

		$message = $messages[ $message_key ];
		?>
		<div class="notice notice-<?php echo esc_attr( $message['type'] ); ?> bellepopups-notice">
			<p><?php echo esc_html( $message['text'] ); ?></p>
		</div>
		<?php
	}

	/**
	 * Build the edit URL for one campaign.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function get_edit_url( Campaign $campaign ): string {
		return admin_url(
			add_query_arg(
				array(
					'page'        => 'bellepopups-campaigns',
					'action'      => 'edit',
					'campaign_id' => $campaign->get_id(),
				),
				'admin.php'
			)
		);
	}

	/**
	 * Build a nonce-protected list action URL.
	 *
	 * @param Campaign $campaign Campaign.
	 * @param string   $action Action.
	 */
	private function get_action_url( Campaign $campaign, string $action ): string {
		$campaign_id = $campaign->get_id();
		$url         = admin_url(
			add_query_arg(
				array(
					'page'               => 'bellepopups-campaigns',
					'bellepopups_action' => $action,
					'campaign_id'        => $campaign_id,
				),
				'admin.php'
			)
		);

		return wp_nonce_url( $url, Nonce::campaign_action( $action, $campaign_id ) );
	}
}
