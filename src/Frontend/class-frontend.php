<?php
/**
 * Frontend coordinator.
 *
 * @package BellePopups
 */

namespace BellePopups\Frontend;

use BellePopups\Domain\Campaign;
use BellePopups\Repository\CampaignRepository;
use BellePopups\Service\DisplayRulesService;
use BellePopups\Service\ScheduleService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend.
 */
final class Frontend {
	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 * @param CampaignRepository $repository Repository.
	 * @param Assets $assets Assets.
	 * @param CampaignRenderer $renderer Renderer.
	 * @param DisplayRulesService $display_rules_service Display rules service.
	 * @param ScheduleService $schedule_service Schedule service.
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
	 * Display rule definitions.
	 *
	 * @var DisplayRulesService
	 */
	private DisplayRulesService $display_rules_service;

	/**
	 * Schedule definitions.
	 *
	 * @var ScheduleService
	 */
	private ScheduleService $schedule_service;

	/**
	 * Campaigns selected for the current frontend request.
	 *
	 * @var Campaign[]
	 */
	private array $campaigns = array();

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository  $repository Campaign repository.
	 * @param Assets              $assets Frontend assets.
	 * @param CampaignRenderer    $renderer Campaign renderer.
	 * @param DisplayRulesService $display_rules_service Display rules service.
	 * @param ScheduleService     $schedule_service Schedule service.
	 */
	public function __construct( CampaignRepository $repository, Assets $assets, CampaignRenderer $renderer, DisplayRulesService $display_rules_service, ScheduleService $schedule_service ) {
		$this->repository            = $repository;
		$this->assets                = $assets;
		$this->renderer              = $renderer;
		$this->display_rules_service = $display_rules_service;
		$this->schedule_service      = $schedule_service;
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp', array( $this, 'prepare_campaigns' ) );
	}

	/**
	 * Load campaigns and register frontend hooks only when needed.
	 */
	public function prepare_campaigns(): void {
		if ( PreviewController::is_preview_request() ) {
			return;
		}

		if ( $this->display_rules_service->should_skip_frontend_request() ) {
			return;
		}

		$candidates = $this->repository->active_for_frontend();

		$this->campaigns = array_values(
			array_filter(
				$candidates,
				array( $this, 'campaign_applies_to_current_request' )
			)
		);

		if ( empty( $this->campaigns ) ) {
			return;
		}

		$this->assets->register_hooks();
		$this->renderer->set_campaigns( $this->campaigns );
		$this->renderer->register_hooks();
	}

	/**
	 * Check all frontend visibility rules for one campaign.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	private function campaign_applies_to_current_request( Campaign $campaign ): bool {
		return $this->schedule_service->campaign_is_in_schedule( $campaign )
			&& $this->display_rules_service->campaign_applies_to_current_request( $campaign );
	}
}
