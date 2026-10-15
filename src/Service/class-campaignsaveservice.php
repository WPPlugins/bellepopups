<?php
/**
 * Campaign save service.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Domain\Campaign;
use BellePopups\Repository\CampaignRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates and persists campaign submissions.
 */
final class CampaignSaveService {
	public const INTENT_FINAL        = 'final';
	public const INTENT_SAVE_DRAFT   = 'save_draft';
	public const INTENT_SAVE_CHANGES = 'save_changes';

	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 * @param CampaignRepository $repository Repository.
	 * @param CampaignValidationService $validation_service Validation service.
	 */
	private CampaignRepository $repository;

	/**
	 * Campaign validation service.
	 *
	 * @var CampaignValidationService
	 */
	private CampaignValidationService $validation_service;

	/**
	 * Campaign conflict detection.
	 *
	 * @var CampaignConflictService
	 */
	private CampaignConflictService $conflict_service;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository        $repository Campaign repository.
	 * @param CampaignValidationService $validation_service Campaign validation service.
	 * @param CampaignConflictService   $conflict_service Campaign conflict detection.
	 */
	public function __construct( CampaignRepository $repository, CampaignValidationService $validation_service, CampaignConflictService $conflict_service ) {
		$this->repository         = $repository;
		$this->validation_service = $validation_service;
		$this->conflict_service   = $conflict_service;
	}

	/**
	 * Validate and save a campaign.
	 *
	 * @param int                  $campaign_id Campaign id.
	 * @param array<string, mixed> $raw_data Raw submitted data.
	 * @param string               $intent Explicit save intent.
	 * @return array{success:bool,campaign_id:int,data:array<string,mixed>,errors:string[]}
	 */
	public function save( int $campaign_id, array $raw_data, string $intent = self::INTENT_FINAL ): array {
		$allowed_intents = array( self::INTENT_FINAL, self::INTENT_SAVE_DRAFT, self::INTENT_SAVE_CHANGES );

		if ( ! in_array( $intent, $allowed_intents, true ) ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => array(),
				'errors'      => array( __( 'The requested save action is not valid.', 'bellepopups' ) ),
			);
		}

		$existing = $campaign_id > 0 ? $this->repository->find( $campaign_id ) : null;

