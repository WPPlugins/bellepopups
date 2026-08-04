<?php
/**
 * Shared responsive image framing resolution.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

use BellePopups\Domain\Campaign;
use BellePopups\Rendering\CampaignRenderContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves one image-framing contract for every render surface.
 */
final class ImageFramingService {
	public const DEFAULT_DESKTOP_FRAME_SIZE = 44;
	public const MIN_DESKTOP_FRAME_SIZE     = 30;
	public const MAX_DESKTOP_FRAME_SIZE     = 55;
	public const DEFAULT_MOBILE_HEIGHT      = 41;
	public const MIN_MOBILE_HEIGHT          = 38;
	public const MAX_MOBILE_HEIGHT          = 60;
	public const LEGACY_MOBILE_HEIGHT_PX    = 160;
	public const MIN_MOBILE_HEIGHT_PX       = 120;
	public const MAX_MOBILE_HEIGHT_PX       = 260;
	public const STACKED_MAX_WIDTH          = 520;

	/**
	 * Image value normalization.
	 *
	 * @var CampaignImageService
	 */
	private CampaignImageService $campaign_image_service;

	/**
	 * Constructor.
	 *
	 * @param CampaignImageService $campaign_image_service Image value normalization.
	 */
	public function __construct( CampaignImageService $campaign_image_service ) {
		$this->campaign_image_service = $campaign_image_service;
	}

	/**
	 * Normalize the desktop and tablet side-frame size percentage.
	 *
	 * @param mixed $value Submitted value.
	 */
	public function normalize_desktop_frame_size( $value ): int {
		if ( ! is_scalar( $value ) || '' === trim( (string) $value ) || ! is_numeric( $value ) ) {
			return self::DEFAULT_DESKTOP_FRAME_SIZE;
		}

		return max( self::MIN_DESKTOP_FRAME_SIZE, min( self::MAX_DESKTOP_FRAME_SIZE, (int) $value ) );
	}

	/**
	 * Normalize an optional mobile height as a percentage of container width.
	 *
	 * A null value deliberately preserves the fixed 160px behavior from 0.1.1.
	 *
	 * @param mixed $value Submitted or stored value.
	 */
	public function normalize_optional_mobile_height( $value ): ?int {
		if ( null === $value || ! is_scalar( $value ) || '' === trim( (string) $value ) || ! is_numeric( $value ) ) {
			return null;
		}

		return max( self::MIN_MOBILE_HEIGHT, min( self::MAX_MOBILE_HEIGHT, (int) $value ) );
	}

	/**
	 * Normalize one optional mobile focal position.
	 *
	 * @param mixed $value Submitted or stored value.
	 */
	public function normalize_optional_position( $value ): ?int {
		if ( null === $value || ! is_scalar( $value ) || '' === trim( (string) $value ) || ! is_numeric( $value ) ) {
			return null;
		}

		return $this->campaign_image_service->normalize_position_x( $value );
	}

	/**
	 * Resolve responsive framing and CSS tokens for a campaign and render context.
	 *
	 * @param Campaign              $campaign Campaign.
	 * @param CampaignRenderContext $context Render context.
	 * @return array{
	 *     available_width:int,
	 *     layout_mode:string,
	 *     desktop:array{frame_size:int,position_x:int,position_y:int},
	 *     mobile:array{height:?int,height_css:string,position_x:int,position_y:int,height_inherited:bool,position_x_inherited:bool,position_y_inherited:bool,customized:bool},
	 *     tokens:array<string,string>
	 * }
	 */
	public function resolve_image_framing( Campaign $campaign, CampaignRenderContext $context ): array {
		$desktop_frame_size = $this->normalize_desktop_frame_size( $campaign->get_image_frame_size() );
		$desktop_x          = $this->campaign_image_service->normalize_position_x( $campaign->get_image_position_x() );
		$desktop_y          = $this->campaign_image_service->normalize_position_y( $campaign->get_image_position_y() );
		$mobile_height      = $this->normalize_optional_mobile_height( $campaign->get_mobile_image_height() );
		$mobile_x           = $this->normalize_optional_position( $campaign->get_mobile_image_position_x() );
		$mobile_y           = $this->normalize_optional_position( $campaign->get_mobile_image_position_y() );
		$resolved_mobile_x  = null === $mobile_x ? $desktop_x : $mobile_x;
		$resolved_mobile_y  = null === $mobile_y ? $desktop_y : $mobile_y;
		$mobile_height_css  = null === $mobile_height
			? self::LEGACY_MOBILE_HEIGHT_PX . 'px'
			: sprintf( 'clamp(%1$dpx, %2$dcqi, %3$dpx)', self::MIN_MOBILE_HEIGHT_PX, $mobile_height, self::MAX_MOBILE_HEIGHT_PX );
		$available_width    = $context->get_viewport_width();

		return array(
			'available_width' => $available_width,
			'layout_mode'     => $available_width <= self::STACKED_MAX_WIDTH ? 'stacked' : 'lateral',
			'desktop'         => array(
				'frame_size' => $desktop_frame_size,
				'position_x' => $desktop_x,
				'position_y' => $desktop_y,
			),
			'mobile'          => array(
				'height'               => $mobile_height,
				'height_css'           => $mobile_height_css,
				'position_x'           => $resolved_mobile_x,
				'position_y'           => $resolved_mobile_y,
				'height_inherited'     => null === $mobile_height,
				'position_x_inherited' => null === $mobile_x,
				'position_y_inherited' => null === $mobile_y,
				'customized'           => null !== $mobile_height || null !== $mobile_x || null !== $mobile_y,
			),
			'tokens'          => array(
				'--bellepopups-campaign-image-frame-size' => $desktop_frame_size . '%',
				'--bellepopups-campaign-image-position-x' => $desktop_x . '%',
				'--bellepopups-campaign-image-position-y' => $desktop_y . '%',
				'--bellepopups-campaign-mobile-image-height' => $mobile_height_css,
				'--bellepopups-campaign-mobile-image-position-x' => $resolved_mobile_x . '%',
				'--bellepopups-campaign-mobile-image-position-y' => $resolved_mobile_y . '%',
			),
		);
	}
}
