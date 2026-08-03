<?php
/**
 * Campaign rendering context.
 *
 * @package BellePopups
 */

namespace BellePopups\Rendering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable options that may change rendering behavior without changing content.
 */
final class CampaignRenderContext {
	public const MODE_FRONTEND  = 'frontend';
	public const MODE_EDITOR    = 'editor';
	public const MODE_PREVIEW   = 'preview';
	public const MODE_THUMBNAIL = 'thumbnail';

	/**
	 * Render mode.
	 *
	 * @var string
	 */
	private string $mode;

	/**
	 * Campaign arbitration index.
	 *
	 * @var int
	 */
	private int $index;

	/**
	 * Whether controls may receive input.
	 *
	 * @var bool
	 */
	private bool $interactive;

	/**
	 * Whether CTA links may navigate.
	 *
	 * @var bool
	 */
	private bool $links_enabled;

	/**
	 * Whether runtime should reveal the campaign.
	 *
	 * @var bool
	 */
	private bool $initially_hidden;

	/**
	 * Reference viewport width.
	 *
	 * @var int
	 */
	private int $viewport_width;

	/**
	 * Uniform thumbnail scale.
	 *
	 * @var float
	 */
	private float $thumbnail_scale;

	/**
	 * Locale identifier.
	 *
	 * @var string
	 */
	private string $locale;

	/**
	 * Accessibility mode.
	 *
	 * @var string
	 */
	private string $accessibility_mode;

	/**
	 * Build a render context.
	 *
	 * @param string $mode Render mode.
	 * @param int    $index Campaign arbitration index.
	 * @param bool   $interactive Whether controls may receive input.
	 * @param bool   $links_enabled Whether CTA links may navigate.
	 * @param bool   $initially_hidden Whether runtime should reveal the campaign.
	 * @param int    $viewport_width Reference viewport width.
	 * @param float  $thumbnail_scale Uniform thumbnail scale.
	 * @param string $locale Locale identifier.
	 * @param string $accessibility_mode Accessibility mode.
	 */
	public function __construct( string $mode, int $index = 0, bool $interactive = true, bool $links_enabled = true, bool $initially_hidden = true, int $viewport_width = 1280, float $thumbnail_scale = 1.0, string $locale = '', string $accessibility_mode = 'runtime' ) {
		$allowed_modes            = array( self::MODE_FRONTEND, self::MODE_EDITOR, self::MODE_PREVIEW, self::MODE_THUMBNAIL );
		$this->mode               = in_array( $mode, $allowed_modes, true ) ? $mode : self::MODE_FRONTEND;
		$this->index              = max( 0, $index );
		$this->interactive        = $interactive;
		$this->links_enabled      = $links_enabled;
		$this->initially_hidden   = $initially_hidden;
		$this->viewport_width     = max( 240, $viewport_width );
		$this->thumbnail_scale    = max( 0.01, min( 1.0, $thumbnail_scale ) );
		$this->locale             = '' !== $locale ? $locale : ( function_exists( 'determine_locale' ) ? determine_locale() : 'en_US' );
		$this->accessibility_mode = $accessibility_mode;
	}

	/**
	 * Create a live frontend context.
	 *
	 * @param int $index Campaign arbitration index.
	 */
	public static function frontend( int $index = 0 ): self {
		return new self( self::MODE_FRONTEND, $index, true, true, true );
	}

	/**
	 * Create an editor context.
	 *
	 * @param int $viewport_width Reference viewport width.
	 */
	public static function editor( int $viewport_width = 320 ): self {
		return new self( self::MODE_EDITOR, 0, false, false, false, $viewport_width, 1.0, '', 'representational' );
	}

	/**
	 * Create an isolated functional preview context.
	 *
	 * @param int $index Campaign arbitration index.
	 */
	public static function preview( int $index = 0 ): self {
		return new self( self::MODE_PREVIEW, $index, true, true, true );
	}

	/**
	 * Create a campaign-card thumbnail context.
	 *
	 * @param float $scale Uniform thumbnail scale.
	 */
	public static function thumbnail( float $scale = 0.18 ): self {
		return new self( self::MODE_THUMBNAIL, 0, false, false, false, 1280, $scale, '', 'decorative' );
	}

	/** Get the render mode. */
	public function get_mode(): string {
		return $this->mode;
	}

	/** Get the campaign arbitration index. */
	public function get_index(): int {
		return $this->index;
	}

	/** Whether controls may receive input. */
	public function is_interactive(): bool {
		return $this->interactive;
	}

	/** Whether CTA links may navigate. */
	public function links_are_enabled(): bool {
		return $this->links_enabled;
	}

	/** Whether runtime should reveal the campaign. */
	public function is_initially_hidden(): bool {
		return $this->initially_hidden;
	}

	/** Get the reference viewport width. */
	public function get_viewport_width(): int {
		return $this->viewport_width;
	}

	/** Get the uniform thumbnail scale. */
	public function get_thumbnail_scale(): float {
		return $this->thumbnail_scale;
	}

	/** Get the locale identifier. */
	public function get_locale(): string {
		return $this->locale;
	}

	/** Get the accessibility mode. */
	public function get_accessibility_mode(): string {
		return $this->accessibility_mode;
	}
}
