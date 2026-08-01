<?php
/**
 * Campaign device visibility rules.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign device targeting rules.
 */
final class DeviceRulesService {
	public const DEFAULT_SCOPE = 'all';

	/**
	 * Get available device scopes.
	 *
	 * @return array<string, array{label:string,short_label:string}>
	 */
	public function get_scopes(): array {
		return array(
			'all'     => array(
				'label'       => __( 'All devices', 'bellepopups' ),
				'short_label' => __( 'All', 'bellepopups' ),
			),
			'desktop' => array(
				'label'       => __( 'Desktop only', 'bellepopups' ),
				'short_label' => __( 'Desktop', 'bellepopups' ),
			),
			'mobile'  => array(
				'label'       => __( 'Mobile only', 'bellepopups' ),
				'short_label' => __( 'Mobile', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a device scope exists.
	 *
	 * @param string $scope Scope.
	 */
	public function scope_exists( string $scope ): bool {
		return array_key_exists( $scope, $this->get_scopes() );
	}

	/**
	 * Normalize a device scope.
	 *
	 * @param mixed $scope Scope.
	 */
	public function normalize_scope( $scope ): string {
		if ( ! is_scalar( $scope ) ) {
			return self::DEFAULT_SCOPE;
		}

		$scope = sanitize_key( (string) $scope );

		return $this->scope_exists( $scope ) ? $scope : self::DEFAULT_SCOPE;
	}

	/**
	 * Get a visible label for a device scope.
	 *
	 * @param string $scope Scope.
	 */
	public function get_label( string $scope ): string {
		$scopes = $this->get_scopes();
		$scope  = $this->normalize_scope( $scope );

		return $scopes[ $scope ]['label'];
	}

	/**
	 * Get a compact label for admin lists.
	 *
	 * @param string $scope Scope.
	 */
	public function get_short_label( string $scope ): string {
		$scopes = $this->get_scopes();
		$scope  = $this->normalize_scope( $scope );

		return $scopes[ $scope ]['short_label'];
	}
}
