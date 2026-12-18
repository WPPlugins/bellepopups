<?php
/**
 * Invalidate cached pages when public campaigns change.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Domain\Campaign;
use BellePopups\Repository\CampaignRepository;

defined( 'ABSPATH' ) || exit;

final class PageCache {
	private const EVENT = 'bellepopups_cache_boundary';
	private CampaignRepository $repository;
	private bool $queued = false;
	private bool $disabled = false;

	public function __construct( CampaignRepository $repository ) {
		$this->repository = $repository;
	}

	public function register_hooks(): void {
		foreach ( array( 'added_post_meta', 'update_post_meta', 'updated_post_meta', 'delete_post_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'changed' ), 10, 3 );
		}
		add_action( 'transition_post_status', array( $this, 'transition' ), 10, 3 );
		add_action( self::EVENT, array( $this, 'flush' ) );
		add_action( 'update_option_timezone_string', array( $this, 'queue' ) );
		add_action( 'update_option_gmt_offset', array( $this, 'queue' ) );
		add_action( 'admin_init', array( $this, 'upgrade' ) );
		register_activation_hook( BELLEPOPUPS_FILE, array( $this, 'queue' ) );
		register_deactivation_hook( BELLEPOPUPS_FILE, array( $this, 'disable' ) );
	}

	public function upgrade(): void {
		if ( current_user_can( 'manage_options' ) && get_option( 'bellepopups_cache_version' ) !== BELLEPOPUPS_VERSION ) {
			update_option( 'bellepopups_cache_version', BELLEPOPUPS_VERSION, false );
			$this->queue();
		}
	}

	// Observe both sides of a status change, including active to paused.
	public function changed( $meta_id, $id, $key ): void {
		if ( $this->queued || 0 !== strpos( (string) $key, '_bellepopups_' ) || '_bellepopups_canvas_pending' === $key ) {
			return;
		}
		if ( CampaignRepository::POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		if ( 'active' === get_post_meta( $id, Campaign::META_STATUS, true ) ) {
			$this->queue();
		}
	}

	public function transition( $new, $old, $post ): void {
		if ( CampaignRepository::POST_TYPE === $post->post_type && ( 'publish' === $old || 'publish' === $new ) && 'active' === get_post_meta( $post->ID, Campaign::META_STATUS, true ) ) {
			$this->queue();
		}
	}

	public function queue(): void {
		if ( ! $this->queued ) {
			$this->queued = true;
			add_action( 'shutdown', array( $this, 'flush' ), 5 );
		}
	}

	public function disable(): void {
		$this->disabled = true;
		$this->queue();
	}

	public function flush(): void {
		wp_clear_scheduled_hook( self::EVENT );
		if ( ! $this->disabled ) {
			$next = null;
			$now  = current_datetime();
			foreach ( $this->repository->active() as $campaign ) {
				foreach ( array( $campaign->get_start_date(), $campaign->get_end_date() ) as $index => $date ) {
					if ( '' === $date ) {
						continue;
					}
					$at = new \DateTimeImmutable( $date, $now->getTimezone() );
					if ( 1 === $index ) {
						$at = $at->modify( '+1 day' );
					}
					if ( $at > $now && ( null === $next || $at < $next ) ) {
						$next = $at;
					}
				}
			}
			if ( null !== $next ) {
				wp_schedule_single_event( $next->getTimestamp(), self::EVENT );
			}
		}

		// Global campaigns can also appear on archives and the front page.
		foreach ( array( 'sg_cachepress_purge_cache', 'rocket_clean_domain', 'wp_cache_clear_cache', 'w3tc_pgcache_flush' ) as $callback ) {
			if ( function_exists( $callback ) ) {
				$callback();
			}
		}
		if ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External hook owned by LiteSpeed Cache.
		}
		do_action( 'bellepopups_purge_page_cache' );
	}
}
