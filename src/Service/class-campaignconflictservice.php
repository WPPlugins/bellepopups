<?php
/**
 * Campaign targeting conflict detection.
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
 * Prevents active campaigns from targeting the same visitor at the same time.
 */
final class CampaignConflictService {
	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 */
	private CampaignRepository $repository;

	/**
	 * Display rules.
	 *
	 * @var DisplayRulesService
	 */
	private DisplayRulesService $display_rules_service;

	/**
	 * Device rules.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Schedule rules.
	 *
	 * @var ScheduleService
	 */
	private ScheduleService $schedule_service;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository  $repository Campaign repository.
	 * @param DisplayRulesService $display_rules_service Display rules.
	 * @param DeviceRulesService  $device_rules_service Device rules.
	 * @param ScheduleService     $schedule_service Schedule rules.
	 */
	public function __construct( CampaignRepository $repository, DisplayRulesService $display_rules_service, DeviceRulesService $device_rules_service, ScheduleService $schedule_service ) {
		$this->repository            = $repository;
		$this->display_rules_service = $display_rules_service;
		$this->device_rules_service  = $device_rules_service;
		$this->schedule_service      = $schedule_service;
	}

	/**
	 * Find an active campaign whose targeting overlaps submitted data.
	 *
	 * @param array<string, mixed> $data Campaign data.
	 * @param int                  $excluded_campaign_id Campaign being edited.
	 */
	public function find_conflict( array $data, int $excluded_campaign_id = 0 ): ?Campaign {
		foreach ( $this->repository->active() as $campaign ) {
			if ( $campaign->get_id() === $excluded_campaign_id ) {
				continue;
			}

			if ( $this->targeting_overlaps( $data, $this->get_campaign_targeting( $campaign ) ) ) {
				return $campaign;
			}
		}

		return null;
	}

	/**
	 * Find a conflict for an existing campaign being activated.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	public function find_conflict_for_campaign( Campaign $campaign ): ?Campaign {
		return $this->find_conflict( $this->get_campaign_targeting( $campaign ), $campaign->get_id() );
	}

	/**
	 * Determine whether submitted targeting is unchanged.
	 *
	 * @param Campaign             $campaign Existing campaign.
	 * @param array<string, mixed> $data Submitted data.
	 */
	public function targeting_matches( Campaign $campaign, array $data ): bool {
		return $this->normalize_targeting( $this->get_campaign_targeting( $campaign ) ) === $this->normalize_targeting( $data );
	}

	/**
	 * Determine whether two targeting definitions can reach the same visitor.
	 *
	 * @param array<string, mixed> $first First targeting definition.
	 * @param array<string, mixed> $second Second targeting definition.
	 */
	public function targeting_overlaps( array $first, array $second ): bool {
		if ( 'on_click' === ( $first['trigger_type'] ?? '' ) || 'on_click' === ( $second['trigger_type'] ?? '' ) ) {
			return false;
		}
		$first  = $this->normalize_targeting( $first );
		$second = $this->normalize_targeting( $second );

		return $this->dates_overlap( $first, $second )
			&& $this->devices_overlap( $first['device_scope'], $second['device_scope'] )
			&& $this->locations_overlap( $first['display_scope'], $first['page_ids'], $second['display_scope'], $second['page_ids'] );
	}

	/**
	 * Normalize targeting data for deterministic comparisons.
	 *
	 * @param array<string, mixed> $data Targeting data.
	 * @return array{display_scope:string,page_ids:int[],start_date:string,end_date:string,device_scope:string}
	 */
	private function normalize_targeting( array $data ): array {
		$scope    = $this->display_rules_service->normalize_scope( $data['display_scope'] ?? DisplayRulesService::DEFAULT_SCOPE );
		$page_ids = $this->display_rules_service->sanitize_page_ids( $data['page_ids'] ?? array() );

		if ( ! in_array( $scope, array( 'specific_pages', 'except_pages' ), true ) ) {
			$page_ids = array();
		}

		sort( $page_ids, SORT_NUMERIC );

		return array(
			'manual' => 'on_click' === ( $data['trigger_type'] ?? '' ),
			'display_scope' => $scope,
			'page_ids'      => $page_ids,
			'start_date'    => $this->schedule_service->normalize_date( $data['start_date'] ?? '' ),
			'end_date'      => $this->schedule_service->normalize_date( $data['end_date'] ?? '' ),
			'device_scope'  => $this->device_rules_service->normalize_scope( $data['device_scope'] ?? DeviceRulesService::DEFAULT_SCOPE ),
		);
	}

