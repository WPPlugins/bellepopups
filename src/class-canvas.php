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
		echo '</div><button type="button" class="bpc-x" style="--bpc-x-color:' . esc_attr( self::color( $model['closeColor'] ?? '', '#404040' ) ) . ';--bpc-x-size:' . (int) min( 40, max( 16, (int) ( $model['closeSize'] ?? 24 ) ) ) . 'px" data-bellepopups-close aria-label="Cerrar">×</button></section>';
	}
}