		if ( self::INTENT_SAVE_DRAFT === $intent && $campaign_id > 0 ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => array(),
				'errors'      => array( __( 'This campaign already exists. Save its changes instead.', 'bellepopups' ) ),
			);
		}

		if ( self::INTENT_SAVE_CHANGES === $intent && ! $existing ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => array(),
				'errors'      => array( __( 'The campaign you are trying to update no longer exists.', 'bellepopups' ) ),
			);
		}

		$raw_data = $this->normalize_conditional_payload( $raw_data, $existing );

		if ( self::INTENT_FINAL !== $intent && ! $this->has_complete_global_payload( $raw_data ) ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => array(),
				'errors'      => array( __( 'The campaign data is incomplete. Reload the page and try again.', 'bellepopups' ) ),
			);
		}

		if ( self::INTENT_SAVE_DRAFT === $intent ) {
			$raw_data['status'] = CampaignStatusService::DEFAULT_STATUS;
		} elseif ( self::INTENT_SAVE_CHANGES === $intent && $existing ) {
			$raw_data['status'] = $existing->get_status();
		}

		$is_global_save = self::INTENT_FINAL !== $intent;
		$validated      = $this->validation_service->validate( $raw_data, ! $is_global_save );

		if ( ! empty( $validated['errors'] ) ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => $validated['data'],
				'errors'      => $validated['errors'],
			);
		}

		$is_active            = 'active' === $validated['data']['status'];
		$is_legacy_unchanged  = $existing
			&& 'active' === $existing->get_status()
			&& $this->conflict_service->targeting_matches( $existing, $validated['data'] );
		$conflicting_campaign = $is_active && ! $is_legacy_unchanged
			? $this->conflict_service->find_conflict( $validated['data'], $campaign_id )
			: null;

		if ( $conflicting_campaign ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => $validated['data'],
				'errors'      => array(
					sprintf(
						/* translators: %s: conflicting campaign title. */
						__( 'You already have an active campaign for the same location, device, and period: “%s”. Change these settings or pause the existing campaign.', 'bellepopups' ),
						$conflicting_campaign->get_title()
					),
				),
			);
		}

		$data_to_save = $validated['data'];
		if ( self::INTENT_SAVE_CHANGES === $intent ) {
			unset( $data_to_save['status'] );
		}

		if ( $campaign_id > 0 ) {
			$saved = $this->repository->update( $campaign_id, $data_to_save );
		} else {
			$campaign_id = $this->repository->create( $data_to_save );
			$saved       = $campaign_id > 0;
		}

		if ( ! $saved ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => $validated['data'],
				'errors'      => array( __( 'The campaign could not be saved. Please try again.', 'bellepopups' ) ),
			);
		}

		return array(
			'success'     => true,
			'campaign_id' => $campaign_id,
			'data'        => $validated['data'],
			'errors'      => array(),
		);
	}

	/**
	 * Restore fields omitted by disabled conditional controls.
	 *
	 * Only an explicitly disabled CTA qualifies. Existing campaigns retain their
	 * stored presentation, while new drafts receive the validator defaults.
	 *
	 * @param array<string, mixed> $raw_data Raw submitted data.
	 * @param Campaign|null        $existing Existing campaign, when updating.
	 * @return array<string, mixed>
	 */
	private function normalize_conditional_payload( array $raw_data, ?Campaign $existing ): array {
		if ( ! array_key_exists( 'button_enabled', $raw_data ) || ! is_scalar( $raw_data['button_enabled'] ) ) {
			return $raw_data;
		}

		$enabled_values = array( '1', 'true', 'yes', 'on' );
		$button_enabled = in_array( strtolower( trim( (string) $raw_data['button_enabled'] ) ), $enabled_values, true );

		if ( $button_enabled ) {
			return $raw_data;
		}

		$conditional_defaults = array(
			'button_text'       => $existing ? $existing->get_button_text() : '',
			'button_url'        => $existing ? $existing->get_button_url() : '',
			'button_target'     => $existing ? $existing->get_button_target() : 'same',
			'button_text_color' => $existing ? $existing->get_button_text_color() : VisualStyleService::DEFAULT_BUTTON_TEXT_COLOR,
			'button_radius'     => $existing ? $existing->get_button_radius() : VisualStyleService::DEFAULT_BUTTON_RADIUS,
		);

		foreach ( $conditional_defaults as $field => $value ) {
			if ( ! array_key_exists( $field, $raw_data ) ) {
				$raw_data[ $field ] = $value;
			}
		}

		return $raw_data;
	}

	/**
	 * Confirm that an intermediate request contains the complete editor payload.
	 *
	 * @param array<string, mixed> $raw_data Raw submitted data.
	 */
	private function has_complete_global_payload( array $raw_data ): bool {
		$required_fields = array(
			'title',
			'type',
			'status',
			'message',
			'top_label',
			'highlight_text',
			'highlight_size',
			'highlight_color',
			'highlight_weight',
			'trust_text',
			'button_enabled',
			'button_text',
			'button_url',
			'button_target',
			'display_scope',
			'trigger_type',
			'device_scope',
			'delay_seconds',
			'scroll_percent',
			'frequency_type',
			'frequency_days',
			'bg_color',
			'title_color',
			'text_color',
			'accent_color',
			'button_text_color',
			'close_color',
			'corner_style',
			'campaign_format',
			'button_radius',
			'style_preset',
			'typography_preset',
			'animation',
			'start_date',
			'end_date',
			'image_id',
			'image_layout',
			'image_position_x',
			'image_position_y',
			'image_frame_size',
			'mobile_image_height_custom',
			'mobile_image_position_x_custom',
			'mobile_image_position_y_custom',
			'mobile_image_height',
			'mobile_image_position_x',
			'mobile_image_position_y',
			'image_overlay',
			'image_overlay_color',
		);

		foreach ( $required_fields as $field ) {
			if ( ! array_key_exists( $field, $raw_data ) ) {
				return false;
			}
		}

		return true;
	}
}
