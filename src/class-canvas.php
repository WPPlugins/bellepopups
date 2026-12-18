<?php
namespace BellePopups;
defined( 'ABSPATH' ) || exit;

final class Canvas {
	const RULES = array( 'display_scope', 'page_ids', 'device_scope', 'trigger_type', 'delay_seconds', 'scroll_percent', 'frequency_type', 'frequency_days', 'start_date', 'end_date' );
	const DRAFT = '_bellepopups_canvas_pending';
	const KEY = '_bellepopups_canvas';

	public static function read( $id ) {
		$model = $id ? get_post_meta( $id, self::KEY, true ) : null;
		// Only replace the retired default in earlier canvas versions.
		if ( is_array( $model ) && ! isset( $model['palette'] ) ) {
			if ( '#142d30' === $model['overlay'] ) {
				$model['overlay'] = '#353535';
			}
			foreach ( $model['blocks'] as &$block ) {
				if ( 'text' === $block['kind'] && '#142d30' === $block['color'] ) {
					$block['color'] = '#353535';
				}
			}
			unset( $block );
		}
		return $model;
	}

	private static function button_contrast( $background ) {
		$luminance = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $index => $weight ) {
			$channel = hexdec( substr( $background, 1 + 2 * $index, 2 ) ) / 255;
			$linear  = $channel <= 0.04045 ? $channel / 12.92 : ( ( $channel + 0.055 ) / 1.055 ) ** 2.4;
			$luminance += $weight * $linear;
		}
		return ( $luminance + 0.05 ) ** 2 > 0.0525 ? '#000000' : '#ffffff';
	}

	private static function color( $value, $default ) {
		return is_string( $value ) && preg_match( '/^#[a-f0-9]{6}$/iD', $value ) ? $value : $default;
	}

	private const FORMATS = array( 'original' => 'auto', 'square' => '1 / 1', 'landscape' => '3 / 2', 'wide' => '2 / 1', 'portrait' => '4 / 5' );

	private static function decoration( array $block ): array {
		return array(
			'borderOn'      => true === ( $block['borderOn'] ?? false ),
			'borderWidth'   => min( 16, max( 1, (int) ( $block['borderWidth'] ?? 2 ) ) ),
			'borderColor'   => self::color( $block['borderColor'] ?? '', '#333333' ),
			'shadowOn'      => true === ( $block['shadowOn'] ?? false ),
			'shadowColor'   => self::color( $block['shadowColor'] ?? '', '#000000' ),
			'shadowOpacity' => min( 100, max( 0, (int) ( $block['shadowOpacity'] ?? 22 ) ) ),
			'shadowBlur'    => min( 48, max( 0, (int) ( $block['shadowBlur'] ?? 16 ) ) ),
			'shadowX'       => min( 32, max( -32, (int) ( $block['shadowX'] ?? 0 ) ) ),
			'shadowY'       => min( 32, max( -32, (int) ( $block['shadowY'] ?? 5 ) ) ),
		);
	}

	private static function crops( array $block ): array {
		$result = array();
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			$frame = $block['crop'][ $device ] ?? array();
			$format = $frame['format'] ?? 'original';
			$result[ $device ] = array(
				'format' => is_string( $format ) && isset( self::FORMATS[ $format ] ) ? $format : 'original',
				'x' => max( 0, min( 100, (int) ( $frame['x'] ?? 50 ) ) ),
				'y' => max( 0, min( 100, (int) ( $frame['y'] ?? 50 ) ) ),
			);
		}
		return $result;
	}

	private static function alignment( array $block, string $key ): string {
		$fallback = 'text' === ( $block['kind'] ?? '' ) ? 'left' : 'center';
		$base = $block['align'] ?? $fallback;
		$value = 'image' !== ( $block['kind'] ?? '' ) ? ( $block[ $key ] ?? $base ) : $base;
		return in_array( $value, array( 'left', 'center', 'right' ), true ) ? $value : $fallback;
	}

	private static function weight( array $block ): int {
		$legacy = ! empty( $block['bold'] ) ? 700 : 400;
		$value = (int) ( $block['weight'] ?? $legacy );
		return (int) ( 100 * round( min( 900, max( 100, $value ) ) / 100 ) );
	}

	private static function motion( array $input, string $key, string $fallback ): string {
		$value = $input[ $key ] ?? $fallback;
		return in_array( $value, array( 'none', 'fade', 'zoom', 'top', 'bottom', 'left', 'right' ), true ) ? $value : $fallback;
	}

	public static function clean( array $input ): array {
		$model = array(
			'palette' => 2,
			'manualSpace' => ! empty( $input['manualSpace'] ) || empty( $input['blocks'] ),
			'entry' => self::motion( $input, 'entry', 'fade' ),
			'exit' => self::motion( $input, 'exit', 'none' ),
			'entryMs' => min( 1200, max( 100, (int) ( $input['entryMs'] ?? 350 ) ) ),
			'exitMs' => min( 1200, max( 100, (int) ( $input['exitMs'] ?? 250 ) ) ),
			'overlay' => self::color( $input['overlay'] ?? '', '#353535' ),
			'opacity' => min( 100, max( 0, (int) ( $input['opacity'] ?? 50 ) ) ),
			'radius' => min( 48, max( 0, (int) ( $input['radius'] ?? 18 ) ) ),
			'closeColor' => self::color( $input['closeColor'] ?? '', '#404040' ),
			'closeSize' => min( 40, max( 16, (int) ( $input['closeSize'] ?? 24 ) ) ),
			'paper' => self::color( $input['paper'] ?? '', '#ffffff' ),
			'side' => ( $input['side'] ?? '' ) === 'right' ? 'right' : 'left',
			'desktopSide' => in_array( $input['desktopSide'] ?? '', array( 'left', 'right', 'stack' ), true ) ? $input['desktopSide'] : ( 'right' === ( $input['side'] ?? '' ) ? 'right' : 'left' ),
			'tabletSide' => in_array( $input['tabletSide'] ?? '', array( 'left', 'right', 'stack' ), true ) ? $input['tabletSide'] : ( 'right' === ( $input['side'] ?? '' ) ? 'right' : 'left' ),
			'blocks' => array(),
		);
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			$base = 'mobile' === $device ? 20 : 32;
			$model[ $device ] = array(
				'pad' => min( 64, max( 0, (int) ( $input[ $device ]['pad'] ?? $base ) ) ),
				'gap' => min( 64, max( 0, (int) ( $input[ $device ]['gap'] ?? 18 ) ) ),
				'ratio' => min( 75, max( 25, (int) ( $input[ $device ]['ratio'] ?? 50 ) ) ),
			);
		}
		foreach ( (array) ( $input['blocks'] ?? array() ) as $b ) {
			if ( ! is_array( $b ) || ! in_array( $b['kind'] ?? '', array( 'text', 'image', 'button', 'spacer' ), true ) ) {
				continue;
			}
			if ( 'spacer' === $b['kind'] ) {
				$space = array( 'kind' => 'spacer' );
				foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
					$key = $device . 'Space';
					$space[ $key ] = min( 160, max( 0, (int) ( $b[ $key ] ?? 12 ) ) );
				}
				$model['manualSpace'] = true;
				$model['blocks'][] = $space;
				continue;
			}
			$id = absint( $b['id'] ?? 0 );
			$background = self::color( $b['bg'] ?? '', '#142d30' );
			$color = self::color( $b['color'] ?? '', '' );
			if ( '' === $color ) {
				$color = 'button' === $b['kind'] ? self::button_contrast( $background ) : '#353535';
			}
			$model['blocks'][] = array(
				'kind' => $b['kind'],
				'action' => 'close' === ( $b['action'] ?? '' ) ? 'close' : 'link',
				'round' => min( 60, max( 0, (int) ( $b['round'] ?? 8 ) ) ),
				'padX' => min( 56, max( 0, (int) ( $b['padX'] ?? 20 ) ) ),
				'padY' => min( 40, max( 0, (int) ( $b['padY'] ?? 12 ) ) ),
				'text' => 'image' === $b['kind'] ? '' : sanitize_textarea_field( $b['text'] ?? '' ),
				'color' => $color,
				'bg' => $background,
				'size' => min( 60, max( 12, (int) ( $b['size'] ?? 18 ) ) ),
				'desktopSize' => min( 60, max( 12, (int) ( $b['desktopSize'] ?? $b['size'] ?? 18 ) ) ),
				'tabletSize' => min( 60, max( 12, (int) ( $b['tabletSize'] ?? $b['size'] ?? 18 ) ) ),
				'weight' => self::weight( $b ),
				'lineHeight' => min( 180, max( 80, (int) ( $b['lineHeight'] ?? 135 ) ) ),
				'radius' => min( 100, max( 0, (int) ( $b['radius'] ?? 9 ) ) ),
				'align' => self::alignment( $b, 'align' ),
				'desktopAlign' => self::alignment( $b, 'desktopAlign' ),
				'tabletAlign' => self::alignment( $b, 'tabletAlign' ),
				'mobileAlign' => self::alignment( $b, 'mobileAlign' ),
				'href' => 'button' === $b['kind'] && 'close' !== ( $b['action'] ?? '' ) && is_string( $b['href'] ?? null ) ? esc_url_raw( $b['href'], array( 'https', 'http' ) ) : '',
				'id' => wp_attachment_is_image( $id ) ? $id : 0,
				'crop' => 'image' === $b['kind'] ? self::crops( $b ) : array(),
				'desktopWidth' => min( 100, max( 20, (int) ( $b['desktopWidth'] ?? $b['width'] ?? 100 ) ) ),
				'tabletWidth' => min( 100, max( 20, (int) ( $b['tabletWidth'] ?? $b['width'] ?? 100 ) ) ),
				'width' => min( 100, max( 20, (int) ( $b['width'] ?? 100 ) ) ),
			) + ( 'image' === $b['kind'] ? self::decoration( $b ) : array() );
		}
		return $model;
	}

	public static function editor( $id, $data, $model, $groups ) {
		$model = self::clean( $model ?: array() );
		foreach ( $model['blocks'] as &$block ) {
			if ( 'spacer' === $block['kind'] ) {
				continue;
			}
			$block['alt'] = $block['id'] ? get_post_meta( $block['id'], '_wp_attachment_image_alt', true ) : '';
			$source = $block['id'] ? wp_get_attachment_image_src( $block['id'], 'large' ) : false;
			$block['src'] = $source[0] ?? '';
			$block['intrinsicWidth'] = (int) ( $source[1] ?? 0 );
			$block['intrinsicHeight'] = (int) ( $source[2] ?? 0 );
		}
		unset( $block );
		$locations = array();
		foreach ( $groups as $group ) {
			foreach ( $group['items'] as $post ) {
				$locations[] = array( (int) $post->ID, $group['label'], $post->post_title ?: '#' . $post->ID );
			}
		}
		$config = array(
			'labels' => self::editor_labels(),
			'preview' => $id ? wp_specialchars_decode( Frontend\PreviewController::get_preview_url( $id ), ENT_QUOTES ) : '',
			'locations' => $locations,
			'pending' => $id && (bool) get_post_meta( $id, self::DRAFT, true ),
			'rules' => array_intersect_key( $data, array_flip( self::RULES ) ),
			'id' => $id, 'title' => $data['title'], 'status' => $data['status'],
			'model' => $model, 'nonce' => wp_create_nonce( 'bellepopups_canvas' ),
		);
		echo '<div id="bp-canvas" data-config="' . esc_attr( wp_json_encode( $config ) ) . '"></div>';
		wp_enqueue_script( 'bellepopups-motion', BELLEPOPUPS_URL . 'assets/js/motion.js', array(), BELLEPOPUPS_VERSION, true );
		wp_enqueue_script( 'bellepopups-canvas', BELLEPOPUPS_URL . 'assets/js/canvas.js', array( 'jquery', 'bellepopups-motion' ), BELLEPOPUPS_VERSION, true );
	}

	private static function editor_labels() {
		return array(
			'spacing' => __( 'Spacing', 'bellepopups' ),
			'close_button' => __( 'Close button', 'bellepopups' ),
			'layout' => __( 'Layout', 'bellepopups' ),
			'animations' => __( 'Animations', 'bellepopups' ),
			'text' => __( 'Text', 'bellepopups' ),
			'button' => __( 'Button', 'bellepopups' ),
			'image' => __( 'Image', 'bellepopups' ),
			'overlay' => __( 'Overlay', 'bellepopups' ),
			'popup_background' => __( 'Popup background', 'bellepopups' ),
			'preview' => __( 'Preview', 'bellepopups' ),
			'open_the_last_saved_design' => __( 'Open the last saved design', 'bellepopups' ),
			'back_to_design' => __( '‹  Back to design', 'bellepopups' ),
			'where' => __( 'Where', 'bellepopups' ),
			'location' => __( 'Location', 'bellepopups' ),
			'entire_site' => __( 'Entire site', 'bellepopups' ),
			'homepage_only' => __( 'Homepage only', 'bellepopups' ),
			'specific_pages' => __( 'Specific pages', 'bellepopups' ),
			'entire_site_except' => __( 'Entire site except…', 'bellepopups' ),
			'select_the_pages_to_exclude' => __( 'Select the pages to exclude.', 'bellepopups' ),
			'search_pages_or_posts' => __( 'Search pages or posts', 'bellepopups' ),
			'no_results' => __( 'No results', 'bellepopups' ),
			'first_50_results_refine_your_search' => __( 'First 50 results. Refine your search.', 'bellepopups' ),
			'search_incomplete_try_again' => __( 'Search incomplete. Try again.', 'bellepopups' ),
			'devices' => __( 'Devices', 'bellepopups' ),
			'all_devices' => __( 'All devices', 'bellepopups' ),
			'desktop_and_tablet' => __( 'Desktop and tablet', 'bellepopups' ),
			'mobile_only' => __( 'Mobile only', 'bellepopups' ),
			'when' => __( 'When', 'bellepopups' ),
			'show' => __( 'Show', 'bellepopups' ),
			'on_page_load' => __( 'On page load', 'bellepopups' ),
			'after_a_delay' => __( 'After a delay', 'bellepopups' ),
			'on_scroll' => __( 'On scroll', 'bellepopups' ),
			'on_button_or_link_click' => __( 'On button or link click', 'bellepopups' ),
			'seconds' => __( 'Seconds', 'bellepopups' ),
			'percentage' => __( 'Percentage', 'bellepopups' ),
			'only_shown_on_pages_that_scroll_vertically' => __( 'Only shown on pages that scroll vertically.', 'bellepopups' ),
			'paste_this_link_into_a_divi_or_wordpress_b' => __( 'Paste this link into a Divi or WordPress button.', 'bellepopups' ),
			'link_to_open_the_popup' => __( 'Link to open the popup', 'bellepopups' ),
			'copy_link' => __( 'Copy link', 'bellepopups' ),
			'link_copied' => __( 'Link copied', 'bellepopups' ),
			'press_ctrladdc_to_copy' => __( 'Press Ctrl+C to copy', 'bellepopups' ),
			'frequency' => __( 'Frequency', 'bellepopups' ),
			'every_visit' => __( 'Every visit', 'bellepopups' ),
			'once_per_session' => __( 'Once per session', 'bellepopups' ),
			'every_few_days' => __( 'Every few days', 'bellepopups' ),
			'days' => __( 'Days', 'bellepopups' ),
			'optional_dates' => __( 'Optional dates', 'bellepopups' ),
			'start_date' => __( 'Start date', 'bellepopups' ),
			'end_date' => __( 'End date', 'bellepopups' ),
			'status' => __( 'Status', 'bellepopups' ),
			'undo' => __( 'Undo', 'bellepopups' ),
			'redo' => __( 'Redo', 'bellepopups' ),
			'duplicate_popup' => __( 'Duplicate popup', 'bellepopups' ),
			'add_an_image_text_or_a_button_to_save' => __( 'Add an image, text or a button to save.', 'bellepopups' ),
			'save_draft' => __( 'Save draft', 'bellepopups' ),
			'save' => __( 'Save', 'bellepopups' ),
			'publish_changes' => __( 'Publish changes', 'bellepopups' ),
			'activate_popup' => __( 'Activate popup', 'bellepopups' ),
			'apply_and_deactivate' => __( 'Apply and deactivate', 'bellepopups' ),
			'save_settings' => __( 'Save settings', 'bellepopups' ),
			'apply_and_pause' => __( 'Apply and pause', 'bellepopups' ),
			'unsaved_changes' => __( 'Unsaved changes', 'bellepopups' ),
			'pending_draft' => __( 'Pending draft', 'bellepopups' ),
			'mobile' => __( 'Mobile', 'bellepopups' ),
			'desktop' => __( 'Desktop', 'bellepopups' ),
			'tablet' => __( 'Tablet', 'bellepopups' ),
			'maximum_of_6_elements_and_4_text_blocks_pe' => __( 'Maximum of 6 elements and 4 text blocks per popup.', 'bellepopups' ),
			'select_image' => __( 'Select image', 'bellepopups' ),
			'left' => __( 'Left', 'bellepopups' ),
			'center' => __( 'Center', 'bellepopups' ),
			'right' => __( 'Right', 'bellepopups' ),
			'exit' => __( 'Exit', 'bellepopups' ),
			'entrance' => __( 'Entrance', 'bellepopups' ),
			'no_animation' => __( 'No animation', 'bellepopups' ),
			'fade' => __( 'Fade', 'bellepopups' ),
			'zoom' => __( 'Zoom', 'bellepopups' ),
			'original' => __( 'Original', 'bellepopups' ),
			'square_1_1' => __( 'Square · 1:1', 'bellepopups' ),
			'landscape_3_2' => __( 'Landscape · 3:2', 'bellepopups' ),
			'wide_2_1' => __( 'Wide · 2:1', 'bellepopups' ),
			'portrait_4_5' => __( 'Portrait · 4:5', 'bellepopups' ),
			'border' => __( 'Border', 'bellepopups' ),
			'border_color' => __( 'Border color', 'bellepopups' ),
			'border_width' => __( 'Border width', 'bellepopups' ),
			'shadow' => __( 'Shadow', 'bellepopups' ),
			'shadow_color' => __( 'Shadow color', 'bellepopups' ),
			'intensity' => __( 'Intensity', 'bellepopups' ),
			'blur' => __( 'Blur', 'bellepopups' ),
			'horizontal_offset' => __( 'Horizontal offset', 'bellepopups' ),
			'vertical_offset' => __( 'Vertical offset', 'bellepopups' ),
			'crop' => __( 'Crop', 'bellepopups' ),
			'horizontal_position' => __( 'Horizontal position', 'bellepopups' ),
			'vertical_position' => __( 'Vertical position', 'bellepopups' ),
			'image_margin_10_px' => __( 'Image margin: 10 px', 'bellepopups' ),
			'inner_padding' => __( 'Inner padding', 'bellepopups' ),
			'gap' => __( 'Gap', 'bellepopups' ),
			'the_width_adapts_to_the_content_up_to_780_' => __( 'The width adapts to the content up to 780 px.', 'bellepopups' ),
			'image_position' => __( 'Image position', 'bellepopups' ),
			'follow_block_order' => __( 'Follow block order', 'bellepopups' ),
			'drag_the_image_between_blocks_mobile_uses_' => __( 'Drag the image between blocks. Mobile uses the same order.', 'bellepopups' ),
			'image_column' => __( 'Image column', 'bellepopups' ),
			'on_mobile_drag_elements_to_reorder_them' => __( 'On mobile, drag elements to reorder them.', 'bellepopups' ),
			'in_this_popup' => __( 'In this popup', 'bellepopups' ),
			'elements_you_add_will_appear_here' => __( 'Elements you add will appear here.', 'bellepopups' ),
			'spacer' => __( 'Spacer', 'bellepopups' ),
			'add' => __( 'Add', 'bellepopups' ),
			'learn_more' => __( 'Learn more', 'bellepopups' ),
			'your_text_here' => __( 'Your text here', 'bellepopups' ),
			'add_spacer' => __( '+ Spacer', 'bellepopups' ),
			'adding_a_spacer_replaces_automatic_gaps_wi' => __( 'Adding a spacer replaces automatic gaps with manual spacing.', 'bellepopups' ),
			'popup_settings' => __( 'Popup settings', 'bellepopups' ),
			'back' => __( '‹  Back', 'bellepopups' ),
			'close_color' => __( '× color', 'bellepopups' ),
			'close_size' => __( '× size', 'bellepopups' ),
			'color' => __( 'Color', 'bellepopups' ),
			'corner_radius' => __( 'Corner radius', 'bellepopups' ),
			'opacity' => __( 'Opacity', 'bellepopups' ),
			'height' => __( 'Height', 'bellepopups' ),
			'drag_the_spacer_or_use_the_arrows_to_move_' => __( 'Drag the spacer or use the arrows to move it. At 0 px it disappears in this view.', 'bellepopups' ),
			'change_image' => __( 'Change image', 'bellepopups' ),
			'choose_image' => __( 'Choose image', 'bellepopups' ),
			'use_image' => __( 'Use image', 'bellepopups' ),
			'width' => __( 'Width', 'bellepopups' ),
			'action' => __( 'Action', 'bellepopups' ),
			'open_link' => __( 'Open link', 'bellepopups' ),
			'close_popup' => __( 'Close popup', 'bellepopups' ),
			'link' => __( 'Link', 'bellepopups' ),
			'button_background' => __( 'Button background', 'bellepopups' ),
			'radius' => __( 'Radius', 'bellepopups' ),
			'horizontal_padding' => __( 'Horizontal padding', 'bellepopups' ),
			'vertical_padding' => __( 'Vertical padding', 'bellepopups' ),
			'text_color' => __( 'Text color', 'bellepopups' ),
			'size' => __( 'Size', 'bellepopups' ),
			'font_weight' => __( 'Font weight', 'bellepopups' ),
			'line_height' => __( 'Line height', 'bellepopups' ),
			'alignment' => __( 'Alignment', 'bellepopups' ),
			'move_up' => __( 'Move up', 'bellepopups' ),
			'move_down' => __( 'Move down', 'bellepopups' ),
			'delete' => __( 'Delete', 'bellepopups' ),
			'element_kept_because_the_image_would_excee' => __( 'Element kept because the image would exceed the height limit. Reduce its width or crop it first.', 'bellepopups' ),
			'duplicate_element' => __( 'Duplicate element', 'bellepopups' ),
			'add_spacer_below' => __( 'Add spacer below', 'bellepopups' ),
			'saving' => __( 'Saving…', 'bellepopups' ),
			'the_design_has_changed_check_it_again' => __( 'The design has changed. Check it again.', 'bellepopups' ),
			'my_popup' => __( 'My popup', 'bellepopups' ),
			'check_your_session' => __( 'Check your session', 'bellepopups' ),
			'open_inactive_copy' => __( 'Open inactive copy', 'bellepopups' ),
			'active' => __( 'Active', 'bellepopups' ),
			'paused' => __( 'Paused', 'bellepopups' ),
			'inactive' => __( 'Inactive', 'bellepopups' ),
			'draft_saved_live_site_unchanged' => __( 'Draft saved · Live site unchanged', 'bellepopups' ),
			'saved' => __( 'Saved', 'bellepopups' ),
			'could_not_save_check_your_connection' => __( 'Could not save. Check your connection.', 'bellepopups' ),
			'popup_name' => __( 'Popup name', 'bellepopups' ),
			/* translators: %s: CSS class. */
			'you_can_also_use_the_css_class_s_each_clic' => __( 'You can also use the CSS class %s. Each click opens the popup.', 'bellepopups' ),
			'reduce_text_image_size_or_spacing_before_a' => __( 'Reduce text, image size or spacing before activation.', 'bellepopups' ),
			/* translators: %s: Device names. */
			'height_limit_reached_on_s_reduce_another_e' => __( 'Height limit reached on %s. Reduce another element to make room.', 'bellepopups' ),
			'edit_or_drag' => __( 'Edit or drag', 'bellepopups' ),
			/* translators: %s: Numeric limit. */
			'maximum_of_s_characters' => __( 'Maximum of %s characters', 'bellepopups' ),
			/* translators: %s: Numeric limit. */
			'limit_s' => __( 'Limit: %s', 'bellepopups' ),
			/* translators: %s: Device names. */
			'not_activated_shorten_the_content_to_fit_o' => __( 'Not activated. Shorten the content to fit on %s.', 'bellepopups' ),
			'to_the_top' => __( 'To the top', 'bellepopups' ),
			'from_the_top' => __( 'From the top', 'bellepopups' ),
			'to_the_bottom' => __( 'To the bottom', 'bellepopups' ),
			'from_the_bottom' => __( 'From the bottom', 'bellepopups' ),
			'to_the_left' => __( 'To the left', 'bellepopups' ),
			'from_the_left' => __( 'From the left', 'bellepopups' ),
			'to_the_right' => __( 'To the right', 'bellepopups' ),
			'from_the_right' => __( 'From the right', 'bellepopups' ),
			'exit_duration' => __( 'Exit duration', 'bellepopups' ),
			'entrance_duration' => __( 'Entrance duration', 'bellepopups' ),
			'preview_exit' => __( 'Preview exit', 'bellepopups' ),
			'preview_entrance' => __( 'Preview entrance', 'bellepopups' ),
		);
	}

	public static function output( $model, $label, $links ) {
		$vars = '';
		foreach ( array( 'mobile','tablet','desktop' ) as $device ) {
			$v = $model[ $device ] ?? array();
			$vars .= sprintf( '--%1$s-pad:%2$dpx;--%1$s-gap:%3$dpx;--%1$s-ratio:%4$d;', $device, $v['pad'] ?? ( 'mobile' === $device ? 20 : 32 ), $v['gap'] ?? 18, $v['ratio'] ?? 50 );
		}
		echo '<div class="bpc-flow' . ( ! empty( $model['manualSpace'] ) ? ' bpc-tight' : '' ) . '" style="' . esc_attr( $vars ) . '" data-side="' . esc_attr( $model['side'] ?? 'left' ) . '" data-desktop-side="' . esc_attr( $model['desktopSide'] ?? $model['side'] ?? 'left' ) . '" data-tablet-side="' . esc_attr( $model['tabletSide'] ?? $model['side'] ?? 'left' ) . '" data-entry="' . esc_attr( self::motion( $model, 'entry', 'fade' ) ) . '" data-exit="' . esc_attr( self::motion( $model, 'exit', 'none' ) ) . '" data-entry-ms="' . (int) ( $model['entryMs'] ?? 350 ) . '" data-exit-ms="' . (int) ( $model['exitMs'] ?? 250 ) . '" id="' . esc_attr( $label ) . '">';
		$columns = array( 'media' => array(), 'copy' => array() );
		foreach ( $model['blocks'] as $index => $block ) {
			$columns[ 'image' === $block['kind'] ? 'media' : 'copy' ][ $index ] = $block;
		}
		foreach ( $columns as $key => $items ) {
			if ( ! $items ) {
				continue;
			}
			echo '<div class="bpc-stack bpc-' . esc_attr( $key ) . '">';
			foreach ( $items as $index => $b ) {
				if ( 'spacer' === $b['kind'] ) {
					$space_style = sprintf( '--bpc-position:%d;--space-m:%dpx;--space-t:%dpx;--space-d:%dpx;', $index, $b['mobileSpace'], $b['tabletSpace'], $b['desktopSpace'] );
					echo '<div class="bpc-item bpc-spacer" aria-hidden="true" style="' . esc_attr( $space_style ) . '"></div>';
					continue;
				}
				$style = sprintf( '--bpc-position:%d;color:%s;--bpc-mobile:%dpx;--bpc-tablet:%dpx;--bpc-desktop:%dpx;font-weight:%d;--bpc-align-desktop:%s;--bpc-align-tablet:%s;--bpc-align-mobile:%s;', $index, $b['color'], $b['size'], $b['tabletSize'] ?? $b['size'], $b['desktopSize'] ?? $b['size'], self::weight( $b ), self::alignment( $b, 'desktopAlign' ), self::alignment( $b, 'tabletAlign' ), self::alignment( $b, 'mobileAlign' ) );
				if ( 'text' === $b['kind'] ) {
					$style .= sprintf( 'line-height:%.2F;', min( 180, max( 80, (int) ( $b['lineHeight'] ?? 135 ) ) ) / 100 );
				}
				echo '<div class="bpc-item' . ( 'text' === $b['kind'] ? ' bpc-text' : '' ) . '" style="' . esc_attr( $style ) . '">';
				if ( 'image' === $b['kind'] ) {
					$image_style = sprintf(
						'--bpc-img-mobile:%d%%;--bpc-img-tablet:%d%%;--bpc-img-desktop:%d%%;--bpc-image-radius:%dpx;height:auto;',
						$b['width'], $b['tabletWidth'] ?? $b['width'], $b['desktopWidth'] ?? $b['width'], $b['radius'] ?? 9
					);
					$effect = self::decoration( $b );
					if ( $effect['borderOn'] ) {
						$image_style .= sprintf( '--bpc-image-border:%dpx solid %s;', $effect['borderWidth'], $effect['borderColor'] );
					}
					if ( $effect['shadowOn'] ) {
						$image_style .= sprintf( '--bpc-image-shadow:%dpx %dpx %dpx %s%02x;', $effect['shadowX'], $effect['shadowY'], $effect['shadowBlur'], $effect['shadowColor'], (int) round( $effect['shadowOpacity'] * 255 / 100 ) );
					}
					foreach ( self::crops( $b ) as $device => $frame ) {
						$image_style .= sprintf( '--bpc-aspect-%1$s:%2$s;--bpc-focus-%1$s:%3$d%% %4$d%%;', $device, self::FORMATS[ $frame['format'] ], $frame['x'], $frame['y'] );
					}
					echo wp_get_attachment_image( $b['id'], 'large', false, array( 'style' => $image_style ) );
				} elseif ( 'button' === $b['kind'] ) {
					$button_style = sprintf( 'background:%s;border-radius:%dpx;padding:%dpx %dpx;', $b['bg'], $b['round'] ?? 8, $b['padY'] ?? 12, $b['padX'] ?? 20 );
					if ( 'close' === ( $b['action'] ?? '' ) ) {
						echo '<button type="button" class="bpc-link" data-bellepopups-close style="' . esc_attr( $button_style ) . '">' . esc_html( $b['text'] ) . '</button>';
					} else {
						echo '<a class="bpc-link" style="' . esc_attr( $button_style ) . '"' . ( $links ? ' href="' . esc_url( $b['href'] ) . '"' : '' ) . '>' . esc_html( $b['text'] ) . '</a>';
					}
				} else {
					echo esc_html( $b['text'] );
				}
				echo '</div>';
			}
			echo '</div>';
		}
		echo '</div><button type="button" class="bpc-x" style="--bpc-x-color:' . esc_attr( self::color( $model['closeColor'] ?? '', '#404040' ) ) . ';--bpc-x-size:' . (int) min( 40, max( 16, (int) ( $model['closeSize'] ?? 24 ) ) ) . 'px" data-bellepopups-close aria-label="' . esc_attr__( 'Close', 'bellepopups' ) . '">×</button></section>';
	}
}
