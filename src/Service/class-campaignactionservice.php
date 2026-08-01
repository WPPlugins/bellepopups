<?php
/**
 * Campaign list actions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Repository\CampaignRepository;
use BellePopups\Support\Capabilities;
use BellePopups\Support\Nonce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign action service.
 */
final class CampaignActionService {
	public const ACTION_ACTIVATE = 'activate';
	public const ACTION_PAUSE    = 'pause';
	public const ACTION_TRASH    = 'trash';

	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 * @param CampaignRepository $repository Repository.
	 * @param CampaignStatusService $status_service Status service.
	 */
	private CampaignRepository $repository;

	/**
	 * Campaign status definitions.
	 *
	 * @var CampaignStatusService
	 */
	private CampaignStatusService $status_service;

	/**
	 * Campaign conflict detection.
	 *
	 * @var CampaignConflictService
	 */
	private CampaignConflictService $conflict_service;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository      $repository Campaign repository.
	 * @param CampaignStatusService   $status_service Campaign status service.
	 * @param CampaignConflictService $conflict_service Campaign conflict detection.
	 */
	public function __construct( CampaignRepository $repository, CampaignStatusService $status_service, CampaignConflictService $conflict_service ) {
		$this->repository       = $repository;
		$this->status_service   = $status_service;
		$this->conflict_service = $conflict_service;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'handle_request' ) );
	}

	/**
	 * Handle safe campaign list actions.
	 */
	public function handle_request(): void {
		$action = sanitize_key( (string) filter_input( INPUT_GET, 'bellepopups_action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

		if ( ! is_admin() || '' === $action ) {
			return;
		}

		$page = sanitize_key( (string) filter_input( INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

		if ( 'bellepopups-campaigns' !== $page ) {
			return;
		}

		$campaign_id = absint( filter_input( INPUT_GET, 'campaign_id', FILTER_VALIDATE_INT ) );
		$message     = $this->process( $action, $campaign_id );

		wp_safe_redirect( $this->get_redirect_url( $message ) );
		exit;
	}

	/**
	 * Process an action and return the controlled message key.
	 *
	 * @param string $action Action.
	 * @param int    $campaign_id Campaign id.
	 */
	private function process( string $action, int $campaign_id ): string {
		if ( ! $this->is_allowed_action( $action ) ) {
			return 'error';
		}

		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			return 'denied';
		}

		if ( $campaign_id <= 0 || ! Nonce::verify_request( Nonce::campaign_action( $action, $campaign_id ) ) ) {
			return 'error';
		}

		$campaign = $this->repository->find( $campaign_id );

		if ( ! $campaign ) {
			return 'denied';
		}

		if ( self::ACTION_ACTIVATE === $action ) {
			if ( ! $this->status_service->can_activate( $campaign->get_status() ) ) {
				return 'error';
			}

			if ( $this->conflict_service->find_conflict_for_campaign( $campaign ) ) {
				return 'conflict';
			}

			return $this->repository->update_status( $campaign_id, 'active' ) ? 'activated' : 'error';
		}

		if ( self::ACTION_PAUSE === $action ) {
			if ( ! $this->status_service->can_pause( $campaign->get_status() ) ) {
				return 'error';
			}

			return $this->repository->update_status( $campaign_id, 'paused' ) ? 'paused' : 'error';
		}

		return $this->repository->trash( $campaign_id ) ? 'trashed' : 'error';
	}

	/**
	 * Check if the requested action is supported.
	 *
	 * @param string $action Action.
	 */
	private function is_allowed_action( string $action ): bool {
		return in_array( $action, array( self::ACTION_ACTIVATE, self::ACTION_PAUSE, self::ACTION_TRASH ), true );
	}

	/**
	 * Build a clean redirect URL after processing.
	 *
	 * @param string $message Message.
	 */
	private function get_redirect_url( string $message ): string {
		return admin_url(
			add_query_arg(
				array(
					'page'                => 'bellepopups-campaigns',
					'bellepopups_message' => $message,
				),
				'admin.php'
			)
		);
	}
}
