<?php
/**
 * Campaign save service.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Repository\CampaignRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates and persists campaign submissions.
 */
final class CampaignSaveService {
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
	 * @return array{success:bool,campaign_id:int,data:array<string,mixed>,errors:string[]}
	 */
	public function save( int $campaign_id, array $raw_data ): array {
		$validated = $this->validation_service->validate( $raw_data );

		if ( ! empty( $validated['errors'] ) ) {
			return array(
				'success'     => false,
				'campaign_id' => $campaign_id,
				'data'        => $validated['data'],
				'errors'      => $validated['errors'],
			);
		}

		$existing             = $campaign_id > 0 ? $this->repository->find( $campaign_id ) : null;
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

		if ( $campaign_id > 0 ) {
			$saved = $this->repository->update( $campaign_id, $validated['data'] );
		} else {
			$campaign_id = $this->repository->create( $validated['data'] );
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
}
