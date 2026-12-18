<?php
/**
 * Campaign admin form screen.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Canvas;
use BellePopups\Domain\Campaign;
use BellePopups\Frontend\CampaignRenderer;
use BellePopups\Rendering\CampaignRenderContext;
use BellePopups\Repository\CampaignRepository;
use BellePopups\Service\CampaignImageService;
use BellePopups\Service\CampaignPresetService;
use BellePopups\Service\CampaignSaveService;
use BellePopups\Service\CampaignStatusService;
use BellePopups\Service\CampaignTypeService;
use BellePopups\Service\DisplayRulesService;
use BellePopups\Service\DisplayTimingService;
use BellePopups\Service\DeviceRulesService;
use BellePopups\Service\FrequencyService;
use BellePopups\Service\ImageFramingService;
use BellePopups\Service\ScheduleService;
use BellePopups\Service\VisualStyleService;
use BellePopups\Support\AssetVersion;
use BellePopups\Support\Capabilities;
use BellePopups\Support\Nonce;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign form page.
 */
final class CampaignFormPage {
	/**
	 * Campaign repository.
	 *
	 * @var CampaignRepository
	 * @param CampaignRepository $repository Repository.
	 * @param CampaignSaveService $save_service Save service.
	 * @param CampaignPresetService $preset_service Preset service.
	 * @param CampaignTypeService $type_service Type service.
	 * @param CampaignStatusService $status_service Status service.
	 * @param DisplayRulesService $display_rules_service Display rules service.
	 * @param DisplayTimingService $display_timing_service Display timing service.
	 * @param DeviceRulesService $device_rules_service Device rules service.
	 * @param FrequencyService $frequency_service Frequency service.
	 * @param VisualStyleService $visual_style_service Visual style service.
	 * @param CampaignImageService $campaign_image_service Campaign image service.
	 */
	private CampaignRepository $repository;

	/**
	 * Campaign save service.
	 *
	 * @var CampaignSaveService
	 */
	private CampaignSaveService $save_service;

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
	 * Display rule definitions.
	 *
	 * @var DisplayRulesService
	 */
	private DisplayRulesService $display_rules_service;

	/**
	 * Display timing definitions.
	 *
	 * @var DisplayTimingService
	 */
	private DisplayTimingService $display_timing_service;

	/**
	 * Device rule definitions.
	 *
	 * @var DeviceRulesService
	 */
	private DeviceRulesService $device_rules_service;

	/**
	 * Frequency definitions.
	 *
	 * @var FrequencyService
	 */
	private FrequencyService $frequency_service;

	/**
	 * Visual style definitions.
	 *
	 * @var VisualStyleService
	 */
	private VisualStyleService $visual_style_service;

	/**
	 * Campaign image definitions.
	 *
	 * @var CampaignImageService
	 */
	private CampaignImageService $campaign_image_service;

	/**
	 * Shared responsive image framing.
	 *
	 * @var ImageFramingService
	 */
	private ImageFramingService $image_framing_service;

	/**
	 * Shared campaign renderer.
	 *
	 * @var CampaignRenderer
	 */
	private CampaignRenderer $campaign_renderer;

	/**
	 * Reusable canonical color control.
	 *
	 * @var ColorControl
	 */
	private ColorControl $color_control;

	/**
	 * Constructor.
	 *
	 * @param CampaignRepository    $repository Campaign repository.
	 * @param CampaignSaveService   $save_service Campaign save service.
	 * @param CampaignPresetService $preset_service Campaign preset service.
	 * @param CampaignTypeService   $type_service Campaign type service.
	 * @param CampaignStatusService $status_service Campaign status service.
	 * @param DisplayRulesService   $display_rules_service Display rules service.
	 * @param DisplayTimingService  $display_timing_service Display timing service.
	 * @param DeviceRulesService    $device_rules_service Device rules service.
	 * @param FrequencyService      $frequency_service Frequency service.
	 * @param VisualStyleService    $visual_style_service Visual style service.
	 * @param CampaignImageService  $campaign_image_service Campaign image service.
	 * @param CampaignRenderer      $campaign_renderer Shared campaign renderer.
	 * @param ImageFramingService   $image_framing_service Shared responsive image framing.
	 */
	public function __construct( CampaignRepository $repository, CampaignSaveService $save_service, CampaignPresetService $preset_service, CampaignTypeService $type_service, CampaignStatusService $status_service, DisplayRulesService $display_rules_service, DisplayTimingService $display_timing_service, DeviceRulesService $device_rules_service, FrequencyService $frequency_service, VisualStyleService $visual_style_service, CampaignImageService $campaign_image_service, CampaignRenderer $campaign_renderer, ImageFramingService $image_framing_service ) {
		$this->repository             = $repository;
		$this->save_service           = $save_service;
		$this->preset_service         = $preset_service;
		$this->type_service           = $type_service;
		$this->status_service         = $status_service;
		$this->display_rules_service  = $display_rules_service;
		$this->display_timing_service = $display_timing_service;
		$this->device_rules_service   = $device_rules_service;
		$this->frequency_service      = $frequency_service;
		$this->visual_style_service   = $visual_style_service;
		$this->campaign_image_service = $campaign_image_service;
		$this->campaign_renderer      = $campaign_renderer;
		$this->image_framing_service  = $image_framing_service;
		$this->color_control          = new ColorControl();
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp_ajax_bellepopups_find_pages', array( $this, 'find_pages' ) );
		add_action( 'wp_ajax_bellepopups_canvas', array( $this, 'save_canvas' ) );
		add_action( 'admin_init', array( $this, 'handle_save' ) );
		add_action( 'wp_ajax_bellepopups_save_campaign', array( $this, 'handle_global_save' ) );
	}