	/**
	 * Convert a campaign into targeting data.
	 *
	 * @param Campaign $campaign Campaign.
	 * @return array<string, mixed>
	 */
	private function get_campaign_targeting( Campaign $campaign ): array {
		return array(
			'trigger_type' => $campaign->get_trigger_type(),
			'display_scope' => $campaign->get_display_scope(),
			'page_ids'      => $campaign->get_page_ids(),
			'start_date'    => $campaign->get_start_date(),
			'end_date'      => $campaign->get_end_date(),
			'device_scope'  => $campaign->get_device_scope(),
		);
	}

	/**
	 * Determine whether two inclusive date ranges overlap.
	 *
	 * @param array{start_date:string,end_date:string} $first First range.
	 * @param array{start_date:string,end_date:string} $second Second range.
	 */
	private function dates_overlap( array $first, array $second ): bool {
		if ( '' !== $first['end_date'] && '' !== $second['start_date'] && $first['end_date'] < $second['start_date'] ) {
			return false;
		}

		if ( '' !== $second['end_date'] && '' !== $first['start_date'] && $second['end_date'] < $first['start_date'] ) {
			return false;
		}

		return true;
	}

	/**
	 * Determine whether two device audiences overlap.
	 *
	 * @param string $first First device scope.
	 * @param string $second Second device scope.
	 */
	private function devices_overlap( string $first, string $second ): bool {
		return DeviceRulesService::DEFAULT_SCOPE === $first
			|| DeviceRulesService::DEFAULT_SCOPE === $second
			|| $first === $second;
	}

	/**
	 * Determine whether two location rules overlap.
	 *
	 * @param string $first_scope First display scope.
	 * @param int[]  $first_ids First location ids.
	 * @param string $second_scope Second display scope.
	 * @param int[]  $second_ids Second location ids.
	 */
	private function locations_overlap( string $first_scope, array $first_ids, string $second_scope, array $second_ids ): bool {
		if ( DisplayRulesService::DEFAULT_SCOPE === $first_scope || DisplayRulesService::DEFAULT_SCOPE === $second_scope ) {
			return true;
		}

		if ( 'front_page' === $first_scope ) {
			return $this->front_page_overlaps( $second_scope, $second_ids );
		}

		if ( 'front_page' === $second_scope ) {
			return $this->front_page_overlaps( $first_scope, $first_ids );
		}

		if ( 'except_pages' === $first_scope && 'specific_pages' === $second_scope ) {
			return (bool) array_diff( $second_ids, $first_ids );
		}
		if ( 'except_pages' === $second_scope && 'specific_pages' === $first_scope ) {
			return (bool) array_diff( $first_ids, $second_ids );
		}
		if ( 'specific_pages' === $first_scope && 'specific_pages' === $second_scope ) {
			return array() !== array_intersect( $first_ids, $second_ids );
		}

		return true;
	}

	/**
	 * Determine whether the homepage overlaps another location rule.
	 *
	 * @param string $scope Other display scope.
	 * @param int[]  $page_ids Other location ids.
	 */
	private function front_page_overlaps( string $scope, array $page_ids ): bool {
		if ( 'front_page' === $scope ) {
			return true;
		}

		$front_page_option = get_option( 'page_on_front' );
		$front_page_id     = 'page' === get_option( 'show_on_front' ) && is_numeric( $front_page_option ) ? (int) $front_page_option : 0;

		if ( 'except_pages' === $scope ) {
			return ! in_array( $front_page_id, $page_ids, true );
		}
		if ( 'specific_pages' === $scope ) {
			return $front_page_id > 0 && in_array( $front_page_id, $page_ids, true );
		}

		return true;
	}
}
