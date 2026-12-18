<?php
/**
 * Display rule definitions and matching.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Domain\Campaign;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles campaign display scope rules.
 */
final class DisplayRulesService {
	public const DEFAULT_SCOPE = 'sitewide';

	/**
	 * Get available display scopes.
	 *
	 * @return array<string, array{label:string}>
	 */
	public function get_scopes(): array {
		return array(
			'sitewide'       => array(
				'label' => __( 'Whole website', 'bellepopups' ),
			),
			'front_page'     => array(
				'label' => __( 'Only on the homepage', 'bellepopups' ),
			),
			'specific_pages' => array(
				'label' => __( 'Only on specific locations', 'bellepopups' ),
			),
		);
	}

	/**
	 * Check whether a display scope exists.
	 *
	 * @param string $scope Scope.
	 */
	public function scope_exists( string $scope ): bool {
		return 'except_pages' === $scope || array_key_exists( $scope, $this->get_scopes() );
	}

	/**
	 * Normalize a display scope.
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
	 * Sanitize page IDs without checking publication status.
	 *
	 * @param mixed $raw_ids Raw ids.
	 * @return int[]
	 */
	public function sanitize_page_ids( $raw_ids ): array {
		if ( ! is_array( $raw_ids ) ) {
			$raw_ids = array( $raw_ids );
		}

		$page_ids = array();

		foreach ( $raw_ids as $raw_id ) {
			$page_id = absint( $raw_id );

			if ( $page_id > 0 ) {
				$page_ids[] = $page_id;
			}
		}

		return array_values( array_unique( $page_ids ) );
	}

	/**
	 * Keep Only published, public locations.
	 *
	 * @param int[] $page_ids Content ids.
	 * @return int[]
	 */
	public function filter_public_page_ids( array $page_ids ): array {
		return $this->filter_public_content_ids( $page_ids );
	}

	/**
	 * Keep Only published, public locations.
	 *
	 * @param int[] $content_ids Content ids.
	 * @return int[]
	 */
	public function filter_public_content_ids( array $content_ids ): array {
		return array_values(
			array_filter(
				$this->sanitize_page_ids( $content_ids ),
				function ( int $content_id ): bool {
					return $this->is_public_location_post( $content_id );
				}
			)
		);
	}

	/**
	 * Get published pages for the admin selector.
	 *
	 * @param int $limit Limit.
	 *
	 * @return \WP_Post[]
	 */
	public function get_public_pages( int $limit = 200 ): array {
		$limit = max( 1, min( 500, $limit ) );

		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
				'sort_order'  => 'ASC',
				'number'      => $limit,
			)
		);

		return is_array( $pages ) ? $pages : array();
	}

	/**
	 * Get public content grouped for the admin location selector.
	 *
	 * @param int[] $selected_ids Selected ids that must remain visible.
	 * @param int   $limit_per_type Limit per post type.
	 *
	 * @return array<string, array{label:string,items:\WP_Post[]}>
	 */
	public function get_location_groups( array $selected_ids = array(), int $limit_per_type = 120 ): array {
		$limit_per_type = max( 20, min( 200, $limit_per_type ) );
		$selected_ids   = $this->filter_public_content_ids( $selected_ids );
		$groups         = array();

		foreach ( $this->get_location_post_types() as $post_type => $label ) {
			$posts = get_posts(
				array(
					'post_type'              => $post_type,
					'post_status'            => 'publish',
					'posts_per_page'         => $limit_per_type,
					'orderby'                => 'title',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			$items = array();

			foreach ( $posts as $post ) {
				if ( $post instanceof \WP_Post ) {
					$items[ (int) $post->ID ] = $post;
				}
			}

			foreach ( $selected_ids as $selected_id ) {
				$post = get_post( $selected_id );

				if ( $post instanceof \WP_Post && $post_type === $post->post_type ) {
					$items[ (int) $post->ID ] = $post;
				}
			}

			if ( empty( $items ) ) {
				continue;
			}

			uasort(
				$items,
				static function ( \WP_Post $first, \WP_Post $second ): int {
					return strnatcasecmp( $first->post_title, $second->post_title );
				}
			);

			$groups[ $post_type ] = array(
				'label' => $label,
				'items' => array_values( $items ),
			);
		}

		return $groups;
	}

	/**
	 * Get public location post types.
	 *
	 * @return array<string, string>
	 */
	public function get_location_post_types(): array {
		$post_types = get_post_types( array( 'public' => true ), 'objects' );

		if ( ! is_array( $post_types ) ) {
			return array();
		}

		$excluded = array(
			'attachment',
			'bellepopups_campaign',
		);
		$allowed  = array();

		foreach ( $post_types as $post_type ) {
			if ( ! $post_type instanceof \WP_Post_Type ) {
				continue;
			}

			$name = sanitize_key( $post_type->name );

			if ( '' === $name || in_array( $name, $excluded, true ) ) {
				continue;
			}

			$is_core_content = in_array( $name, array( 'page', 'post' ), true );
			$is_queryable    = true === $post_type->publicly_queryable || $is_core_content;

			if ( ! $is_queryable || ! $post_type->show_ui ) {
				continue;
			}

			$label = is_string( $post_type->labels->name ?? null ) ? $post_type->labels->name : $post_type->label;

			$allowed[ $name ] = '' !== $label ? $label : $name;
		}

		if ( isset( $allowed['page'] ) ) {
			$allowed['page'] = __( 'Pages', 'bellepopups' );
		}

		if ( isset( $allowed['post'] ) ) {
			$allowed['post'] = __( 'Posts', 'bellepopups' );
		}

		if ( isset( $allowed['product'] ) ) {
			$allowed['product'] = __( 'Products', 'bellepopups' );
		}

		return $allowed;
	}

	/**
	 * Determine whether the current request should skip campaign rendering.
	 */
	public function should_skip_frontend_request(): bool {
		if ( is_admin() || is_feed() || is_preview() ) {
			return true;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}

		return function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
	}

	/**
	 * Determine whether a campaign applies to the current frontend request.
	 *
	 * @param Campaign $campaign Campaign.
	 */
	public function campaign_applies_to_current_request( Campaign $campaign ): bool {
		$scope    = $this->normalize_scope( $campaign->get_display_scope() );
		$page_ids = $this->sanitize_page_ids( $campaign->get_page_ids() );

		if ( self::DEFAULT_SCOPE === $scope ) {
			return true;
		}

		if ( 'front_page' === $scope ) {
			return is_front_page();
		}

		if ( 'except_pages' === $scope ) {
			return ! ( ( is_singular() || is_home() || is_front_page() ) && in_array( get_queried_object_id(), $page_ids, true ) );
		}

		if ( 'specific_pages' === $scope ) {
			return is_singular() && in_array( get_queried_object_id(), $page_ids, true );
		}

		return true;
	}

	/**
	 * Check whether a post ID is a public selectable location.
	 *
	 * @param int $post_id Post id.
	 */
	private function is_public_location_post( int $post_id ): bool {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
			return false;
		}

		return array_key_exists( $post->post_type, $this->get_location_post_types() );
	}
}