	/**
	 * Save the complete editor form without changing campaign status.
	 */
	public function find_pages(): void {
		check_ajax_referer( 'bellepopups_canvas', 'nonce' );
		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			wp_send_json_error( __( 'Permission denied.', 'bellepopups' ), 403 );
		}
		$query = sanitize_text_field( wp_unslash( $_POST['query'] ?? '' ) );
		$types = $this->display_rules_service->get_location_post_types();
		$rows = array();
		if ( '' !== $query && $types ) {
			$posts = get_posts( array(
				'post_type' => array_keys( $types ),
				'post_status' => 'publish',
				's' => $query,
				'search_columns' => array( 'post_title' ),
				'posts_per_page' => 50,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			) );
			foreach ( $posts as $post ) {
				$rows[] = array( $post->ID, $types[ $post->post_type ], $post->post_title );
			}
		}
		wp_send_json_success( $rows );
	}

	public function save_canvas(): void {
		check_ajax_referer( 'bellepopups_canvas', 'nonce' );
		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			wp_send_json_error( __( 'Permission denied.', 'bellepopups' ), 403 );
		}
		$id = absint( $_POST['id'] ?? 0 );
		$old = $id ? $this->repository->find( $id ) : null;
		if ( $id && ( ! $old || ! Canvas::read( $id ) ) ) {
			wp_send_json_error( __( 'Campaign unavailable.', 'bellepopups' ) );
		}
		if ( ! isset( $_POST['model'], $_POST['rules'] ) || ! is_string( $_POST['model'] ) || ! is_string( $_POST['rules'] ) ) {
			wp_send_json_error( __( 'Reload the editor before saving.', 'bellepopups' ) );
		}
		$input = json_decode( wp_unslash( $_POST['model'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Canvas::clean sanitizes each field after JSON decoding.
		if ( ! is_array( $input ) || ! isset( $input['blocks'] ) || ! is_array( $input['blocks'] ) ) {
			wp_send_json_error( __( 'The design is incomplete. No changes were saved.', 'bellepopups' ) );
		}
		$model = Canvas::clean( $input );
		$existing = $id ? Canvas::read( $id ) : array();
		$draft = $id ? get_post_meta( $id, Canvas::DRAFT, true ) : array();
		$previous = $draft['model']['blocks'] ?? $existing['blocks'] ?? array();
		$content = static function ( $blocks ) {
			return count( $blocks ) - count( wp_list_filter( $blocks, array( 'kind' => 'spacer' ) ) );
		};
		if ( $content( $model['blocks'] ) > max( 6, $content( $previous ) ) ) {
			wp_send_json_error( __( 'Maximum of 6 elements per promotion.', 'bellepopups' ) );
		}
		foreach ( array( 'image' => 1, 'button' => 1, 'text' => 4 ) as $kind => $maximum ) {
			$items = wp_list_filter( $model['blocks'], array( 'kind' => $kind ) );
			$prior = wp_list_filter( $previous, array( 'kind' => $kind ) );
			if ( count( $items ) > max( $maximum, count( $prior ) ) ) {
				wp_send_json_error( __( 'Maximum of 4 text blocks, one image and one button.', 'bellepopups' ) );
			}
			if ( 'image' === $kind ) {
				continue;
			}
			// Compare lengths independently of block order to preserve older designs.
			$lengths = static function ( $rows ) {
				$values = array();
				foreach ( $rows as $row ) {
					$values[] = preg_match_all( '/./us', str_replace( "\r\n", "\n", (string) ( $row['text'] ?? '' ) ) );
				}
				rsort( $values );
				return $values;
			};
			$before = $lengths( $prior );
			foreach ( $lengths( $items ) as $position => $length ) {
				if ( $length > max( 'text' === $kind ? 150 : 30, $before[ $position ] ?? 0 ) ) {
					wp_send_json_error( __( 'Maximum of 150 characters per text block and 30 per button.', 'bellepopups' ) );
				}
			}
		}
		$data = $this->get_campaign_data( $old );
		$rules = json_decode( wp_unslash( $_POST['rules'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only allowlisted fields are read and sanitized individually below.
		if ( ! is_array( $rules ) || array_diff( Canvas::RULES, array_keys( $rules ) ) ) {
			wp_send_json_error( __( 'Reload the editor before saving.', 'bellepopups' ) );
		}
		foreach ( Canvas::RULES as $field ) {
			if ( 'page_ids' === $field ) {
				$data[ $field ] = $this->display_rules_service->sanitize_page_ids( $rules[ $field ] );
			} elseif ( is_scalar( $rules[ $field ] ) ) {
				$data[ $field ] = sanitize_text_field( (string) $rules[ $field ] );
			}
		}
		if ( ! $this->display_rules_service->scope_exists( $data['display_scope'] ) || ( in_array( $data['display_scope'], array( 'specific_pages', 'except_pages' ), true ) && ! $this->display_rules_service->filter_public_page_ids( $data['page_ids'] ) ) ) {
			wp_send_json_error( __( 'Select at least one page.', 'bellepopups' ) );
		}
		$data['type'] = 'modal';
		$data['title'] = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) ?: __( 'My popup', 'bellepopups' );
		$data['status'] = sanitize_key( $_POST['status'] ?? 'draft' );
		$data['button_enabled'] = '0';
		$data['bg_color'] = $model['paper'];
		$data['message'] = $data['title'];
		if ( ! $content( $model['blocks'] ) ) {
			wp_send_json_error( __( 'Add an element to the popup.', 'bellepopups' ) );
		}
		foreach ( $model['blocks'] as $b ) {
			if ( 'spacer' === $b['kind'] ) {
				continue;
			}
			if ( 'image' === $b['kind'] ? ! $b['id'] : '' === $b['text'] ) {
				wp_send_json_error( __( 'Complete the empty elements before saving.', 'bellepopups' ) );
			}
			if ( 'button' === $b['kind'] && 'link' === $b['action'] && ! $b['href'] ) {
				wp_send_json_error( __( 'A button link is missing.', 'bellepopups' ) );
			}
		}
		$intent = sanitize_key( $_POST['operation'] ?? 'save' );
		if ( 'duplicate' === $intent ) {
			$id = 0;
			$old = null;
			$data['status'] = 'draft';
			$data['title'] .= ' · ' . __( 'Copy', 'bellepopups' );
		}
		if ( 'on_click' === $data['trigger_type'] ) {
			$data['frequency_type'] = 'always';
		}
		if ( $old && 'active' === $old->get_status() && 'apply' !== $intent ) {
			$pending = array( 'model' => $model, 'data' => $data );
			update_post_meta( $id, Canvas::DRAFT, wp_slash( $pending ) );
			if ( get_post_meta( $id, Canvas::DRAFT, true ) !== $pending ) {
				wp_send_json_error( __( 'Could not save the draft.', 'bellepopups' ) );
			}
			$this->canvas_success( $id, 'active', true );
		}
		if ( 'apply' !== $intent && 'active' === $data['status'] ) {
			$data['status'] = $old ? $old->get_status() : 'draft';
		}
		$before = $old ? $this->get_campaign_data( $old ) : null;
		$result = $this->save_service->save( $id, wp_slash( $data ) );
		if ( ! $result['success'] ) {
			wp_send_json_error( implode( ' ', $result['errors'] ) );
		}
		$id = $result['campaign_id'];
		update_post_meta( $id, Canvas::KEY, wp_slash( $model ) );
		if ( Canvas::read( $id ) !== $model ) {
			if ( $before ) {
				$this->repository->update( $id, $before );
			} else {
				$this->repository->update_status( $id, 'draft' );
			}
			wp_send_json_error( __( 'Could not save the design.', 'bellepopups' ) );
		}
		delete_post_meta( $id, Canvas::DRAFT );
		$this->canvas_success( $id, $data['status'], false );
	}

	private function canvas_success( $id, $status, $pending ) {
		wp_send_json_success( array( 'id' => $id, 'status' => $status, 'pending' => $pending, 'url' => $this->get_form_url( $id, false ), 'preview' => wp_specialchars_decode( \BellePopups\Frontend\PreviewController::get_preview_url( $id ), ENT_QUOTES ) ) );
	}

	public function handle_global_save(): void {
		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to save campaigns.', 'bellepopups' ) ), 403 );
		}

		$nonce = filter_input( INPUT_POST, Nonce::FIELD_SAVE_CAMPAIGN, FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, Nonce::ACTION_SAVE_CAMPAIGN ) ) {
			wp_send_json_error( array( 'message' => __( 'The session has expired. Reload the page and try again.', 'bellepopups' ) ), 403 );
		}

		$intent          = sanitize_key( (string) filter_input( INPUT_POST, 'save_intent', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );
		$campaign_id_raw = filter_input( INPUT_POST, 'campaign_id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) );
		$allowed         = array( CampaignSaveService::INTENT_SAVE_DRAFT, CampaignSaveService::INTENT_SAVE_CHANGES );

		if ( ! in_array( $intent, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'The requested save action is not valid.', 'bellepopups' ) ), 400 );
		}

		if ( ! is_int( $campaign_id_raw ) ) {
			wp_send_json_error( array( 'message' => __( 'The campaign identifier is not valid.', 'bellepopups' ) ), 400 );
		}

		$campaign_id = $campaign_id_raw;

		if ( CampaignSaveService::INTENT_SAVE_DRAFT === $intent && $campaign_id > 0 ) {
			wp_send_json_error( array( 'message' => __( 'This campaign already exists. Save its changes instead.', 'bellepopups' ) ), 400 );
		}

		if ( CampaignSaveService::INTENT_SAVE_CHANGES === $intent && $campaign_id < 1 ) {
			wp_send_json_error( array( 'message' => __( 'The campaign you are trying to update no longer exists.', 'bellepopups' ) ), 404 );
		}

		$request_key    = '';
		$request_option = '';
		if ( CampaignSaveService::INTENT_SAVE_DRAFT === $intent ) {
			$save_token = sanitize_text_field( wp_unslash( (string) filter_input( INPUT_POST, 'global_save_token', FILTER_UNSAFE_RAW ) ) );

			if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $save_token ) ) {
				wp_send_json_error( array( 'message' => __( 'The draft save request is not valid. Reload the page and try again.', 'bellepopups' ) ), 400 );
			}

			$request_key    = 'bellepopups_global_save_' . md5( (string) get_current_user_id() . '|' . $save_token );
			$request_option = '_bellepopups_global_save_lock_' . md5( $request_key );
			$existing_id    = $this->get_global_save_campaign_id( $request_key );
			if ( $existing_id > 0 ) {
				$existing_campaign = $this->repository->find( $existing_id );

				if ( $existing_campaign ) {
					$this->send_global_save_success( $existing_id, $existing_campaign->get_status(), true );
				}
			}

			if ( ! add_option( $request_option, 0, '', false ) ) {
				$existing_id       = $this->get_global_save_campaign_id( $request_key );
				$existing_campaign = $existing_id > 0 ? $this->repository->find( $existing_id ) : null;

				if ( $existing_campaign ) {
					$this->send_global_save_success( $existing_id, $existing_campaign->get_status(), true );
				}

				wp_send_json_error( array( 'message' => __( 'A save for this draft is already in progress.', 'bellepopups' ) ), 409 );
			}
		}

		$result = $this->save_service->save( $campaign_id, $_POST, $intent );

		if ( ! $result['success'] ) {
			if ( '' !== $request_option ) {
				delete_option( $request_option );
			}

			wp_send_json_error(
				array(
					'message' => $result['errors'][0] ?? __( 'The campaign could not be saved. Please try again.', 'bellepopups' ),
					'errors'  => $result['errors'],
				),
				400
			);
		}

		$is_new = CampaignSaveService::INTENT_SAVE_DRAFT === $intent;

		if ( '' !== $request_option ) {
			set_transient( $request_key, $result['campaign_id'], DAY_IN_SECONDS );
			delete_option( $request_option );
		}

		$result_status = $this->status_service->normalize( $result['data']['status'] ?? CampaignStatusService::DEFAULT_STATUS );
		$this->send_global_save_success( $result['campaign_id'], $result_status, $is_new );
	}

	/**
	 * Handle campaign form submissions before admin output.
	 */
	public function handle_save(): void {
		$posted_action = filter_input( INPUT_POST, 'bellepopups_action', FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		if ( 'save_campaign' !== $posted_action ) {
			return;
		}

		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			wp_die( esc_html__( 'You do not have permission to save campaigns.', 'bellepopups' ) );
		}

		$nonce = filter_input( INPUT_POST, Nonce::FIELD_SAVE_CAMPAIGN, FILTER_SANITIZE_FULL_SPECIAL_CHARS );

		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, Nonce::ACTION_SAVE_CAMPAIGN ) ) {
			wp_die( esc_html__( 'The session has expired. Please try again.', 'bellepopups' ) );
		}

		$intent_raw      = filter_input( INPUT_POST, 'save_intent', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$intent          = is_string( $intent_raw ) ? sanitize_key( $intent_raw ) : '';
		$campaign_id_raw = filter_input( INPUT_POST, 'campaign_id', FILTER_UNSAFE_RAW );
		$save_request    = CampaignSaveRequest::resolve( $intent, $campaign_id_raw );

		if ( null === $save_request ) {
			wp_die( esc_html__( 'The campaign identifier is not valid.', 'bellepopups' ) );
		}

		$campaign_id = $save_request['campaign_id'];

		if ( CampaignSaveRequest::INTENT_UPDATE === $save_request['intent'] && ! $this->repository->find( $campaign_id ) ) {
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: product brand name. */
						__( 'The campaign you are trying to save does not exist or does not belong to %s.', 'bellepopups' ),
						BELLEPOPUPS_BRAND_NAME
					)
				)
			);
		}

		$result = $this->save_service->save( $campaign_id, $_POST );

		if ( ! $result['success'] ) {
			$this->set_flash(
				array(
					'errors' => $result['errors'],
					'data'   => $result['data'],
				)
			);

			wp_safe_redirect( $this->get_form_url( $campaign_id, false ) );
			exit;
		}

		wp_safe_redirect( $this->get_form_url( $result['campaign_id'], true ) );
		exit;
	}

	/**
	 * Render the campaign form.
	 *
	 * @param int $campaign_id Campaign id.
	 */
	public function render( int $campaign_id = 0 ): void {
		$is_edit  = $campaign_id > 0;
		$campaign = $is_edit ? $this->repository->find( $campaign_id ) : null;

		if ( $is_edit && ! $campaign ) {
			$this->render_missing_campaign();
			return;
		}

		$flash                     = $this->get_flash();
		$errors                    = isset( $flash['errors'] ) && is_array( $flash['errors'] ) ? $flash['errors'] : array();
		$data                      = isset( $flash['data'] ) && is_array( $flash['data'] ) ? $flash['data'] : $this->get_campaign_data( $campaign );
		$canvas = Canvas::read( $campaign_id );
		if ( $canvas || ! $is_edit ) {
			$pending = $campaign_id ? get_post_meta( $campaign_id, Canvas::DRAFT, true ) : null;
			if ( ! empty( $pending['model'] ) ) {
				$canvas = $pending['model'];
				$data = array_replace( $data, $pending['data'], array( 'status' => $campaign->get_status() ) );
			}
			Canvas::editor( $campaign_id, $data, $canvas, $this->display_rules_service->get_location_groups( $data['page_ids'] ) );
			return;
		}
		$display_scopes            = $this->display_rules_service->get_scopes();
		$display_scope             = $this->display_rules_service->normalize_scope( $data['display_scope'] );
		$selected_location_ids     = $this->display_rules_service->sanitize_page_ids( $data['page_ids'] );
		$location_groups           = $this->display_rules_service->get_location_groups( $selected_location_ids );
		$timing_triggers           = $this->display_timing_service->get_triggers();
		$trigger_type              = $this->display_timing_service->normalize_trigger( $data['trigger_type'] );
		$frequency_types           = $this->frequency_service->get_types();
		$frequency_type            = $this->frequency_service->normalize_type( $data['frequency_type'] );
		$image_layouts             = $this->campaign_image_service->get_layouts();
		$image_layout_matrix       = $this->campaign_image_service->get_layout_compatibility_matrix();
		$campaign_formats          = $this->visual_style_service->get_campaign_formats();
		$button_radii              = $this->visual_style_service->get_button_radii();
		$style_presets             = $this->visual_style_service->get_style_presets();
		$typography_presets        = $this->visual_style_service->get_typography_presets();
		$highlight_sizes           = $this->visual_style_service->get_highlight_sizes();
		$highlight_weights         = $this->visual_style_service->get_highlight_weights();
		$animations                = $this->visual_style_service->get_animations();
		$text_alignments           = $this->visual_style_service->get_text_alignments();
		$preview_type              = $this->type_service->normalize( $data['type'] );
		$preview_corners           = $this->visual_style_service->normalize_corner_style( $data['corner_style'] );
		$preview_corner_radius     = $this->visual_style_service->get_corner_radius( $preview_corners );
		$data['campaign_format']   = VisualStyleService::DEFAULT_CAMPAIGN_FORMAT;
		$preview_format            = VisualStyleService::DEFAULT_CAMPAIGN_FORMAT;
		$preview_button_radius     = $this->visual_style_service->normalize_button_radius( $data['button_radius'] );
		$preview_image             = $this->campaign_image_service->get_image_data( (int) $data['image_id'] );
		$preview_image_layout      = $this->campaign_image_service->normalize_layout_for_type( $data['image_layout'], $preview_type );
		$preview_has_image         = ! empty( $preview_image['url'] ) && 'none' !== $preview_image_layout;
		$preview_supports_side     = in_array( 'side', $image_layout_matrix[ $preview_type ]['allowed'] ?? array(), true );
		$preview_extended_content  = ! in_array( $preview_type, array( 'top_bar', 'bottom_bar', 'compact_notice' ), true );
		$preview_image_position_x  = $this->campaign_image_service->normalize_position_x( $data['image_position_x'] );
		$preview_image_position_y  = $this->campaign_image_service->normalize_position_y( $data['image_position_y'] );
		$preview_image_overlay     = $this->campaign_image_service->normalize_overlay( $data['image_overlay'] );
		$preview_highlight_size    = $this->visual_style_service->normalize_highlight_size( $data['highlight_size'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_SIZE );
		$preview_highlight_weight  = $this->visual_style_service->normalize_highlight_weight( $data['highlight_weight'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT );
		$preview_campaign          = $this->create_preview_campaign( $campaign_id, $data );
		$preview_framing           = $this->image_framing_service->resolve_image_framing( $preview_campaign, CampaignRenderContext::editor( 320 ) );
		$mobile_height_custom      = null !== $preview_campaign->get_mobile_image_height();
		$mobile_position_x_custom  = null !== $preview_campaign->get_mobile_image_position_x();
		$mobile_position_y_custom  = null !== $preview_campaign->get_mobile_image_position_y();
		$mobile_framing_customized = $mobile_height_custom || $mobile_position_x_custom || $mobile_position_y_custom;
		$preview_image_frame_size  = $preview_framing['desktop']['frame_size'];
		$preview_mobile_height     = $preview_framing['mobile']['height'] ?? ImageFramingService::DEFAULT_MOBILE_HEIGHT;
		$preview_mobile_position_x = $preview_framing['mobile']['position_x'];
		$preview_mobile_position_y = $preview_framing['mobile']['position_y'];
		$preview_style             = sprintf(
			'--bellepopups-preview-bg: %1$s; --bellepopups-preview-text: %2$s; --bellepopups-preview-accent: %3$s; --bellepopups-preview-accent-hover: %12$s; --bellepopups-preview-button-text: %4$s; --bellepopups-preview-close-color: %5$s; --bellepopups-preview-image: url(%6$s); --bellepopups-preview-overlay-color: %7$s; --bellepopups-preview-overlay-opacity: %8$s; --bellepopups-preview-image-position-x: %9$s%%; --bellepopups-preview-image-position-y: %10$s%%; --bellepopups-preview-border-radius: %11$s;',
			esc_attr( $this->visual_style_service->normalize_bg_color( $data['bg_color'] ) ),
			esc_attr( $this->visual_style_service->normalize_text_color( $data['text_color'] ) ),
			esc_attr( $this->visual_style_service->normalize_accent_color( $data['accent_color'] ) ),
			esc_attr( $this->visual_style_service->normalize_button_text_color( $data['button_text_color'] ) ),
			esc_attr( $this->visual_style_service->normalize_close_color( $data['close_color'] ) ),
			esc_url( $preview_image['url'] ),
			esc_attr( $this->campaign_image_service->normalize_overlay_color( $data['image_overlay_color'] ) ),
			esc_attr( (string) ( $preview_image_overlay / 100 ) ),
			esc_attr( (string) $preview_image_position_x ),
			esc_attr( (string) $preview_image_position_y ),
			esc_attr( $preview_corner_radius ),
			esc_attr( $this->visual_style_service->derive_hover_color( $data['accent_color'] ) )
		);
		foreach ( $preview_framing['tokens'] as $token => $value ) {
			$preview_style .= sprintf( ' %s: %s;', $token, $value );
		}
		$preview_markup         = $this->campaign_renderer->render_surface( $preview_campaign, CampaignRenderContext::editor( 320 ) );
		$preview_markup_encoded = base64_encode( $preview_markup ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Safe transport through an escaped data attribute.
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--form">
			<h1 class="screen-reader-text">
				<?php echo esc_html( $is_edit ? __( 'Edit popup (classic editor)', 'bellepopups' ) : __( 'New popup', 'bellepopups' ) ); ?>
			</h1>

			<div class="bellepopups-form-shell">
			<div class="bellepopups-page-header">
				<div>
					<div class="bellepopups-page-header__title" role="heading" aria-level="2">
						<span class="bellepopups-page-header__title-strong"><?php echo esc_html( $is_edit ? __( 'Edit popup (classic editor)', 'bellepopups' ) : __( 'Create visual campaign', 'bellepopups' ) ); ?></span>
					</div>
					<p><?php echo esc_html__( 'Define message, design, and publication.', 'bellepopups' ); ?></p>
				</div>

				<a class="button bellepopups-button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=bellepopups-campaigns' ) ); ?>">
					<?php echo esc_html__( 'Back to My popups', 'bellepopups' ); ?>
				</a>
			</div>
			<button
				type="button"
				class="button button-primary bellepopups-button-primary bellepopups-mobile-preview-trigger"
				data-bellepopups-mobile-preview-trigger
				aria-controls="bellepopups-test-preview"
				aria-expanded="false"
				aria-haspopup="dialog"
			>
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<span><?php echo esc_html__( 'Preview', 'bellepopups' ); ?></span>
			</button>

			<?php $this->render_messages( $errors ); ?>

			<?php
			$editor_tabs       = array(
				'format'  => __( 'Visual format', 'bellepopups' ),
				'image'   => __( 'Image and design', 'bellepopups' ),
				'content' => __( 'Content', 'bellepopups' ),
				'design'  => __( 'Colors and borders', 'bellepopups' ),
				'display' => __( 'Where and when', 'bellepopups' ),
			);
			$editor_tab_total  = count( $editor_tabs );
			$editor_tab_number = 0;
			?>

			<form class="bellepopups-form bellepopups-form--guided" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=bellepopups-campaigns' ) ); ?>">
				<?php Nonce::render( Nonce::ACTION_SAVE_CAMPAIGN, Nonce::FIELD_SAVE_CAMPAIGN ); ?>
				<input type="hidden" name="bellepopups_action" value="save_campaign" />
				<input type="hidden" name="save_intent" value="<?php echo esc_attr( $is_edit ? CampaignSaveRequest::INTENT_UPDATE : CampaignSaveRequest::INTENT_CREATE ); ?>" />
				<input type="hidden" name="campaign_id" value="<?php echo esc_attr( (string) $campaign_id ); ?>" />
				<input type="hidden" name="global_save_token" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>" />

				<div class="bellepopups-form-layout bellepopups-editor-layout">
					<nav class="bellepopups-editor-tabs" aria-label="<?php echo esc_attr__( 'Popup editor sections', 'bellepopups' ); ?>" role="tablist" data-bellepopups-editor-tabs>
							<?php foreach ( $editor_tabs as $editor_tab_key => $editor_tab_label ) : ?>
								<?php
								++$editor_tab_number;
								$is_editor_tab_active = 1 === $editor_tab_number;
								$editor_tab_labelled  = sprintf(
									/* translators: 1: current editor step number, 2: total editor steps, 3: editor step label. */
									__( 'Step %1$d of %2$d: %3$s', 'bellepopups' ),
									$editor_tab_number,
									$editor_tab_total,
									$editor_tab_label
								);
								?>
								<button
									id="bellepopups-editor-tab-<?php echo esc_attr( $editor_tab_key ); ?>"
									class="bellepopups-editor-tab<?php echo $is_editor_tab_active ? ' is-active' : ''; ?>"
									type="button"
									role="tab"
									aria-selected="<?php echo $is_editor_tab_active ? 'true' : 'false'; ?>"
									aria-controls="bellepopups-editor-panel-<?php echo esc_attr( $editor_tab_key ); ?>"
									aria-label="<?php echo esc_attr( $editor_tab_labelled ); ?>"
									data-bellepopups-editor-tab="<?php echo esc_attr( $editor_tab_key ); ?>"
									<?php echo $is_editor_tab_active ? '' : 'tabindex="-1"'; ?>
								>
									<span class="bellepopups-editor-tab__number" aria-hidden="true"><?php echo esc_html( (string) $editor_tab_number ); ?>.</span>
									<span class="bellepopups-editor-tab__label"><?php echo esc_html( $editor_tab_label ); ?></span>
								</button>
							<?php endforeach; ?>
					</nav>

					<div class="bellepopups-form-main bellepopups-editor-steps">
						<section id="bellepopups-editor-panel-content" class="bellepopups-form-card bellepopups-editor-step bellepopups-editor-step--3 bellepopups-editor-step--muted bellepopups-form-card--content" aria-labelledby="bellepopups-editor-tab-content" role="tabpanel" data-bellepopups-editor-panel="content" hidden>
							<div class="bellepopups-editor-step__header">
								<span class="bellepopups-editor-step__number" aria-hidden="true">3</span>
								<div class="bellepopups-editor-step__heading">
									<h2 id="bellepopups-campaign-content-title" class="bellepopups-editor-step__title" tabindex="-1"><?php echo esc_html__( 'Content', 'bellepopups' ); ?></h2>
									<p class="bellepopups-form-card__intro">
										<?php echo esc_html__( 'Message and button.', 'bellepopups' ); ?>
									</p>
								</div>
							</div>

							<div class="bellepopups-editor-step__body">
								<div class="bellepopups-step-group">
									<div class="bellepopups-field">
										<label for="bellepopups-title"><?php echo esc_html__( 'Internal popup name', 'bellepopups' ); ?></label>
										<input id="bellepopups-title" class="regular-text" type="text" name="title" value="<?php echo esc_attr( $data['title'] ); ?>" required placeholder="<?php echo esc_attr__( 'Example: August facial promotion', 'bellepopups' ); ?>" />
										<p class="description"><?php echo esc_html__( 'Only you will see it in the panel.', 'bellepopups' ); ?></p>
									</div>
								</div>

								<div class="bellepopups-step-group">
									<div class="bellepopups-field" data-bellepopups-extended-content-control <?php echo $preview_extended_content ? '' : 'hidden'; ?>>
										<label for="bellepopups-top-label"><?php echo esc_html__( 'Optional top label', 'bellepopups' ); ?></label>
										<input id="bellepopups-top-label" class="regular-text" type="text" name="top_label" value="<?php echo esc_attr( $data['top_label'] ); ?>" maxlength="40" placeholder="<?php echo esc_attr__( 'Example: Special offer', 'bellepopups' ); ?>" aria-describedby="bellepopups-top-label-description bellepopups-top-label-compatibility" />
										<p id="bellepopups-top-label-description" class="description"><?php echo esc_html__( 'Appears above the title.', 'bellepopups' ); ?></p>
										<p id="bellepopups-top-label-compatibility" class="description"><?php echo esc_html__( 'The top bar, bottom bar, and compact notice do not display this label.', 'bellepopups' ); ?></p>
									</div>

									<div class="bellepopups-field bellepopups-field--highlight" data-bellepopups-extended-content-control <?php echo $preview_extended_content ? '' : 'hidden'; ?>>
										<label for="bellepopups-highlight-text"><?php echo esc_html__( 'Large offer (optional)', 'bellepopups' ); ?></label>
										<p id="bellepopups-highlight-help" class="description"><?php echo esc_html__( 'Maximum 6 characters.', 'bellepopups' ); ?></p>
										<div class="bellepopups-highlight-control">
											<input id="bellepopups-highlight-text" class="regular-text" type="text" name="highlight_text" value="<?php echo esc_attr( $data['highlight_text'] ); ?>" maxlength="6" placeholder="<?php echo esc_attr__( 'Example: 20%', 'bellepopups' ); ?>" aria-describedby="bellepopups-highlight-help" data-bellepopups-highlight-text />
											<div class="bellepopups-highlight-options">
												<fieldset class="bellepopups-choice-field bellepopups-choice-field--highlight" data-bellepopups-choice-field>
													<legend><?php echo esc_html__( 'Offer size', 'bellepopups' ); ?></legend>
													<div class="bellepopups-highlight-choice-grid">
														<?php foreach ( $highlight_sizes as $highlight_size => $highlight_size_data ) : ?>
															<label class="bellepopups-highlight-choice bellepopups-highlight-choice--size">
																<input type="radio" name="highlight_size" value="<?php echo esc_attr( (string) $highlight_size ); ?>" <?php checked( $preview_highlight_size, $highlight_size ); ?> data-bellepopups-highlight-size />
																<span class="bellepopups-highlight-choice__sample" style="--bellepopups-highlight-sample-size: <?php echo esc_attr( (string) ( 22 + ( ( $highlight_size - 48 ) / 4 ) ) ); ?>px;" aria-hidden="true">20%</span>
																<span class="bellepopups-highlight-choice__label"><?php echo esc_html( $highlight_size_data['label'] ); ?></span>
															</label>
														<?php endforeach; ?>
													</div>
												</fieldset>
												<fieldset class="bellepopups-choice-field bellepopups-choice-field--highlight" data-bellepopups-choice-field>
													<legend><?php echo esc_html__( 'Offer weight', 'bellepopups' ); ?></legend>
													<div class="bellepopups-highlight-choice-grid">
														<?php foreach ( $highlight_weights as $highlight_weight => $highlight_weight_data ) : ?>
															<label class="bellepopups-highlight-choice bellepopups-highlight-choice--weight">
																<input type="radio" name="highlight_weight" value="<?php echo esc_attr( $highlight_weight ); ?>" <?php checked( $preview_highlight_weight, $highlight_weight ); ?> data-bellepopups-highlight-weight />
																<span class="bellepopups-highlight-choice__sample" style="--bellepopups-highlight-sample-weight: <?php echo esc_attr( (string) $highlight_weight_data['value'] ); ?>;" aria-hidden="true">20%</span>
																<span class="bellepopups-highlight-choice__label"><?php echo esc_html( $highlight_weight_data['label'] ); ?></span>
															</label>
														<?php endforeach; ?>
													</div>
												</fieldset>
											</div>
										</div>
									</div>

									<div class="bellepopups-visual-choice-groups">
										<fieldset class="bellepopups-choice-field bellepopups-choice-field--visual-setting" data-bellepopups-choice-field>
											<legend><?php echo esc_html__( 'Title style', 'bellepopups' ); ?></legend>
											<p class="description"><?php echo esc_html__( 'Choose the visual strength of the title while keeping your website font.', 'bellepopups' ); ?></p>
											<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--visual-setting">
												<?php if ( VisualStyleService::LEGACY_VALUE === $data['typography_preset'] ) : ?>
													<label class="bellepopups-radio-card bellepopups-radio-card--visual-setting">
														<input type="radio" name="typography_preset" value="legacy" checked data-bellepopups-typography-preset data-bellepopups-option-label="<?php echo esc_attr__( 'Original', 'bellepopups' ); ?>" />
														<span class="bellepopups-visual-setting-preview bellepopups-visual-setting-preview--type-legacy" aria-hidden="true"><strong>Aa</strong><i></i></span>
														<span class="bellepopups-radio-card__body"><span class="bellepopups-radio-card__title"><?php echo esc_html__( 'Original', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Keeps this older campaign unchanged.', 'bellepopups' ); ?></span></span>
													</label>
												<?php endif; ?>
												<?php foreach ( $typography_presets as $typography_preset => $typography_data ) : ?>
													<label class="bellepopups-radio-card bellepopups-radio-card--visual-setting">
														<input type="radio" name="typography_preset" value="<?php echo esc_attr( $typography_preset ); ?>" <?php checked( $data['typography_preset'], $typography_preset ); ?> data-bellepopups-typography-preset data-bellepopups-option-label="<?php echo esc_attr( $typography_data['label'] ); ?>" />
														<span class="bellepopups-visual-setting-preview bellepopups-visual-setting-preview--type-<?php echo esc_attr( $typography_preset ); ?>" aria-hidden="true"><strong>Aa</strong><i></i></span>
														<span class="bellepopups-radio-card__body"><span class="bellepopups-radio-card__title"><?php echo esc_html( $typography_data['label'] ); ?></span><span><?php echo esc_html( $typography_data['description'] ); ?></span></span>
													</label>
												<?php endforeach; ?>
											</div>
										</fieldset>
										<fieldset class="bellepopups-choice-field bellepopups-choice-field--text-alignment" data-bellepopups-choice-field>
											<legend><?php echo esc_html__( 'Text alignment', 'bellepopups' ); ?></legend>
											<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--text-alignment">
												<?php foreach ( $text_alignments as $text_alignment => $text_alignment_data ) : ?>
													<label class="bellepopups-radio-card bellepopups-radio-card--text-alignment">
														<input type="radio" name="text_alignment" value="<?php echo esc_attr( $text_alignment ); ?>" <?php checked( $data['text_alignment'], $text_alignment ); ?> data-bellepopups-text-alignment data-bellepopups-option-label="<?php echo esc_attr( $text_alignment_data['label'] ); ?>" />
														<span class="bellepopups-text-alignment-preview bellepopups-text-alignment-preview--<?php echo esc_attr( $text_alignment ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
														<span class="bellepopups-radio-card__body"><span class="bellepopups-radio-card__title"><?php echo esc_html( $text_alignment_data['label'] ); ?></span></span>
													</label>
												<?php endforeach; ?>
											</div>
										</fieldset>
									</div>

									<div class="bellepopups-field">
										<label for="bellepopups-message"><?php echo esc_html__( 'Message the customer will see', 'bellepopups' ); ?></label>
										<textarea id="bellepopups-message" name="message" rows="1" required placeholder="<?php echo esc_attr__( 'Example: 20% off your next purchase', 'bellepopups' ); ?>"><?php echo esc_textarea( $data['message'] ); ?></textarea>
									</div>

									<div class="bellepopups-field" data-bellepopups-extended-content-control <?php echo $preview_extended_content ? '' : 'hidden'; ?>>
										<label for="bellepopups-trust-text"><?php echo esc_html__( 'Optional support phrase', 'bellepopups' ); ?></label>
										<input id="bellepopups-trust-text" class="regular-text" type="text" name="trust_text" value="<?php echo esc_attr( $data['trust_text'] ); ?>" maxlength="120" placeholder="<?php echo esc_attr__( 'Example: Valid while stocks last', 'bellepopups' ); ?>" aria-describedby="bellepopups-trust-text-compatibility" />
										<p id="bellepopups-trust-text-compatibility" class="description"><?php echo esc_html__( 'Some compact formats, such as the top and bottom bars and compact notice, do not display this text.', 'bellepopups' ); ?></p>
									</div>
								</div>

							<div class="bellepopups-button-settings bellepopups-step-group">
								<div class="bellepopups-form-grid">
									<div class="bellepopups-field bellepopups-field--button-text">
										<div class="bellepopups-button-text-heading">
											<label for="bellepopups-button-text"><?php echo esc_html__( 'Button text', 'bellepopups' ); ?></label>
											<input type="hidden" name="button_enabled" value="0" />
											<label class="bellepopups-switch" for="bellepopups-button-enabled" data-bellepopups-button-enabled-control>
												<input id="bellepopups-button-enabled" type="checkbox" name="button_enabled" value="1" <?php checked( ! empty( $data['button_enabled'] ) ); ?> data-bellepopups-button-enabled />
												<span class="bellepopups-switch__track" aria-hidden="true">
													<span class="bellepopups-switch__thumb"></span>
												</span>
												<span class="bellepopups-switch__text"><?php echo esc_html__( 'Show button', 'bellepopups' ); ?></span>
											</label>
										</div>
										<div class="bellepopups-button-text-control" data-bellepopups-button-control>
											<input id="bellepopups-button-text" class="regular-text" type="text" name="button_text" value="<?php echo esc_attr( $data['button_text'] ); ?>" placeholder="<?php echo esc_attr__( 'Example: Book appointment', 'bellepopups' ); ?>" data-bellepopups-preview-button-label data-bellepopups-button-field />
											<div class="bellepopups-cta-suggestions" aria-label="<?php echo esc_attr__( 'Quick suggestions', 'bellepopups' ); ?>">
												<?php foreach ( $this->get_cta_suggestions() as $cta_suggestion ) : ?>
													<button type="button" class="button bellepopups-cta-suggestion" data-bellepopups-cta-suggestion="<?php echo esc_attr( $cta_suggestion ); ?>">
														<?php echo esc_html( $cta_suggestion ); ?>
													</button>
												<?php endforeach; ?>
											</div>
										</div>
									</div>

									<div class="bellepopups-field" data-bellepopups-button-control>
										<label for="bellepopups-button-url"><?php echo esc_html__( 'Button link', 'bellepopups' ); ?></label>
										<input id="bellepopups-button-url" class="regular-text" type="url" name="button_url" value="<?php echo esc_url( $data['button_url'] ); ?>" placeholder="<?php echo esc_attr__( 'Example: https://example.com/book', 'bellepopups' ); ?>" data-bellepopups-button-field />
										<label class="screen-reader-text" for="bellepopups-button-target"><?php echo esc_html__( 'Open button link in', 'bellepopups' ); ?></label>
										<select id="bellepopups-button-target" name="button_target" data-bellepopups-button-field>
											<option value="same" <?php selected( $data['button_target'], 'same' ); ?>><?php echo esc_html__( 'Same tab', 'bellepopups' ); ?></option>
											<option value="new" <?php selected( $data['button_target'], 'new' ); ?>><?php echo esc_html__( 'New tab', 'bellepopups' ); ?></option>
										</select>
									</div>
								</div>

								<p class="description bellepopups-button-disabled-message" data-bellepopups-button-disabled-message hidden>
									<?php echo esc_html__( 'Enable “Show button” to edit these options.', 'bellepopups' ); ?>
								</p>
							</div>

							<?php $this->render_step_navigation( true, true ); ?>
							</div>
						</section>
						<section id="bellepopups-editor-panel-format" class="bellepopups-form-card bellepopups-editor-step bellepopups-editor-step--1 bellepopups-editor-step--white bellepopups-form-card--format" aria-labelledby="bellepopups-editor-tab-format" role="tabpanel" data-bellepopups-editor-panel="format">
							<div class="bellepopups-editor-step__header">
								<span class="bellepopups-editor-step__number" aria-hidden="true">1</span>
								<div class="bellepopups-editor-step__heading">
									<h2 id="bellepopups-campaign-settings-title" class="bellepopups-editor-step__title" tabindex="-1"><?php echo esc_html__( 'Visual format', 'bellepopups' ); ?></h2>
									<p class="bellepopups-form-card__intro">
										<?php echo esc_html__( 'Type', 'bellepopups' ); ?>
									</p>
								</div>
							</div>

							<div class="bellepopups-editor-step__body">
							<input type="hidden" name="campaign_format" value="<?php echo esc_attr( VisualStyleService::DEFAULT_CAMPAIGN_FORMAT ); ?>" data-bellepopups-preview-format data-bellepopups-option-label="<?php echo esc_attr( $campaign_formats[ VisualStyleService::DEFAULT_CAMPAIGN_FORMAT ]['label'] ?? __( 'Automatic', 'bellepopups' ) ); ?>" />
							<fieldset class="bellepopups-choice-field bellepopups-choice-field--type" data-bellepopups-choice-field>
								<legend><?php echo esc_html__( 'Notice type', 'bellepopups' ); ?></legend>
								<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--type">
									<?php
									foreach ( $this->type_service->get_types() as $type => $type_data ) :
										$type_preview_data = $this->preset_service->get_type_preview_data( $type );
										$type_preview_json = wp_json_encode( $type_preview_data );
										$type_preview_json = is_string( $type_preview_json ) ? $type_preview_json : '{}';
										?>
										<label class="bellepopups-radio-card bellepopups-radio-card--type">
											<input id="bellepopups-type-<?php echo esc_attr( $type ); ?>" type="radio" name="type" value="<?php echo esc_attr( $type ); ?>" required <?php checked( $data['type'], $type ); ?> data-bellepopups-summary-source="type" data-bellepopups-option-label="<?php echo esc_attr( $type_data['label'] ); ?>" />
											<span class="bellepopups-option-preview bellepopups-option-preview--type bellepopups-option-preview--type-<?php echo esc_attr( str_replace( '_', '-', $type ) ); ?>" data-bellepopups-type-thumbnail data-bellepopups-type-thumbnail-config="<?php echo esc_attr( $type_preview_json ); ?>" aria-hidden="true">
												<span class="bellepopups-type-thumbnail__stage bellepopups-canonical-preview-host">
													<iframe
												class="bellepopups-type-thumbnail__frame bellepopups-canonical-preview-frame"
												data-bellepopups-type-thumbnail-frame
												data-preview-device="desktop"
												data-bellepopups-frontend-css="<?php echo esc_url( AssetVersion::url( 'assets/css/frontend.css' ) ); ?>"
												data-bellepopups-canonical-markup="<?php echo esc_attr( $preview_markup_encoded ); ?>"
												title="<?php echo esc_attr__( 'Template design preview', 'bellepopups' ); ?>"
												tabindex="-1"
														aria-hidden="true"
													></iframe>
												</span>
											</span>
											<span class="bellepopups-radio-card__body">
												<span class="bellepopups-radio-card__title"><?php echo esc_html( $type_data['label'] ); ?></span>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
							</fieldset>

							<fieldset class="bellepopups-choice-field bellepopups-choice-field--animation" data-bellepopups-choice-field>
								<legend><?php echo esc_html__( 'Entrance animation', 'bellepopups' ); ?></legend>
								<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--animation">
									<?php if ( VisualStyleService::LEGACY_VALUE === $data['animation'] ) : ?>
										<label class="bellepopups-radio-card bellepopups-radio-card--animation">
											<input type="radio" name="animation" value="legacy" checked data-bellepopups-animation data-bellepopups-option-label="<?php echo esc_attr__( 'Original campaign animation', 'bellepopups' ); ?>" />
											<span class="bellepopups-animation-preview bellepopups-animation-preview--legacy" aria-hidden="true"><span></span><i></i></span>
											<span class="bellepopups-radio-card__body"><span class="bellepopups-radio-card__title"><?php echo esc_html__( 'Original campaign animation', 'bellepopups' ); ?></span></span>
										</label>
									<?php endif; ?>
									<?php foreach ( $animations as $animation => $animation_data ) : ?>
										<label class="bellepopups-radio-card bellepopups-radio-card--animation">
											<input type="radio" name="animation" value="<?php echo esc_attr( $animation ); ?>" <?php checked( $data['animation'], $animation ); ?> data-bellepopups-animation data-bellepopups-option-label="<?php echo esc_attr( $animation_data['label'] ); ?>" />
											<span class="bellepopups-animation-preview bellepopups-animation-preview--<?php echo esc_attr( $animation ); ?>" aria-hidden="true"><span></span><i></i></span>
											<span class="bellepopups-radio-card__body"><span class="bellepopups-radio-card__title"><?php echo esc_html( $animation_data['label'] ); ?></span></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php echo esc_html__( 'A short, accessible entrance. Reduced-motion preferences always take priority.', 'bellepopups' ); ?></p>
							</fieldset>

							<?php $this->render_step_navigation( false, true ); ?>
							</div>
						</section>
						<section id="bellepopups-editor-panel-image" class="bellepopups-form-card bellepopups-editor-step bellepopups-editor-step--2 bellepopups-editor-step--muted bellepopups-form-card--image" aria-labelledby="bellepopups-editor-tab-image" role="tabpanel" data-bellepopups-editor-panel="image" hidden>
							<div class="bellepopups-editor-step__header">
								<span class="bellepopups-editor-step__number" aria-hidden="true">2</span>
								<div class="bellepopups-editor-step__heading">
									<h2 id="bellepopups-campaign-image-title" class="bellepopups-editor-step__title" tabindex="-1"><?php echo esc_html__( 'Image and design', 'bellepopups' ); ?></h2>
									<p class="bellepopups-form-card__intro">
										<?php echo esc_html__( 'Optional image.', 'bellepopups' ); ?>
									</p>
								</div>
							</div>

							<div class="bellepopups-editor-step__body">
							<div class="bellepopups-image-picker bellepopups-media-panel" data-bellepopups-image-picker data-bellepopups-image-url="<?php echo esc_url( $preview_image['url'] ); ?>" data-bellepopups-image-thumb="<?php echo esc_url( $preview_image['thumb'] ); ?>" data-bellepopups-image-alt="<?php echo esc_attr( $preview_image['alt'] ); ?>">
								<input type="hidden" name="image_id" value="<?php echo esc_attr( (string) $data['image_id'] ); ?>" data-bellepopups-image-id />
								<div class="bellepopups-media-panel__preview">
									<div class="bellepopups-image-picker__preview <?php echo empty( $preview_image['thumb'] ) ? 'is-empty' : ''; ?>" data-bellepopups-image-preview>
										<?php
										if ( ! empty( $preview_image['thumb'] ) ) :
											?>
											<img src="<?php echo esc_url( $preview_image['thumb'] ); ?>" alt="<?php echo esc_attr__( 'Selected image for the campaign', 'bellepopups' ); ?>" data-bellepopups-image-preview-img />
											<?php
										else :
											?>
											<img src="" alt="<?php echo esc_attr__( 'Selected image for the campaign', 'bellepopups' ); ?>" data-bellepopups-image-preview-img hidden />
											<span data-bellepopups-image-empty><?php echo esc_html__( 'No image', 'bellepopups' ); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<div class="bellepopups-media-panel__body">
									<div class="bellepopups-media-panel__heading">
										<strong><?php echo esc_html__( 'Image', 'bellepopups' ); ?></strong>
										<span><?php echo esc_html__( 'Optional.', 'bellepopups' ); ?></span>
									</div>
									<div class="bellepopups-image-picker__actions">
										<button type="button" class="button bellepopups-button-secondary" data-bellepopups-image-select>
											<?php echo esc_html( empty( $preview_image['thumb'] ) ? __( 'Select image', 'bellepopups' ) : __( 'Change image', 'bellepopups' ) ); ?>
										</button>
										<button type="button" class="button bellepopups-button-secondary" data-bellepopups-image-remove <?php echo empty( $preview_image['thumb'] ) ? 'hidden' : ''; ?>>
											<?php echo esc_html__( 'Remove', 'bellepopups' ); ?>
										</button>
									</div>
								</div>
							</div>
							<fieldset class="bellepopups-choice-field bellepopups-choice-field--image-layout" aria-describedby="bellepopups-image-layout-message bellepopups-responsive-image-help" data-bellepopups-choice-field>
								<legend><?php echo esc_html__( 'Image placement', 'bellepopups' ); ?></legend>
								<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--image-layout">
									<?php
									foreach ( $image_layouts as $layout => $layout_data ) :
										?>
										<label class="bellepopups-radio-card bellepopups-radio-card--image-layout">
											<input id="bellepopups-image-layout-<?php echo esc_attr( $layout ); ?>" type="radio" name="image_layout" value="<?php echo esc_attr( $layout ); ?>" <?php checked( $data['image_layout'], $layout ); ?> aria-describedby="bellepopups-image-layout-message bellepopups-responsive-image-help" data-bellepopups-image-layout data-bellepopups-option-label="<?php echo esc_attr( $layout_data['label'] ); ?>" />
											<span class="bellepopups-option-preview bellepopups-option-preview--image bellepopups-option-preview--image-<?php echo esc_attr( $layout ); ?>" aria-hidden="true"><span></span></span>
											<span class="bellepopups-radio-card__body">
												<span class="bellepopups-radio-card__title" data-unavailable="<?php echo esc_attr__( 'Unavailable', 'bellepopups' ); ?>"><?php echo esc_html( $layout_data['label'] ); ?></span>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
								<p id="bellepopups-image-layout-message" class="description bellepopups-image-layout-message" aria-live="polite" data-bellepopups-image-layout-message></p>
								<p id="bellepopups-responsive-image-help" class="description" data-bellepopups-responsive-image-help <?php if ( ! $preview_supports_side ) : ?>
									hidden
								<?php endif; ?>><?php echo esc_html__( 'On narrow screens, side images automatically move above the content to keep the text readable. The selected side position is preserved on tablets and desktops.', 'bellepopups' ); ?></p>
							</fieldset>

							<section class="bellepopups-image-framing" aria-labelledby="bellepopups-image-framing-title" data-bellepopups-image-framing <?php echo $preview_has_image ? '' : 'hidden'; ?>>
								<h3 id="bellepopups-image-framing-title"><?php echo esc_html__( 'Image framing', 'bellepopups' ); ?></h3>
								<div class="bellepopups-image-framing__tabs" role="tablist" aria-label="<?php echo esc_attr__( 'Image framing', 'bellepopups' ); ?>" data-bellepopups-image-framing-tabs <?php echo $preview_has_image && 'side' === $preview_image_layout ? '' : 'hidden'; ?>>
									<button id="bellepopups-image-framing-tab-desktop" class="bellepopups-image-framing__tab is-active" type="button" role="tab" aria-selected="true" aria-controls="bellepopups-image-framing-panel-desktop" tabindex="0" data-bellepopups-image-framing-tab="desktop">
										<?php echo esc_html__( 'Desktop and tablet', 'bellepopups' ); ?>
									</button>
									<button id="bellepopups-image-framing-tab-mobile" class="bellepopups-image-framing__tab" type="button" role="tab" aria-selected="false" aria-controls="bellepopups-image-framing-panel-mobile" tabindex="-1" data-bellepopups-image-framing-tab="mobile" <?php echo $preview_has_image && 'side' === $preview_image_layout ? '' : 'hidden disabled aria-disabled="true"'; ?>>
										<?php echo esc_html__( 'Mobile', 'bellepopups' ); ?>
									</button>
								</div>

								<div id="bellepopups-image-framing-panel-desktop" class="bellepopups-image-framing__panel" role="tabpanel" aria-labelledby="bellepopups-image-framing-tab-desktop" data-bellepopups-image-framing-panel="desktop">
									<div class="bellepopups-form-grid bellepopups-form-grid--image-framing">
										<div class="bellepopups-field bellepopups-field--range bellepopups-field--image-frame-size" data-bellepopups-side-image-size-control <?php if ( ! $preview_has_image || 'side' !== $preview_image_layout ) : ?>
											hidden
										<?php endif; ?>>
											<div class="bellepopups-range-heading">
												<label for="bellepopups-image-frame-size"><?php echo esc_html__( 'Side image size', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-image-frame-size-value><?php echo esc_html( (string) $preview_image_frame_size ); ?> %</span>
											</div>
											<input id="bellepopups-image-frame-size" type="range" name="image_frame_size" value="<?php echo esc_attr( (string) $preview_image_frame_size ); ?>" min="<?php echo esc_attr( (string) ImageFramingService::MIN_DESKTOP_FRAME_SIZE ); ?>" max="<?php echo esc_attr( (string) ImageFramingService::MAX_DESKTOP_FRAME_SIZE ); ?>" step="1" aria-valuenow="<?php echo esc_attr( (string) $preview_image_frame_size ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_image_frame_size ) ); ?>" data-bellepopups-image-frame-size />
										</div>

										<div class="bellepopups-field bellepopups-field--range bellepopups-field--image-position-x">
											<div class="bellepopups-range-heading">
												<label for="bellepopups-image-position-x"><?php echo esc_html__( 'Horizontal image position', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-image-position-x-value><?php echo esc_html( (string) $preview_image_position_x ); ?> %</span>
											</div>
											<input id="bellepopups-image-position-x" type="range" name="image_position_x" value="<?php echo esc_attr( (string) $preview_image_position_x ); ?>" min="0" max="100" step="1" aria-valuenow="<?php echo esc_attr( (string) $preview_image_position_x ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_image_position_x ) ); ?>" data-bellepopups-image-position-x />
											<div class="bellepopups-range-labels" aria-hidden="true"><span><?php echo esc_html__( 'Left', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Center', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Right', 'bellepopups' ); ?></span></div>
										</div>

										<div class="bellepopups-field bellepopups-field--range bellepopups-field--image-position-y">
											<div class="bellepopups-range-heading">
												<label for="bellepopups-image-position-y"><?php echo esc_html__( 'Vertical image position', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-image-position-y-value><?php echo esc_html( (string) $preview_image_position_y ); ?> %</span>
											</div>
											<input id="bellepopups-image-position-y" type="range" name="image_position_y" value="<?php echo esc_attr( (string) $preview_image_position_y ); ?>" min="0" max="100" step="1" aria-valuenow="<?php echo esc_attr( (string) $preview_image_position_y ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_image_position_y ) ); ?>" data-bellepopups-image-position-y />
											<div class="bellepopups-range-labels" aria-hidden="true"><span><?php echo esc_html__( 'Top', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Center', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Bottom', 'bellepopups' ); ?></span></div>
										</div>
									</div>
								</div>

								<div id="bellepopups-image-framing-panel-mobile" class="bellepopups-image-framing__panel" role="tabpanel" aria-labelledby="bellepopups-image-framing-tab-mobile" data-bellepopups-image-framing-panel="mobile" hidden>
									<input type="hidden" name="mobile_image_height_custom" value="<?php echo $mobile_height_custom ? '1' : '0'; ?>" data-bellepopups-mobile-image-custom="height" />
									<input type="hidden" name="mobile_image_position_x_custom" value="<?php echo $mobile_position_x_custom ? '1' : '0'; ?>" data-bellepopups-mobile-image-custom="position-x" />
									<input type="hidden" name="mobile_image_position_y_custom" value="<?php echo $mobile_position_y_custom ? '1' : '0'; ?>" data-bellepopups-mobile-image-custom="position-y" />
									<p id="bellepopups-mobile-framing-status" class="description bellepopups-image-framing__status" aria-live="polite" data-bellepopups-mobile-framing-status data-inherited-text="<?php echo esc_attr__( 'Mobile framing currently follows the desktop and tablet settings. Change a mobile control to customize it independently.', 'bellepopups' ); ?>" data-custom-text="<?php echo esc_attr__( 'Mobile framing customized', 'bellepopups' ); ?>">
										<?php echo esc_html( $mobile_framing_customized ? __( 'Mobile framing customized', 'bellepopups' ) : __( 'Mobile framing currently follows the desktop and tablet settings. Change a mobile control to customize it independently.', 'bellepopups' ) ); ?>
									</p>
									<div class="bellepopups-form-grid bellepopups-form-grid--image-framing">
										<div class="bellepopups-field bellepopups-field--range bellepopups-field--mobile-image-height">
											<div class="bellepopups-range-heading">
												<label for="bellepopups-mobile-image-height"><?php echo esc_html__( 'Mobile image height', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-mobile-image-height-value><?php echo esc_html( (string) $preview_mobile_height ); ?> %</span>
											</div>
											<input id="bellepopups-mobile-image-height" type="range" name="mobile_image_height" value="<?php echo esc_attr( (string) $preview_mobile_height ); ?>" min="<?php echo esc_attr( (string) ImageFramingService::MIN_MOBILE_HEIGHT ); ?>" max="<?php echo esc_attr( (string) ImageFramingService::MAX_MOBILE_HEIGHT ); ?>" step="1" aria-describedby="bellepopups-mobile-framing-status bellepopups-mobile-image-height-help" aria-valuenow="<?php echo esc_attr( (string) $preview_mobile_height ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_mobile_height ) ); ?>" data-bellepopups-mobile-image-height />
											<p id="bellepopups-mobile-image-height-help" class="description"><?php echo esc_html__( 'Scales with the popup width and stays within safe minimum and maximum heights.', 'bellepopups' ); ?></p>
										</div>

										<div class="bellepopups-field bellepopups-field--range bellepopups-field--mobile-image-position-x">
											<div class="bellepopups-range-heading">
												<label for="bellepopups-mobile-image-position-x"><?php echo esc_html__( 'Mobile horizontal position', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-mobile-image-position-x-value><?php echo esc_html( (string) $preview_mobile_position_x ); ?> %</span>
											</div>
											<input id="bellepopups-mobile-image-position-x" type="range" name="mobile_image_position_x" value="<?php echo esc_attr( (string) $preview_mobile_position_x ); ?>" min="0" max="100" step="1" aria-describedby="bellepopups-mobile-framing-status" aria-valuenow="<?php echo esc_attr( (string) $preview_mobile_position_x ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_mobile_position_x ) ); ?>" data-bellepopups-mobile-image-position-x />
											<div class="bellepopups-range-labels" aria-hidden="true"><span><?php echo esc_html__( 'Left', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Center', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Right', 'bellepopups' ); ?></span></div>
										</div>

										<div class="bellepopups-field bellepopups-field--range bellepopups-field--mobile-image-position-y">
											<div class="bellepopups-range-heading">
												<label for="bellepopups-mobile-image-position-y"><?php echo esc_html__( 'Mobile vertical position', 'bellepopups' ); ?></label>
												<span class="bellepopups-range-value" data-bellepopups-mobile-image-position-y-value><?php echo esc_html( (string) $preview_mobile_position_y ); ?> %</span>
											</div>
											<input id="bellepopups-mobile-image-position-y" type="range" name="mobile_image_position_y" value="<?php echo esc_attr( (string) $preview_mobile_position_y ); ?>" min="0" max="100" step="1" aria-describedby="bellepopups-mobile-framing-status" aria-valuenow="<?php echo esc_attr( (string) $preview_mobile_position_y ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_mobile_position_y ) ); ?>" data-bellepopups-mobile-image-position-y />
											<div class="bellepopups-range-labels" aria-hidden="true"><span><?php echo esc_html__( 'Top', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Center', 'bellepopups' ); ?></span><span><?php echo esc_html__( 'Bottom', 'bellepopups' ); ?></span></div>
										</div>
									</div>
									<button type="button" class="button bellepopups-button-secondary bellepopups-image-framing__reset" data-bellepopups-reset-mobile-framing><?php echo esc_html__( 'Reset mobile image settings', 'bellepopups' ); ?></button>
								</div>
							</section>

							<div class="bellepopups-form-grid bellepopups-form-grid--image-controls" data-bellepopups-background-image-controls <?php if ( ! $preview_has_image || 'background' !== $preview_image_layout ) : ?>
								hidden
							<?php endif; ?>>

								<div class="bellepopups-field bellepopups-field--range bellepopups-field--image-overlay" data-bellepopups-image-dependent-control>
									<div class="bellepopups-range-heading">
										<label for="bellepopups-image-overlay"><?php echo esc_html__( 'Overlay intensity', 'bellepopups' ); ?></label>
										<span class="bellepopups-range-value" data-bellepopups-image-overlay-value><?php echo esc_html( (string) $preview_image_overlay ); ?> %</span>
									</div>
									<input id="bellepopups-image-overlay" type="range" name="image_overlay" value="<?php echo esc_attr( (string) $data['image_overlay'] ); ?>" min="0" max="80" step="5" aria-valuemin="0" aria-valuemax="80" aria-valuenow="<?php echo esc_attr( (string) $preview_image_overlay ); ?>" aria-valuetext="<?php echo esc_attr( sprintf( '%d %%', $preview_image_overlay ) ); ?>" aria-describedby="bellepopups-image-overlay-availability" data-bellepopups-image-overlay data-bellepopups-image-dependent-input />
									<p class="description"><?php echo esc_html__( 'Adjusts how much the overlay color blends with the image.', 'bellepopups' ); ?></p>
									<p id="bellepopups-image-overlay-availability" class="description bellepopups-image-dependent-message" data-bellepopups-image-dependent-message hidden><?php echo esc_html__( 'Available only with a background image.', 'bellepopups' ); ?></p>
								</div>

								<?php
								$this->color_control->render(
									'bellepopups-image-overlay-color',
									'image_overlay_color',
									__( 'Overlay color', 'bellepopups' ),
									(string) $data['image_overlay_color'],
									array(
										'data-bellepopups-image-overlay-color'  => '',
										'data-bellepopups-image-dependent-input' => '',
									),
									'bellepopups-field--image-overlay-color',
									array(),
									'bellepopups-image-overlay-color-availability'
								);
								?>
									<p id="bellepopups-image-overlay-color-availability" class="description bellepopups-image-dependent-message" data-bellepopups-image-dependent-message hidden><?php echo esc_html__( 'Available only with a background image.', 'bellepopups' ); ?></p>
								</div>

							<?php $this->render_step_navigation( true, true ); ?>
							</div>
						</section>

						<section id="bellepopups-editor-panel-design" class="bellepopups-form-card bellepopups-editor-step bellepopups-editor-step--4 bellepopups-editor-step--white bellepopups-form-card--design" aria-labelledby="bellepopups-editor-tab-design" role="tabpanel" data-bellepopups-editor-panel="design" hidden>
							<div class="bellepopups-editor-step__header">
								<span class="bellepopups-editor-step__number" aria-hidden="true">4</span>
								<div class="bellepopups-editor-step__heading">
									<h2 id="bellepopups-campaign-design-title" class="bellepopups-editor-step__title" tabindex="-1"><?php echo esc_html__( 'Colors and borders', 'bellepopups' ); ?></h2>
									<p class="bellepopups-form-card__intro">
										<?php echo esc_html__( 'Palette, corners, and button shape.', 'bellepopups' ); ?>
									</p>
								</div>
							</div>

							<div class="bellepopups-editor-step__body">
							<?php // translators: %s: Name of the selected visual style. ?>
							<section class="bellepopups-style-presets" aria-labelledby="bellepopups-style-presets-title" data-bellepopups-style-presets data-selected-template="<?php echo esc_attr__( '%s style selected.', 'bellepopups' ); ?>" data-custom-label="<?php echo esc_attr__( 'Custom appearance.', 'bellepopups' ); ?>">
								<div class="bellepopups-choice-heading">
									<div>
										<h3 id="bellepopups-style-presets-title"><?php echo esc_html__( 'Visual style', 'bellepopups' ); ?></h3>
										<p class="description"><?php echo esc_html__( 'Applies appearance only. Your text, links, display rules, and campaign status stay unchanged.', 'bellepopups' ); ?></p>
									</div>
								</div>
								<input type="hidden" name="style_preset" value="<?php echo esc_attr( (string) $data['style_preset'] ); ?>" data-bellepopups-style-preset-value />
								<div class="bellepopups-style-preset-grid" role="group" aria-label="<?php echo esc_attr__( 'Visual style presets', 'bellepopups' ); ?>">
									<?php foreach ( $style_presets as $style_preset => $style_data ) : ?>
										<?php
										$style_values = $style_data['values'];
										$style_json   = wp_json_encode( $style_values );
										$style_json   = false === $style_json ? '{}' : $style_json;
										$swatch_style = sprintf(
											'--bellepopups-style-surface:%1$s;--bellepopups-style-title:%2$s;--bellepopups-style-accent:%3$s;',
											esc_attr( (string) $style_values['bg_color'] ),
											esc_attr( (string) $style_values['title_color'] ),
											esc_attr( (string) $style_values['accent_color'] )
										);
										?>
									<button type="button" class="bellepopups-style-preset<?php echo $data['style_preset'] === $style_preset ? ' is-selected' : ''; ?>" data-bellepopups-style-preset="<?php echo esc_attr( $style_preset ); ?>" data-bellepopups-style-values="<?php echo esc_attr( $style_json ); ?>" aria-pressed="<?php echo $data['style_preset'] === $style_preset ? 'true' : 'false'; ?>">
											<span class="bellepopups-style-preset__preview" style="<?php echo esc_attr( $swatch_style ); ?>" aria-hidden="true"><span></span><i></i></span>
											<span class="bellepopups-style-preset__body"><strong><?php echo esc_html( $style_data['label'] ); ?></strong><span><?php echo esc_html( $style_data['description'] ); ?></span></span>
										</button>
									<?php endforeach; ?>
								</div>
								<p class="description bellepopups-style-preset-status" data-bellepopups-style-preset-status aria-live="polite">
									<?php
									if ( isset( $style_presets[ $data['style_preset'] ] ) ) {
										echo esc_html( sprintf( /* translators: %s: visual style name. */ __( '%s style selected.', 'bellepopups' ), $style_presets[ $data['style_preset'] ]['label'] ) );
									} elseif ( VisualStyleService::LEGACY_VALUE === $data['style_preset'] ) {
										echo esc_html__( 'This campaign keeps its original 0.1.x appearance until you choose a style.', 'bellepopups' );
									} else {
										echo esc_html__( 'Custom appearance.', 'bellepopups' );
									}
									?>
								</p>
							</section>

							<div class="bellepopups-form-grid bellepopups-form-grid--colors">
								<?php $this->color_control->render( 'bellepopups-bg-color', 'bg_color', __( 'Background color', 'bellepopups' ), (string) $data['bg_color'], array( 'data-bellepopups-preview-bg' => '' ) ); ?>
								<?php $this->color_control->render( 'bellepopups-title-color', 'title_color', __( 'Title color', 'bellepopups' ), (string) $data['title_color'], array( 'data-bellepopups-preview-title' => '' ) ); ?>
								<?php
								$this->color_control->render(
									'bellepopups-highlight-color',
									'highlight_color',
									__( 'Large offer color', 'bellepopups' ),
									(string) $data['highlight_color'],
									array( 'data-bellepopups-preview-highlight-color' => '' ),
									'',
									array( 'data-bellepopups-extended-content-control' => '' ) + ( $preview_extended_content ? array() : array( 'hidden' => '' ) )
								);
								?>
								<?php $this->color_control->render( 'bellepopups-text-color', 'text_color', __( 'Text color', 'bellepopups' ), (string) $data['text_color'], array( 'data-bellepopups-preview-text' => '' ) ); ?>
								<?php $this->color_control->render( 'bellepopups-accent-color', 'accent_color', __( 'Button color', 'bellepopups' ), (string) $data['accent_color'], array( 'data-bellepopups-preview-accent' => '' ) ); ?>
								<?php
								$this->color_control->render(
									'bellepopups-button-text-color',
									'button_text_color',
									__( 'Button text color', 'bellepopups' ),
									(string) $data['button_text_color'],
									array(
										'data-bellepopups-preview-button-text' => '',
										'data-bellepopups-button-field'        => '',
									),
									'',
									array( 'data-bellepopups-button-control' => '' )
								);
								?>
								<?php $this->color_control->render( 'bellepopups-close-color', 'close_color', __( 'Close X color', 'bellepopups' ), (string) $data['close_color'], array( 'data-bellepopups-preview-close' => '' ) ); ?>
							</div>
							<div class="bellepopups-field bellepopups-field--corner-style">
								<label for="bellepopups-corner-style"><?php echo esc_html__( 'Popup corner shape', 'bellepopups' ); ?></label>
								<select id="bellepopups-corner-style" name="corner_style" data-bellepopups-preview-corners>
									<?php foreach ( $this->visual_style_service->get_corner_styles() as $corner_style => $corner_data ) : ?>
										<option value="<?php echo esc_attr( $corner_style ); ?>" <?php selected( $data['corner_style'], $corner_style ); ?>>
											<?php echo esc_html( $corner_data['label'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="bellepopups-choice-field bellepopups-choice-field--button-radius" data-bellepopups-choice-field data-bellepopups-button-options>
								<div class="bellepopups-choice-heading">
									<span><?php echo esc_html__( 'Button shape', 'bellepopups' ); ?></span>
								</div>
								<p class="description bellepopups-button-disabled-message" data-bellepopups-button-disabled-message hidden>
									<?php echo esc_html__( 'Enable “Show button” to edit these options.', 'bellepopups' ); ?>
								</p>
								<fieldset class="bellepopups-button-radius-options" data-bellepopups-button-radius-fieldset>
									<legend class="screen-reader-text"><?php echo esc_html__( 'Button shape', 'bellepopups' ); ?></legend>
									<div class="bellepopups-radio-card-grid bellepopups-radio-card-grid--button-radius">
										<?php
										foreach ( $button_radii as $button_radius => $radius_data ) :
											?>
											<label class="bellepopups-radio-card bellepopups-radio-card--button-radius">
												<input id="bellepopups-button-radius-<?php echo esc_attr( $button_radius ); ?>" type="radio" name="button_radius" value="<?php echo esc_attr( $button_radius ); ?>" <?php checked( $data['button_radius'], $button_radius ); ?> data-bellepopups-preview-button-radius data-bellepopups-option-label="<?php echo esc_attr( $radius_data['label'] ); ?>" />
												<span class="bellepopups-option-preview bellepopups-option-preview--button bellepopups-option-preview--button-<?php echo esc_attr( $button_radius ); ?>" aria-hidden="true"><span></span></span>
												<span class="bellepopups-radio-card__body">
													<span class="bellepopups-radio-card__title"><?php echo esc_html( $radius_data['label'] ); ?></span>
												</span>
											</label>
										<?php endforeach; ?>
									</div>
								</fieldset>
							</div>

							<?php $this->render_step_navigation( true, true ); ?>
							</div>
						</section>
						<section id="bellepopups-editor-panel-display" class="bellepopups-form-card bellepopups-editor-step bellepopups-editor-step--5 bellepopups-editor-step--white bellepopups-form-card--display" aria-labelledby="bellepopups-editor-tab-display" role="tabpanel" data-bellepopups-editor-panel="display" hidden>
							<div class="bellepopups-editor-step__header">
								<span class="bellepopups-editor-step__number" aria-hidden="true">5</span>
								<div class="bellepopups-editor-step__heading">
									<h2 id="bellepopups-campaign-display-title" class="bellepopups-editor-step__title" tabindex="-1"><?php echo esc_html__( 'Where and when', 'bellepopups' ); ?></h2>
									<p class="bellepopups-form-card__intro">
										<?php echo esc_html__( 'Location, devices, dates, frequency, and status.', 'bellepopups' ); ?>
									</p>
								</div>
							</div>

							<div class="bellepopups-editor-step__body">
							<div class="bellepopups-step-group">
								<div class="bellepopups-field">
									<label for="bellepopups-display-scope"><?php echo esc_html__( 'Where it appears', 'bellepopups' ); ?></label>
									<select id="bellepopups-display-scope" name="display_scope" data-bellepopups-display-scope data-bellepopups-summary-source="display">
										<?php
										foreach ( $display_scopes as $scope => $scope_data ) :
											?>
											<option value="<?php echo esc_attr( $scope ); ?>" <?php selected( $display_scope, $scope ); ?>>
												<?php echo esc_html( $scope_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php echo esc_html__( 'Whole website, homepage, or specific locations.', 'bellepopups' ); ?></p>
								</div>

								<?php $this->render_location_picker( $location_groups, $selected_location_ids ); ?>

								<div class="bellepopups-field">
									<label for="bellepopups-device-scope"><?php echo esc_html__( 'Devices', 'bellepopups' ); ?></label>
									<select id="bellepopups-device-scope" name="device_scope" data-bellepopups-summary-source="device">
										<?php foreach ( $this->device_rules_service->get_scopes() as $device_scope => $scope_data ) : ?>
											<option value="<?php echo esc_attr( $device_scope ); ?>" <?php selected( $data['device_scope'], $device_scope ); ?>>
												<?php echo esc_html( $scope_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php echo esc_html__( 'All, mobile, or desktop.', 'bellepopups' ); ?></p>
								</div>
							</div>

							<div class="bellepopups-step-group">
								<div class="bellepopups-form-grid">
									<div class="bellepopups-field">
										<label for="bellepopups-start-date"><?php echo esc_html__( 'Start date', 'bellepopups' ); ?></label>
										<input id="bellepopups-start-date" type="text" value="<?php echo esc_attr( $this->format_date_for_display( (string) $data['start_date'] ) ); ?>" placeholder="<?php echo esc_attr( $this->format_date_for_display( current_time( 'Y-m-d' ) ) ); ?>" inputmode="numeric" autocomplete="off" data-bellepopups-datepicker data-bellepopups-date-hidden="#bellepopups-start-date-iso" />
										<input id="bellepopups-start-date-iso" type="hidden" name="start_date" value="<?php echo esc_attr( (string) $data['start_date'] ); ?>" data-bellepopups-date-iso />
										<p class="description"><?php echo esc_html__( 'Empty: from now.', 'bellepopups' ); ?></p>
									</div>

									<div class="bellepopups-field">
										<label for="bellepopups-end-date"><?php echo esc_html__( 'End date', 'bellepopups' ); ?></label>
										<input id="bellepopups-end-date" type="text" value="<?php echo esc_attr( $this->format_date_for_display( (string) $data['end_date'] ) ); ?>" placeholder="<?php echo esc_attr( $this->format_date_for_display( gmdate( 'Y-m-d', strtotime( '+30 days' ) ) ) ); ?>" inputmode="numeric" autocomplete="off" data-bellepopups-datepicker data-bellepopups-date-hidden="#bellepopups-end-date-iso" />
										<input id="bellepopups-end-date-iso" type="hidden" name="end_date" value="<?php echo esc_attr( (string) $data['end_date'] ); ?>" data-bellepopups-date-iso />
										<p class="description"><?php echo esc_html__( 'Empty: no end date.', 'bellepopups' ); ?></p>
									</div>
								</div>

								<div class="bellepopups-field">
									<label for="bellepopups-trigger-type"><?php echo esc_html__( 'When it appears', 'bellepopups' ); ?></label>
									<select id="bellepopups-trigger-type" name="trigger_type" data-bellepopups-trigger-type data-bellepopups-summary-source="trigger">
										<?php
										foreach ( $timing_triggers as $trigger => $trigger_data ) :
											?>
											<option value="<?php echo esc_attr( $trigger ); ?>" <?php selected( $data['trigger_type'], $trigger ); ?>>
												<?php echo esc_html( $trigger_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php echo esc_html__( 'Delaying usually feels less intrusive.', 'bellepopups' ); ?></p>
								</div>

								<div class="bellepopups-form-grid">
									<div class="bellepopups-field" data-bellepopups-delay-field>
										<label for="bellepopups-delay-seconds"><?php echo esc_html__( 'Delay seconds', 'bellepopups' ); ?></label>
										<input id="bellepopups-delay-seconds" type="number" name="delay_seconds" value="<?php echo esc_attr( (string) $data['delay_seconds'] ); ?>" min="0" max="60" step="1" />
									</div>

									<div class="bellepopups-field" data-bellepopups-scroll-field>
										<label for="bellepopups-scroll-percent"><?php echo esc_html__( 'Scroll percentage', 'bellepopups' ); ?></label>
										<input id="bellepopups-scroll-percent" type="number" name="scroll_percent" value="<?php echo esc_attr( (string) $data['scroll_percent'] ); ?>" min="10" max="90" step="1" />
										<p class="description"><?php echo esc_html__( 'Recommended: 40%.', 'bellepopups' ); ?></p>
									</div>
								</div>
							</div>

							<div class="bellepopups-step-group">
								<div class="bellepopups-field">
									<label for="bellepopups-frequency-type"><?php echo esc_html__( 'How often to show again', 'bellepopups' ); ?></label>
									<select id="bellepopups-frequency-type" name="frequency_type" data-bellepopups-frequency-type data-bellepopups-summary-source="frequency">
										<?php
										foreach ( $frequency_types as $frequency => $frequency_data ) :
											?>
											<option value="<?php echo esc_attr( $frequency ); ?>" <?php selected( $data['frequency_type'], $frequency ); ?>>
												<?php echo esc_html( $frequency_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php echo esc_html__( 'Avoid showing it too often.', 'bellepopups' ); ?></p>
								</div>

								<div class="bellepopups-field" data-bellepopups-frequency-days-field>
									<label for="bellepopups-frequency-days"><?php echo esc_html__( 'Days before showing again', 'bellepopups' ); ?></label>
									<input id="bellepopups-frequency-days" type="number" name="frequency_days" value="<?php echo esc_attr( (string) $data['frequency_days'] ); ?>" min="1" max="365" step="1" />
								</div>
							</div>

							<div class="bellepopups-step-group">
								<div class="bellepopups-field">
									<label for="bellepopups-status"><?php echo esc_html__( 'Status', 'bellepopups' ); ?></label>
									<select id="bellepopups-status" name="status" required data-bellepopups-summary-source="status">
										<?php foreach ( $this->status_service->get_statuses() as $status => $status_data ) : ?>
											<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $data['status'], $status ); ?>>
												<?php echo esc_html( $status_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="bellepopups-form-actions">
								<?php $this->render_step_navigation_button( 'previous' ); ?>
								<button type="submit" class="button button-primary bellepopups-button-primary">
									<?php echo esc_html__( 'Save popup', 'bellepopups' ); ?>
								</button>
							</div>
							</div>
						</section>
					</div>

					<aside class="bellepopups-form-sidebar" aria-label="<?php echo esc_attr__( 'Popup summary', 'bellepopups' ); ?>">
						<section class="bellepopups-summary-card">
							<h2><?php echo esc_html__( 'Summary', 'bellepopups' ); ?></h2>
							<dl>
								<div>
									<dt><?php echo esc_html__( 'Type', 'bellepopups' ); ?></dt>
									<dd data-bellepopups-summary-target="type"><?php echo esc_html( $this->type_service->get_label( (string) $data['type'] ) ); ?></dd>
								</div>
								<div>
									<dt><?php echo esc_html__( 'Status', 'bellepopups' ); ?></dt>
									<dd data-bellepopups-summary-target="status"><?php echo esc_html( $this->status_service->get_label( (string) $data['status'] ) ); ?></dd>
								</div>
								<div>
									<dt><?php echo esc_html__( 'Button', 'bellepopups' ); ?></dt>
									<dd data-bellepopups-summary-target="button"><?php echo esc_html( $this->get_button_summary_for_form( $data, $button_radii ) ); ?></dd>
								</div>
								<div>
									<dt><?php echo esc_html__( 'Location', 'bellepopups' ); ?></dt>
									<dd data-bellepopups-summary-target="display"><?php echo esc_html( $display_scopes[ $display_scope ]['label'] ); ?></dd>
								</div>
								<div>
									<dt><?php echo esc_html__( 'Schedule', 'bellepopups' ); ?></dt>
									<dd data-bellepopups-summary-target="schedule"><?php echo esc_html( $this->get_schedule_summary_for_form( $data ) ); ?></dd>
								</div>
							</dl>
						</section>

						<section class="bellepopups-live-preview bellepopups-live-preview--<?php echo esc_attr( str_replace( '_', '-', $preview_type ) ); ?> bellepopups-live-preview--corners-<?php echo esc_attr( $preview_corners ); ?> bellepopups-live-preview--format-<?php echo esc_attr( $preview_format ); ?> bellepopups-live-preview--button-<?php echo esc_attr( $preview_button_radius ); ?> bellepopups-live-preview--image-<?php echo esc_attr( $preview_image_layout ); ?> <?php echo $preview_has_image ? 'bellepopups-live-preview--has-image' : ''; ?> is-desktop-preview" data-bellepopups-live-preview data-preview-device="desktop" style="<?php echo esc_attr( $preview_style ); ?>">
							<div class="bellepopups-live-preview__header">
								<h2><?php echo esc_html__( 'Preview', 'bellepopups' ); ?></h2>
								<div class="bellepopups-live-preview__device-toggle" role="group" aria-label="<?php echo esc_attr__( 'Preview size', 'bellepopups' ); ?>">
									<button type="button" class="bellepopups-live-preview__device is-active" data-bellepopups-preview-device="desktop" aria-label="<?php echo esc_attr__( 'Desktop preview', 'bellepopups' ); ?>" aria-pressed="true">
										<svg class="bellepopups-live-preview__device-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
											<rect x="4" y="5" width="16" height="11" rx="2"></rect>
											<path d="M12 16v4"></path>
											<path d="M9 20h6"></path>
										</svg>
									</button>
									<button type="button" class="bellepopups-live-preview__device" data-bellepopups-preview-device="tablet" aria-label="<?php echo esc_attr__( 'Tablet preview', 'bellepopups' ); ?>" aria-pressed="false">
										<svg class="bellepopups-live-preview__device-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
											<rect x="5" y="3" width="14" height="18" rx="2.5"></rect>
											<circle cx="12" cy="18" r="0.7"></circle>
										</svg>
									</button>
									<button type="button" class="bellepopups-live-preview__device" data-bellepopups-preview-device="mobile" aria-label="<?php echo esc_attr__( 'Mobile preview', 'bellepopups' ); ?>" aria-pressed="false">
										<svg class="bellepopups-live-preview__device-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
											<rect x="7" y="3" width="10" height="18" rx="2.5"></rect>
											<path d="M10 6h4"></path>
											<path d="M11 18h2"></path>
										</svg>
									</button>
								</div>
							</div>
							<p><?php echo esc_html__( 'Preview your popup as you edit.', 'bellepopups' ); ?></p>
							<div class="bellepopups-live-preview__stage">
								<div class="bellepopups-live-preview__browser">
									<span></span>
									<span></span>
									<span></span>
								</div>
								<div class="bellepopups-live-preview__screen bellepopups-live-preview__screen--canonical">
									<div class="bellepopups-canonical-preview-host" data-bellepopups-preview-home>
										<iframe
											class="bellepopups-canonical-preview-frame"
											data-bellepopups-preview-frame
											data-bellepopups-frontend-css="<?php echo esc_url( AssetVersion::url( 'assets/css/frontend.css' ) ); ?>"
											data-bellepopups-canonical-markup="<?php echo esc_attr( $preview_markup_encoded ); ?>"
											data-bellepopups-close-label="<?php echo esc_attr__( 'Close campaign', 'bellepopups' ); ?>"
											title="<?php echo esc_attr__( 'Live campaign preview', 'bellepopups' ); ?>"
											tabindex="-1"
										></iframe>
									</div>
								</div>
							</div>
							<p class="bellepopups-live-preview__button-note" data-bellepopups-live-button-note hidden>
								<?php echo esc_html__( 'The button is shown as a reference and does not navigate in this view.', 'bellepopups' ); ?>
							</p>
							<div class="bellepopups-live-preview__test bellepopups-live-preview__actions" data-bellepopups-editor-actions aria-busy="false">
								<div class="bellepopups-live-preview__action-buttons">
									<button type="button" class="button bellepopups-button-secondary" data-bellepopups-test-trigger aria-controls="bellepopups-test-preview" aria-expanded="false" aria-haspopup="dialog">
										<?php echo esc_html__( 'Test campaign', 'bellepopups' ); ?>
									</button>
									<button type="button" class="button button-primary bellepopups-button-primary bellepopups-editor-actions__save" data-bellepopups-global-save disabled aria-disabled="true"<?php echo $is_edit ? '' : ' aria-describedby="bellepopups-save-draft-help"'; ?>>
										<span data-bellepopups-global-save-label><?php echo esc_html( $is_edit ? __( 'Save changes', 'bellepopups' ) : __( 'Save draft', 'bellepopups' ) ); ?></span>
									</button>
								</div>
								<span class="bellepopups-editor-actions__status" data-bellepopups-save-status role="status" aria-live="polite"></span>
								<?php if ( ! $is_edit ) : ?>
									<p id="bellepopups-save-draft-help" class="bellepopups-editor-actions__draft-help"><?php echo esc_html__( 'Saves progress without activating the campaign.', 'bellepopups' ); ?></p>
								<?php endif; ?>
							</div>
						</section>

					</aside>
				</div>
			</form>
			</div>


			<div id="bellepopups-test-preview" class="bellepopups-test-preview" data-bellepopups-test-preview hidden>
				<div class="bellepopups-test-preview__overlay" data-bellepopups-test-overlay hidden></div>
				<section class="bellepopups-canonical-test-shell" data-bellepopups-test-campaign role="dialog" aria-modal="true" aria-labelledby="bellepopups-functional-preview-title" aria-hidden="true">
					<span id="bellepopups-functional-preview-title" class="bellepopups-test-preview__badge"><?php echo esc_html__( 'Test view', 'bellepopups' ); ?></span>
					<button type="button" class="bellepopups-test-preview__close" data-bellepopups-test-close aria-label="<?php echo esc_attr__( 'Close preview', 'bellepopups' ); ?>">
						<span aria-hidden="true">&times;</span>
					</button>
					<div class="bellepopups-canonical-test-host" data-bellepopups-test-frame-host></div>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Build a form URL.
	 *
	 * @param int  $campaign_id Campaign id.
	 * @param bool $saved Saved.
	 */
	private function get_form_url( int $campaign_id, bool $saved ): string {
		$args = array(
			'page'   => 'bellepopups-campaigns',
			'action' => $campaign_id > 0 ? 'edit' : 'new',
		);

		if ( $campaign_id > 0 ) {
			$args['campaign_id'] = $campaign_id;
		}

		if ( $saved ) {
			$args['saved'] = 1;
		}

		return admin_url( add_query_arg( $args, 'admin.php' ) );
	}

	/**
	 * Return the minimal successful AJAX payload.
	 *
	 * @param int    $campaign_id Campaign id.
	 * @param string $status Server-owned status.
	 * @param bool   $is_new Whether the request created a draft.
	 */
	private function send_global_save_success( int $campaign_id, string $status, bool $is_new ): void {
		wp_send_json_success(
			array(
				'campaign_id' => $campaign_id,
				'edit_url'    => $this->get_form_url( $campaign_id, false ),
				'status'      => $status,
				'message'     => $is_new ? __( 'Draft saved.', 'bellepopups' ) : __( 'Changes saved.', 'bellepopups' ),
			)
		);
	}

	/**
	 * Read one idempotent draft result without trusting a malformed transient value.
	 *
	 * @param string $request_key Draft request key.
	 */
	private function get_global_save_campaign_id( string $request_key ): int {
		$value = get_transient( $request_key );

		return is_scalar( $value ) ? absint( $value ) : 0;
	}

	/**
	 * Render bottom navigation between editor steps.
	 *
	 * @param bool $has_previous Whether to show the previous button.
	 * @param bool $has_next     Whether to show the next button.
	 */
	private function render_step_navigation( bool $has_previous, bool $has_next ): void {
		$classes = array( 'bellepopups-step-navigation' );

		if ( ! $has_previous ) {
			$classes[] = 'bellepopups-step-navigation--next-only';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-bellepopups-step-navigation>
			<?php
			if ( $has_previous ) {
				$this->render_step_navigation_button( 'previous' );
			}

			if ( $has_next ) {
				$this->render_step_navigation_button( 'next' );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render one editor step navigation button.
	 *
	 * @param string $direction Direction, previous or next.
	 */
	private function render_step_navigation_button( string $direction ): void {
		$is_previous = 'previous' === $direction;
		$classes     = $is_previous ? 'button bellepopups-button-secondary bellepopups-step-navigation__button' : 'button button-primary bellepopups-button-primary bellepopups-step-navigation__button';
		$label       = $is_previous ? __( 'Previous', 'bellepopups' ) : __( 'Next', 'bellepopups' );
		$aria_label  = $is_previous ? __( 'Go to the previous step', 'bellepopups' ) : __( 'Go to the next step', 'bellepopups' );
		?>
		<button type="button" class="<?php echo esc_attr( $classes ); ?>" data-bellepopups-step-nav="<?php echo esc_attr( $direction ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>">
			<?php echo esc_html( $label ); ?>
		</button>
		<?php
	}

	/**
	 * Render the grouped location picker while keeping the existing page_ids field name.
	 *
	 * @param array<string, array{label:string,items:\WP_Post[]}> $location_groups Location groups.
	 * @param int[]                                               $selected_ids Selected ids.
	 */
	private function render_location_picker( array $location_groups, array $selected_ids ): void {
		$selected_ids = $this->display_rules_service->sanitize_page_ids( $selected_ids );
		$first_type   = array_key_first( $location_groups );
		$picker_id    = wp_unique_id( 'bellepopups-location-picker-' );
		?>
		<div class="bellepopups-field bellepopups-field--locations" data-bellepopups-page-rule-field data-bellepopups-location-picker>
			<div class="bellepopups-location-picker__header">
				<span class="bellepopups-location-picker__label"><?php echo esc_html__( 'Specific locations', 'bellepopups' ); ?></span>
				<span data-bellepopups-location-count>
					<?php
					printf(
						/* translators: %d: selected location count. */
						esc_html( _n( '%d selected', '%d selected', count( $selected_ids ), 'bellepopups' ) ),
						esc_html( (string) count( $selected_ids ) )
					);
					?>
				</span>
			</div>
			<p class="description"><?php echo esc_html__( 'Search and select the pages, posts, or content where this rule should apply.', 'bellepopups' ); ?></p>

			<div class="bellepopups-location-picker__summary">
				<button type="button" class="button bellepopups-button-secondary bellepopups-location-picker__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $picker_id ); ?>-panel" data-bellepopups-location-toggle <?php disabled( empty( $location_groups ) ); ?>>
					<?php echo esc_html( count( $selected_ids ) > 0 ? __( 'Edit locations', 'bellepopups' ) : __( 'Select locations', 'bellepopups' ) ); ?>
				</button>
				<div class="bellepopups-location-picker__selected" data-bellepopups-location-selected aria-live="polite"></div>
				<div class="bellepopups-location-picker__hidden" data-bellepopups-location-hidden>
					<?php foreach ( $selected_ids as $selected_id ) : ?>
						<input type="hidden" name="page_ids[]" value="<?php echo esc_attr( (string) $selected_id ); ?>" />
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( ! empty( $location_groups ) ) : ?>
				<div class="bellepopups-location-picker__backdrop" hidden data-bellepopups-location-backdrop></div>
				<div class="bellepopups-location-picker__dialog" id="<?php echo esc_attr( $picker_id ); ?>-panel" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $picker_id ); ?>-panel-title" hidden data-bellepopups-location-panel-root>
					<div class="bellepopups-location-picker__panel-head">
						<div>
							<h3 id="<?php echo esc_attr( $picker_id ); ?>-panel-title"><?php echo esc_html__( 'Select locations', 'bellepopups' ); ?></h3>
							<span data-bellepopups-location-temp-count></span>
						</div>
						<button type="button" class="bellepopups-location-picker__close" aria-label="<?php echo esc_attr__( 'Close location selector', 'bellepopups' ); ?>" data-bellepopups-location-close>&times;</button>
					</div>
					<div class="bellepopups-location-picker__body">
			<div class="bellepopups-location-picker__search">
				<label class="screen-reader-text" for="<?php echo esc_attr( $picker_id ); ?>-search"><?php echo esc_html__( 'Search location', 'bellepopups' ); ?></label>
				<input id="<?php echo esc_attr( $picker_id ); ?>-search" type="search" value="" placeholder="<?php echo esc_attr__( 'Search location...', 'bellepopups' ); ?>" data-bellepopups-location-search autocomplete="off" />
			</div>

				<div class="bellepopups-location-picker__tabs" role="tablist" aria-label="<?php echo esc_attr__( 'Content types', 'bellepopups' ); ?>">
					<?php foreach ( $location_groups as $post_type => $group ) : ?>
						<?php $is_active = $post_type === $first_type; ?>
						<button type="button" class="bellepopups-location-picker__tab <?php echo $is_active ? 'is-active' : ''; ?>" id="bellepopups-location-tab-<?php echo esc_attr( $post_type ); ?>" role="tab" aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>" aria-controls="bellepopups-location-panel-<?php echo esc_attr( $post_type ); ?>" data-bellepopups-location-tab="<?php echo esc_attr( $post_type ); ?>">
							<?php echo esc_html( $group['label'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="bellepopups-location-picker__selected bellepopups-location-picker__selected--temporary" hidden></div>

				<div class="bellepopups-location-picker__panels">
					<?php foreach ( $location_groups as $post_type => $group ) : ?>
						<?php $is_active = $post_type === $first_type; ?>
						<div class="bellepopups-location-picker__panel <?php echo $is_active ? 'is-active' : ''; ?>" id="bellepopups-location-panel-<?php echo esc_attr( $post_type ); ?>" role="tabpanel" aria-labelledby="bellepopups-location-tab-<?php echo esc_attr( $post_type ); ?>" <?php echo $is_active ? '' : 'hidden'; ?> data-bellepopups-location-panel="<?php echo esc_attr( $post_type ); ?>">
							<?php foreach ( $group['items'] as $item ) : ?>
								<?php
								$item_id    = absint( $item->ID );
								$item_title = '' !== trim( $item->post_title ) ? $item->post_title : sprintf(
									/* translators: %d: content id. */
									__( 'Content #%d', 'bellepopups' ),
									$item_id
								);
								$search_text = strtolower( remove_accents( $item_title . ' ' . $group['label'] ) );
								?>
								<label class="bellepopups-location-picker__item" data-bellepopups-location-item data-bellepopups-location-title="<?php echo esc_attr( $search_text ); ?>" data-bellepopups-location-label="<?php echo esc_attr( $item_title ); ?>" data-bellepopups-location-type="<?php echo esc_attr( $group['label'] ); ?>">
									<input type="checkbox" value="<?php echo esc_attr( (string) $item_id ); ?>" data-bellepopups-location-checkbox <?php checked( in_array( $item_id, $selected_ids, true ), true ); ?> />
									<span><?php echo esc_html( $item_title ); ?></span>
									<small><?php echo esc_html( $group['label'] ); ?></small>
								</label>
							<?php endforeach; ?>
							<p class="bellepopups-location-picker__empty" data-bellepopups-location-empty hidden>
								<?php echo esc_html__( 'No results in this content type.', 'bellepopups' ); ?>
							</p>
						</div>
					<?php endforeach; ?>
				</div>
					</div>
					<div class="bellepopups-location-picker__footer">
						<button type="button" class="button bellepopups-button-secondary" data-bellepopups-location-cancel><?php echo esc_html__( 'Cancel', 'bellepopups' ); ?></button>
						<button type="button" class="button button-primary bellepopups-button-primary" data-bellepopups-location-apply><?php echo esc_html__( 'Apply selection', 'bellepopups' ); ?></button>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get a scalar string value from form data.
	 *
	 * @param array<string, mixed> $data Form data.
	 * @param string               $key Data key.
	 * @param string               $fallback Fallback value.
	 */
	private function get_string_form_value( array $data, string $key, string $fallback = '' ): string {
		$value = $data[ $key ] ?? $fallback;

		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * Get a non-negative integer value from form data.
	 *
	 * @param array<string, mixed> $data Form data.
	 * @param string               $key Data key.
	 */
	private function get_integer_form_value( array $data, string $key ): int {
		$value = $data[ $key ] ?? 0;

		return is_scalar( $value ) ? absint( $value ) : 0;
	}

	/**
	 * Get button summary text for the final review.
	 *
	 * @param array<string, mixed>                 $data Form data.
	 * @param array<string, array<string, string>> $button_radii Button radius labels.
	 */
	private function get_button_summary_for_form( array $data, array $button_radii ): string {
		if ( empty( $data['button_enabled'] ) ) {
			return __( 'No button', 'bellepopups' );
		}

		$text = trim( $this->get_string_form_value( $data, 'button_text' ) );
		if ( '' === $text ) {
			$text = __( 'Book appointment', 'bellepopups' );
		}

		$radius       = $this->get_string_form_value( $data, 'button_radius', VisualStyleService::DEFAULT_BUTTON_RADIUS );
		$radius_label = $button_radii[ $radius ]['label'] ?? __( 'Button', 'bellepopups' );

		return sprintf(
			/* translators: 1: button shape, 2: button text. */
			__( '%1$s · %2$s', 'bellepopups' ),
			$radius_label,
			$text
		);
	}

	/**
	 * Get schedule summary text for the final review.
	 *
	 * @param array<string, mixed> $data Form data.
	 */
	private function get_schedule_summary_for_form( array $data ): string {
		$start = $this->format_date_for_display( $this->get_string_form_value( $data, 'start_date' ) );
		$end   = $this->format_date_for_display( $this->get_string_form_value( $data, 'end_date' ) );

		if ( '' === $start && '' === $end ) {
			return __( 'From now, no end date', 'bellepopups' );
		}

		if ( '' !== $start && '' !== $end ) {
			return sprintf(
				/* translators: 1: start date, 2: end date. */
				__( 'From %1$s to %2$s', 'bellepopups' ),
				$start,
				$end
			);
		}

		if ( '' !== $start ) {
			return sprintf(
				/* translators: %s: campaign start date. */
				__( 'From %s', 'bellepopups' ),
				$start
			);
		}

		return sprintf(
			/* translators: %s: end date. */
			__( 'Until %s', 'bellepopups' ),
			$end
		);
	}

	/**
	 * Format an ISO date for the admin form using the site's date format.
	 *
	 * @param string $date Date in YYYY-MM-DD format.
	 */
	private function format_date_for_display( string $date ): string {
		if ( '' === $date ) {
			return '';
		}

		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches ) ) {
			return $date;
		}

		if ( ! checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ) {
			return '';
		}

		$timestamp = (int) gmmktime( 12, 0, 0, (int) $matches[2], (int) $matches[3], (int) $matches[1] );
		$format    = get_option( 'date_format' );
		$display   = wp_date( is_string( $format ) && '' !== $format ? $format : 'F j, Y', $timestamp );

		return is_string( $display ) ? $display : $date;
	}

	/**
	 * Get quick button text suggestions.
	 *
	 * @return string[]
	 */
	private function get_cta_suggestions(): array {
		return array(
			__( 'Book appointment', 'bellepopups' ),
			__( 'Request information', 'bellepopups' ),
			__( 'View services', 'bellepopups' ),
			__( 'View treatments', 'bellepopups' ),
			__( 'Buy gift card', 'bellepopups' ),
			__( 'View course', 'bellepopups' ),
			__( 'Request assessment', 'bellepopups' ),
			__( 'Contact', 'bellepopups' ),
		);
	}
	/**
	 * Get current form data.
	 *
	 * @param ?Campaign $campaign Campaign.
	 * @return array<string, mixed>
	 */
	private function get_campaign_data( ?Campaign $campaign ): array {
		if ( $campaign ) {
			return array(
				'title'                   => $campaign->get_title(),
				'type'                    => $campaign->get_type(),
				'status'                  => $campaign->get_status(),
				'message'                 => $campaign->get_message(),
				'top_label'               => $campaign->get_top_label(),
				'highlight_text'          => $campaign->get_highlight_text(),
				'highlight_size'          => $campaign->get_highlight_size(),
				'highlight_color'         => $campaign->get_highlight_color(),
				'highlight_weight'        => $campaign->get_highlight_weight(),
				'button_text'             => $campaign->get_button_text(),
				'button_url'              => $campaign->get_button_url(),
				'button_target'           => $campaign->get_button_target(),
				'button_enabled'          => $campaign->is_button_enabled(),
				'display_scope'           => $campaign->get_display_scope(),
				'page_ids'                => $campaign->get_page_ids(),
				'trigger_type'            => $campaign->get_trigger_type(),
				'device_scope'            => $campaign->get_device_scope(),
				'delay_seconds'           => $campaign->get_delay_seconds(),
				'scroll_percent'          => $campaign->get_scroll_percent(),
				'frequency_type'          => $campaign->get_frequency_type(),
				'frequency_days'          => $campaign->get_frequency_days(),
				'bg_color'                => $campaign->get_bg_color(),
				'title_color'             => $campaign->get_title_color(),
				'text_color'              => $campaign->get_text_color(),
				'accent_color'            => $campaign->get_accent_color(),
				'button_text_color'       => $campaign->get_button_text_color(),
				'close_color'             => $campaign->get_close_color(),
				'corner_style'            => $campaign->get_corner_style(),
				'campaign_format'         => $campaign->get_campaign_format(),
				'button_radius'           => $campaign->get_button_radius(),
				'style_preset'            => $campaign->get_style_preset(),
				'spacing_preset'          => $campaign->get_spacing_preset(),
				'typography_preset'       => $campaign->get_typography_preset(),
				'animation'               => $campaign->get_animation(),
				'text_alignment'          => $campaign->get_text_alignment(),
				'start_date'              => $campaign->get_start_date(),
				'end_date'                => $campaign->get_end_date(),
				'image_id'                => $campaign->get_image_id(),
				'image_layout'            => $campaign->get_image_layout(),
				'image_position'          => $campaign->get_image_position(),
				'image_position_x'        => $campaign->get_image_position_x(),
				'image_position_y'        => $campaign->get_image_position_y(),
				'image_frame_size'        => $campaign->get_image_frame_size(),
				'mobile_image_height'     => $campaign->get_mobile_image_height(),
				'mobile_image_position_x' => $campaign->get_mobile_image_position_x(),
				'mobile_image_position_y' => $campaign->get_mobile_image_position_y(),
				'image_overlay'           => $campaign->get_image_overlay(),
				'image_overlay_color'     => $campaign->get_image_overlay_color(),
				'trust_text'              => $campaign->get_trust_text(),
			);
		}
		$style_presets      = $this->visual_style_service->get_style_presets();
		$new_campaign_style = $style_presets[ VisualStyleService::DEFAULT_STYLE_PRESET ]['values'];
		$defaults           = array(
			'title'                   => '',
			'type'                    => CampaignTypeService::DEFAULT_TYPE,
			'status'                  => CampaignStatusService::DEFAULT_STATUS,
			'message'                 => '',
			'top_label'               => '',
			'highlight_text'          => '',
			'highlight_size'          => VisualStyleService::DEFAULT_HIGHLIGHT_SIZE,
			'highlight_color'         => $new_campaign_style['accent_color'],
			'highlight_weight'        => VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT,
			'button_text'             => '',
			'button_url'              => '',
			'button_target'           => 'same',
			'button_enabled'          => true,
			'display_scope'           => DisplayRulesService::DEFAULT_SCOPE,
			'page_ids'                => array(),
			'trigger_type'            => DisplayTimingService::DEFAULT_TRIGGER,
			'device_scope'            => DeviceRulesService::DEFAULT_SCOPE,
			'delay_seconds'           => DisplayTimingService::DEFAULT_DELAY,
			'scroll_percent'          => DisplayTimingService::DEFAULT_SCROLL,
			'frequency_type'          => FrequencyService::DEFAULT_TYPE,
			'frequency_days'          => FrequencyService::DEFAULT_DAYS,
			'bg_color'                => $new_campaign_style['bg_color'],
			'title_color'             => $new_campaign_style['title_color'],
			'text_color'              => $new_campaign_style['text_color'],
			'accent_color'            => $new_campaign_style['accent_color'],
			'button_text_color'       => $new_campaign_style['button_text_color'],
			'close_color'             => $new_campaign_style['close_color'],
			'corner_style'            => $new_campaign_style['corner_style'],
			'campaign_format'         => VisualStyleService::DEFAULT_CAMPAIGN_FORMAT,
			'button_radius'           => $new_campaign_style['button_radius'],
			'style_preset'            => VisualStyleService::DEFAULT_STYLE_PRESET,
			'spacing_preset'          => VisualStyleService::DEFAULT_SPACING_PRESET,
			'typography_preset'       => VisualStyleService::DEFAULT_TYPOGRAPHY_PRESET,
			'animation'               => VisualStyleService::DEFAULT_ANIMATION,
			'text_alignment'          => VisualStyleService::DEFAULT_TEXT_ALIGNMENT,
			'start_date'              => ScheduleService::DEFAULT_START_DATE,
			'end_date'                => ScheduleService::DEFAULT_END_DATE,
			'image_id'                => CampaignImageService::DEFAULT_IMAGE_ID,
			'image_layout'            => CampaignImageService::DEFAULT_LAYOUT,
			'image_position'          => CampaignImageService::DEFAULT_POSITION,
			'image_position_x'        => CampaignImageService::DEFAULT_POSITION_X,
			'image_position_y'        => CampaignImageService::DEFAULT_POSITION_Y,
			'image_frame_size'        => ImageFramingService::DEFAULT_DESKTOP_FRAME_SIZE,
			'mobile_image_height'     => null,
			'mobile_image_position_x' => null,
			'mobile_image_position_y' => null,
			'image_overlay'           => $new_campaign_style['image_overlay'],
			'image_overlay_color'     => CampaignImageService::DEFAULT_OVERLAY_COLOR,
			'trust_text'              => '',
		);
		return $defaults;
	}

	/**
	 * Build the editor's initial campaign model without persisting it.
	 *
	 * @param int                  $campaign_id Campaign id.
	 * @param array<string, mixed> $data Current form data.
	 */
	private function create_preview_campaign( int $campaign_id, array $data ): Campaign {
		return new Campaign(
			$campaign_id,
			$this->get_string_form_value( $data, 'title' ),
			$this->type_service->normalize( $data['type'] ?? '' ),
			$this->status_service->normalize( $data['status'] ?? '' ),
			$this->get_string_form_value( $data, 'message' ),
			$this->get_string_form_value( $data, 'top_label' ),
			$this->get_string_form_value( $data, 'button_text' ),
			$this->get_string_form_value( $data, 'button_url' ),
			$this->get_string_form_value( $data, 'button_target', 'same' ),
			! empty( $data['button_enabled'] ),
			'',
			$this->display_rules_service->normalize_scope( $data['display_scope'] ?? '' ),
			$this->display_rules_service->sanitize_page_ids( $data['page_ids'] ?? array() ),
			$this->display_timing_service->normalize_trigger( $data['trigger_type'] ?? '' ),
			$this->get_integer_form_value( $data, 'delay_seconds' ),
			$this->get_integer_form_value( $data, 'scroll_percent' ),
			$this->frequency_service->normalize_type( $data['frequency_type'] ?? '' ),
			$this->get_integer_form_value( $data, 'frequency_days' ),
			$this->visual_style_service->normalize_bg_color( $data['bg_color'] ?? '' ),
			$this->visual_style_service->normalize_text_color( $data['text_color'] ?? '' ),
			$this->visual_style_service->normalize_accent_color( $data['accent_color'] ?? '' ),
			$this->visual_style_service->normalize_button_text_color( $data['button_text_color'] ?? '' ),
			$this->visual_style_service->normalize_close_color( $data['close_color'] ?? '' ),
			$this->visual_style_service->normalize_corner_style( $data['corner_style'] ?? '' ),
			$this->visual_style_service->normalize_campaign_format( $data['campaign_format'] ?? '' ),
			$this->visual_style_service->normalize_button_radius( $data['button_radius'] ?? '' ),
			$this->get_string_form_value( $data, 'start_date' ),
			$this->get_string_form_value( $data, 'end_date' ),
			$this->device_rules_service->normalize_scope( $data['device_scope'] ?? '' ),
			$this->get_integer_form_value( $data, 'image_id' ),
			$this->campaign_image_service->normalize_layout_for_type( $data['image_layout'] ?? '', $data['type'] ?? '' ),
			$this->campaign_image_service->normalize_position( $data['image_position'] ?? '' ),
			$this->campaign_image_service->normalize_position_x( $data['image_position_x'] ?? 50 ),
			$this->campaign_image_service->normalize_position_y( $data['image_position_y'] ?? 50 ),
			$this->campaign_image_service->normalize_overlay( $data['image_overlay'] ?? 0 ),
			$this->campaign_image_service->normalize_overlay_color( $data['image_overlay_color'] ?? '' ),
			$this->get_string_form_value( $data, 'trust_text' ),
			$this->visual_style_service->normalize_title_color( $data['title_color'] ?? ( $data['text_color'] ?? '' ) ),
			$this->image_framing_service->normalize_desktop_frame_size( $data['image_frame_size'] ?? ImageFramingService::DEFAULT_DESKTOP_FRAME_SIZE ),
			$this->image_framing_service->normalize_optional_mobile_height( $data['mobile_image_height'] ?? null ),
			$this->image_framing_service->normalize_optional_position( $data['mobile_image_position_x'] ?? null ),
			$this->image_framing_service->normalize_optional_position( $data['mobile_image_position_y'] ?? null ),
			$this->visual_style_service->normalize_style_preset( $data['style_preset'] ?? VisualStyleService::DEFAULT_STYLE_PRESET ),
			$this->visual_style_service->normalize_spacing_preset( $data['spacing_preset'] ?? VisualStyleService::DEFAULT_SPACING_PRESET ),
			$this->visual_style_service->normalize_typography_preset( $data['typography_preset'] ?? VisualStyleService::DEFAULT_TYPOGRAPHY_PRESET ),
			$this->visual_style_service->normalize_animation( $data['animation'] ?? VisualStyleService::DEFAULT_ANIMATION ),
			$this->get_string_form_value( $data, 'highlight_text' ),
			$this->visual_style_service->normalize_highlight_size( $data['highlight_size'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_SIZE ),
			$this->visual_style_service->normalize_highlight_color( $data['highlight_color'] ?? ( $data['accent_color'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_COLOR ) ),
			$this->visual_style_service->normalize_highlight_weight( $data['highlight_weight'] ?? VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT ),
			$this->visual_style_service->normalize_text_alignment( $data['text_alignment'] ?? VisualStyleService::DEFAULT_TEXT_ALIGNMENT )
		);
	}

	/**
	 * Render success or error messages.
	 *
	 * @param string[] $errors Errors.
	 */
	private function render_messages( array $errors ): void {
		if ( '1' === filter_input( INPUT_GET, 'saved', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ) {
			?>
			<div class="notice notice-success bellepopups-notice">
				<p><?php echo esc_html__( 'Campaign saved successfully.', 'bellepopups' ); ?></p>
			</div>
			<?php
		}


		if ( empty( $errors ) ) {
			return;
		}
		?>
		<div class="notice notice-error bellepopups-notice">
			<?php foreach ( $errors as $error ) : ?>
				<p><?php echo esc_html( $error ); ?></p>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render an invalid campaign state.
	 */
	private function render_missing_campaign(): void {
		?>
		<div class="wrap bellepopups-admin bellepopups-admin--form">
			<div class="bellepopups-empty bellepopups-empty--compact">
				<h1><?php echo esc_html__( 'Campaign not found', 'bellepopups' ); ?></h1>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: product brand name. */
							__( 'The campaign you are trying to edit does not exist or does not belong to %s.', 'bellepopups' ),
							BELLEPOPUPS_BRAND_NAME
						)
					);
					?>
				</p>
				<a class="button bellepopups-button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=bellepopups-campaigns' ) ); ?>">
					<?php echo esc_html__( 'Back to My popups', 'bellepopups' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Store temporary form feedback for the current user.
	 *
	 * @param array<string, mixed> $flash Flash data.
	 */
	private function set_flash( array $flash ): void {
		set_transient( $this->get_flash_key(), $flash, MINUTE_IN_SECONDS );
	}

	/**
	 * Read and clear temporary form feedback.
	 *
	 * @return array<string, mixed>
	 */
	private function get_flash(): array {
		$key   = $this->get_flash_key();
		$flash = get_transient( $key );

		delete_transient( $key );

		return is_array( $flash ) ? $flash : array();
	}

	/**
	 * Get a user-scoped transient key for form feedback.
	 */
	private function get_flash_key(): string {
		return 'bellepopups_form_' . get_current_user_id();
	}
}
