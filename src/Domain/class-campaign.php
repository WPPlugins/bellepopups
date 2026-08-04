<?php
/**
 * Campaign domain model.
 *
 * @package BellePopups
 */

namespace BellePopups\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign.
 */
final class Campaign {
	public const META_TYPE                    = '_bellepopups_campaign_type';
	public const META_STATUS                  = '_bellepopups_campaign_status';
	public const META_MESSAGE                 = '_bellepopups_campaign_message';
	public const META_TOP_LABEL               = '_bellepopups_campaign_top_label';
	public const META_BUTTON_TEXT             = '_bellepopups_campaign_button_text';
	public const META_BUTTON_URL              = '_bellepopups_campaign_button_url';
	public const META_BUTTON_TARGET           = '_bellepopups_campaign_button_target';
	public const META_BUTTON_ENABLED          = '_bellepopups_button_enabled';
	public const META_DISPLAY_SCOPE           = '_bellepopups_display_scope';
	public const META_PAGE_IDS                = '_bellepopups_page_ids';
	public const META_TRIGGER_TYPE            = '_bellepopups_trigger_type';
	public const META_DELAY_SECONDS           = '_bellepopups_delay_seconds';
	public const META_SCROLL_PERCENT          = '_bellepopups_scroll_percent';
	public const META_FREQUENCY_TYPE          = '_bellepopups_frequency_type';
	public const META_FREQUENCY_DAYS          = '_bellepopups_frequency_days';
	public const META_BG_COLOR                = '_bellepopups_bg_color';
	public const META_TITLE_COLOR             = '_bellepopups_title_color';
	public const META_TEXT_COLOR              = '_bellepopups_text_color';
	public const META_ACCENT_COLOR            = '_bellepopups_accent_color';
	public const META_BUTTON_TEXT_COLOR       = '_bellepopups_button_text_color';
	public const META_CLOSE_COLOR             = '_bellepopups_close_color';
	public const META_CORNER_STYLE            = '_bellepopups_corner_style';
	public const META_CAMPAIGN_FORMAT         = '_bellepopups_campaign_format';
	public const META_BUTTON_RADIUS           = '_bellepopups_button_radius';
	public const META_START_DATE              = '_bellepopups_start_date';
	public const META_END_DATE                = '_bellepopups_end_date';
	public const META_DEVICE_SCOPE            = '_bellepopups_device_scope';
	public const META_IMAGE_ID                = '_bellepopups_image_id';
	public const META_IMAGE_LAYOUT            = '_bellepopups_image_layout';
	public const META_IMAGE_POSITION          = '_bellepopups_image_position';
	public const META_IMAGE_POSITION_X        = '_bellepopups_image_position_x';
	public const META_IMAGE_POSITION_Y        = '_bellepopups_image_position_y';
	public const META_IMAGE_FRAME_SIZE        = '_bellepopups_image_frame_size';
	public const META_MOBILE_IMAGE_HEIGHT     = '_bellepopups_mobile_image_height';
	public const META_MOBILE_IMAGE_POSITION_X = '_bellepopups_mobile_image_position_x';
	public const META_MOBILE_IMAGE_POSITION_Y = '_bellepopups_mobile_image_position_y';
	public const META_IMAGE_OVERLAY           = '_bellepopups_image_overlay';
	public const META_IMAGE_OVERLAY_COLOR     = '_bellepopups_image_overlay_color';
	public const META_TRUST_TEXT              = '_bellepopups_trust_text';

	/**
	 * Campaign identifier.
	 *
	 * @var int
	 */
	private int $id;

	/**
	 * Campaign title.
	 *
	 * @var string
	 */
	private string $title;

	/**
	 * Internal campaign type.
	 *
	 * @var string
	 */
	private string $type;

	/**
	 * Internal campaign status.
	 *
	 * @var string
	 */
	private string $status;

	/**
	 * Main campaign message.
	 *
	 * @var string
	 */
	private string $message;

	/**
	 * Optional top label shown above the message.
	 *
	 * @var string
	 */
	private string $top_label;

	/**
	 * Optional button text.
	 *
	 * @var string
	 */
	private string $button_text;

	/**
	 * Optional button URL.
	 *
	 * @var string
	 */
	private string $button_url;

	/**
	 * Optional button browser target.
	 *
	 * @var string
	 */
	private string $button_target;

	/**
	 * Whether the optional CTA button should render.
	 *
	 * @var bool
	 */
	private bool $button_enabled;

	/**
	 * Last modified date, formatted for admin lists.
	 *
	 * @var string
	 */
	private string $modified_date;

	/**
	 * Display scope.
	 *
	 * @var string
	 */
	private string $display_scope;

	/**
	 * Selected page IDs for page-based display rules.
	 *
	 * @var int[]
	 */
	private array $page_ids;

	/**
	 * Display trigger type.
	 *
	 * @var string
	 */
	private string $trigger_type;

	/**
	 * Delay in seconds for delayed campaigns.
	 *
	 * @var int
	 */
	private int $delay_seconds;

	/**
	 * Scroll percentage for scroll-triggered campaigns.
	 *
	 * @var int
	 */
	private int $scroll_percent;

	/**
	 * Frequency type.
	 *
	 * @var string
	 */
	private string $frequency_type;

	/**
	 * Days to hide a closed campaign.
	 *
	 * @var int
	 */
	private int $frequency_days;

	/**
	 * Background color.
	 *
	 * @var string
	 */
	private string $bg_color;

	/**
	 * Title color.
	 *
	 * @var string
	 */
	private string $title_color;

	/**
	 * Text color.
	 *
	 * @var string
	 */
	private string $text_color;

	/**
	 * Accent color.
	 *
	 * @var string
	 */
	private string $accent_color;

	/**
	 * Button text color.
	 *
	 * @var string
	 */
	private string $button_text_color;

	/**
	 * Close icon color.
	 *
	 * @var string
	 */
	private string $close_color;

	/**
	 * Corner style.
	 *
	 * @var string
	 */
	private string $corner_style;

	/**
	 * Campaign visual format.
	 *
	 * @var string
	 */
	private string $campaign_format;

	/**
	 * Button radius style.
	 *
	 * @var string
	 */
	private string $button_radius;

	/**
	 * Optional start date.
	 *
	 * @var string
	 */
	private string $start_date;

	/**
	 * Optional end date.
	 *
	 * @var string
	 */
	private string $end_date;

	/**
	 * Device visibility scope.
	 *
	 * @var string
	 */
	private string $device_scope;

	/**
	 * Optional campaign image attachment ID.
	 *
	 * @var int
	 */
	private int $image_id;

	/**
	 * Campaign image layout.
	 *
	 * @var string
	 */
	private string $image_layout;

	/**
	 * Campaign image position.
	 *
	 * @var string
	 */
	private string $image_position;

	/**
	 * Campaign image horizontal position percentage.
	 *
	 * @var int
	 */
	private int $image_position_x;

	/**
	 * Campaign image vertical position percentage.
	 *
	 * @var int
	 */
	private int $image_position_y;

	/**
	 * Desktop and tablet side-frame size percentage.
	 *
	 * @var int
	 */
	private int $image_frame_size;

	/**
	 * Optional mobile image height as a percentage of container width.
	 *
	 * @var int|null
	 */
	private ?int $mobile_image_height;

	/**
	 * Optional independent mobile horizontal focal position.
	 *
	 * @var int|null
	 */
	private ?int $mobile_image_position_x;

	/**
	 * Optional independent mobile vertical focal position.
	 *
	 * @var int|null
	 */
	private ?int $mobile_image_position_y;

	/**
	 * Image overlay opacity.
	 *
	 * @var int
	 */
	private int $image_overlay;

	/**
	 * Image overlay color.
	 *
	 * @var string
	 */
	private string $image_overlay_color;

	/**
	 * Optional short trust phrase.
	 *
	 * @var string
	 */
	private string $trust_text;

	/**
	 * Constructor.
	 *
	 * @param int      $id Campaign id.
	 * @param string   $title Campaign title.
	 * @param string   $type Campaign type.
	 * @param string   $status Campaign status.
	 * @param string   $message Campaign message.
	 * @param string   $top_label Top label.
	 * @param string   $button_text Button text.
	 * @param string   $button_url Button URL.
	 * @param string   $button_target Button target.
	 * @param bool     $button_enabled Button enabled.
	 * @param string   $modified_date Modified date.
	 * @param string   $display_scope Display scope.
	 * @param int[]    $page_ids Selected page IDs.
	 * @param string   $trigger_type Trigger type.
	 * @param int      $delay_seconds Delay seconds.
	 * @param int      $scroll_percent Scroll percentage.
	 * @param string   $frequency_type Frequency type.
	 * @param int      $frequency_days Frequency days.
	 * @param string   $bg_color Background color.
	 * @param string   $text_color Text color.
	 * @param string   $accent_color Accent color.
	 * @param string   $button_text_color Button text color.
	 * @param string   $close_color Close color.
	 * @param string   $corner_style Corner style.
	 * @param string   $campaign_format Campaign format.
	 * @param string   $button_radius Button radius.
	 * @param string   $start_date Start date.
	 * @param string   $end_date End date.
	 * @param string   $device_scope Device scope.
	 * @param int      $image_id Image attachment ID.
	 * @param string   $image_layout Image layout.
	 * @param string   $image_position Image position.
	 * @param int      $image_position_x Image horizontal position percentage.
	 * @param int      $image_position_y Image vertical position percentage.
	 * @param int      $image_overlay Image overlay opacity.
	 * @param string   $image_overlay_color Image overlay color.
	 * @param string   $trust_text Trust text.
	 * @param string   $title_color Title color, or empty to inherit the text color.
	 * @param int      $image_frame_size Desktop and tablet side-frame size percentage.
	 * @param int|null $mobile_image_height Optional mobile height ratio.
	 * @param int|null $mobile_image_position_x Optional mobile horizontal position.
	 * @param int|null $mobile_image_position_y Optional mobile vertical position.
	 */
	public function __construct( int $id, string $title, string $type, string $status, string $message = '', string $top_label = '', string $button_text = '', string $button_url = '', string $button_target = 'same', bool $button_enabled = false, string $modified_date = '', string $display_scope = 'sitewide', array $page_ids = array(), string $trigger_type = 'on_load', int $delay_seconds = 3, int $scroll_percent = 40, string $frequency_type = 'always', int $frequency_days = 7, string $bg_color = '#ffffff', string $text_color = '#101010', string $accent_color = '#d0963f', string $button_text_color = '#101010', string $close_color = '#101010', string $corner_style = 'soft', string $campaign_format = 'auto', string $button_radius = 'soft', string $start_date = '', string $end_date = '', string $device_scope = 'all', int $image_id = 0, string $image_layout = 'none', string $image_position = 'center', int $image_position_x = 50, int $image_position_y = 50, int $image_overlay = 25, string $image_overlay_color = '#101010', string $trust_text = '', string $title_color = '', int $image_frame_size = 44, ?int $mobile_image_height = null, ?int $mobile_image_position_x = null, ?int $mobile_image_position_y = null ) {
		$this->id                      = $id;
		$this->title                   = $title;
		$this->type                    = $type;
		$this->status                  = $status;
		$this->message                 = $message;
		$this->top_label               = $top_label;
		$this->button_text             = $button_text;
		$this->button_url              = $button_url;
		$this->button_target           = in_array( $button_target, array( 'same', 'new' ), true ) ? $button_target : 'same';
		$this->button_enabled          = $button_enabled;
		$this->modified_date           = $modified_date;
		$this->display_scope           = $display_scope;
		$this->page_ids                = $page_ids;
		$this->trigger_type            = $trigger_type;
		$this->delay_seconds           = $delay_seconds;
		$this->scroll_percent          = $scroll_percent;
		$this->frequency_type          = $frequency_type;
		$this->frequency_days          = $frequency_days;
		$this->bg_color                = $bg_color;
		$this->text_color              = $text_color;
		$this->title_color             = '' !== $title_color ? $title_color : $text_color;
		$this->accent_color            = $accent_color;
		$this->button_text_color       = $button_text_color;
		$this->close_color             = $close_color;
		$this->corner_style            = $corner_style;
		$this->campaign_format         = $campaign_format;
		$this->button_radius           = $button_radius;
		$this->start_date              = $start_date;
		$this->end_date                = $end_date;
		$this->device_scope            = $device_scope;
		$this->image_id                = $image_id;
		$this->image_layout            = $image_layout;
		$this->image_position          = $image_position;
		$this->image_position_x        = $image_position_x;
		$this->image_position_y        = $image_position_y;
		$this->image_frame_size        = $image_frame_size;
		$this->mobile_image_height     = $mobile_image_height;
		$this->mobile_image_position_x = $mobile_image_position_x;
		$this->mobile_image_position_y = $mobile_image_position_y;
		$this->image_overlay           = $image_overlay;
		$this->image_overlay_color     = $image_overlay_color;
		$this->trust_text              = $trust_text;
	}

	/**
	 * Get the campaign ID.
	 */
	public function get_id(): int {
		return $this->id;
	}

	/**
	 * Get the campaign title.
	 */
	public function get_title(): string {
		return $this->title;
	}

	/**
	 * Get the campaign type.
	 */
	public function get_type(): string {
		return $this->type;
	}

	/**
	 * Get the campaign status.
	 */
	public function get_status(): string {
		return $this->status;
	}

	/**
	 * Get the main campaign message.
	 */
	public function get_message(): string {
		return $this->message;
	}

	/**
	 * Get the optional top label.
	 */
	public function get_top_label(): string {
		return $this->top_label;
	}

	/**
	 * Get the optional button text.
	 */
	public function get_button_text(): string {
		return $this->button_text;
	}

	/**
	 * Get the optional button URL.
	 */
	public function get_button_url(): string {
		return $this->button_url;
	}

	/**
	 * Get the optional button target.
	 */
	public function get_button_target(): string {
		return $this->button_target;
	}

	/**
	 * Check whether the optional CTA button should render.
	 */
	public function is_button_enabled(): bool {
		return $this->button_enabled;
	}

	/**
	 * Get the last modified date.
	 */
	public function get_modified_date(): string {
		return $this->modified_date;
	}

	/**
	 * Get the display scope.
	 */
	public function get_display_scope(): string {
		return $this->display_scope;
	}

	/**
	 * Get selected page IDs.
	 *
	 * @return int[]
	 */
	public function get_page_ids(): array {
		return $this->page_ids;
	}

	/**
	 * Get the display trigger type.
	 */
	public function get_trigger_type(): string {
		return $this->trigger_type;
	}

	/**
	 * Get delay seconds.
	 */
	public function get_delay_seconds(): int {
		return $this->delay_seconds;
	}

	/**
	 * Get scroll percentage.
	 */
	public function get_scroll_percent(): int {
		return $this->scroll_percent;
	}

	/**
	 * Get frequency type.
	 */
	public function get_frequency_type(): string {
		return $this->frequency_type;
	}

	/**
	 * Get frequency days.
	 */
	public function get_frequency_days(): int {
		return $this->frequency_days;
	}

	/**
	 * Get background color.
	 */
	public function get_bg_color(): string {
		return $this->bg_color;
	}

	/**
	 * Get text color.
	 */
	public function get_text_color(): string {
		return $this->text_color;
	}

	/**
	 * Get title color.
	 */
	public function get_title_color(): string {
		return $this->title_color;
	}

	/**
	 * Get accent color.
	 */
	public function get_accent_color(): string {
		return $this->accent_color;
	}

	/**
	 * Get button text color.
	 */
	public function get_button_text_color(): string {
		return $this->button_text_color;
	}

	/**
	 * Get the close icon color.
	 */
	public function get_close_color(): string {
		return $this->close_color;
	}

	/**
	 * Get corner style.
	 */
	public function get_corner_style(): string {
		return $this->corner_style;
	}

	/**
	 * Get the campaign visual format.
	 */
	public function get_campaign_format(): string {
		return $this->campaign_format;
	}

	/**
	 * Get the button radius style.
	 */
	public function get_button_radius(): string {
		return $this->button_radius;
	}

	/**
	 * Get the optional start date.
	 */
	public function get_start_date(): string {
		return $this->start_date;
	}

	/**
	 * Get the optional end date.
	 */
	public function get_end_date(): string {
		return $this->end_date;
	}

	/**
	 * Get the device visibility scope.
	 */
	public function get_device_scope(): string {
		return $this->device_scope;
	}

	/**
	 * Get the optional campaign image attachment ID.
	 */
	public function get_image_id(): int {
		return $this->image_id;
	}

	/**
	 * Get the image layout.
	 */
	public function get_image_layout(): string {
		return $this->image_layout;
	}

	/**
	 * Get the image position.
	 */
	public function get_image_position(): string {
		return $this->image_position;
	}

	/**
	 * Get the image horizontal position percentage.
	 */
	public function get_image_position_x(): int {
		return $this->image_position_x;
	}

	/**
	 * Get the image vertical position percentage.
	 */
	public function get_image_position_y(): int {
		return $this->image_position_y;
	}

	/**
	 * Get the desktop and tablet side-frame size percentage.
	 */
	public function get_image_frame_size(): int {
		return $this->image_frame_size;
	}

	/**
	 * Get the optional mobile image height ratio.
	 */
	public function get_mobile_image_height(): ?int {
		return $this->mobile_image_height;
	}

	/**
	 * Get the optional mobile horizontal focal position.
	 */
	public function get_mobile_image_position_x(): ?int {
		return $this->mobile_image_position_x;
	}

	/**
	 * Get the optional mobile vertical focal position.
	 */
	public function get_mobile_image_position_y(): ?int {
		return $this->mobile_image_position_y;
	}

	/**
	 * Get the image overlay opacity.
	 */
	public function get_image_overlay(): int {
		return $this->image_overlay;
	}

	/**
	 * Get the image overlay color.
	 */
	public function get_image_overlay_color(): string {
		return $this->image_overlay_color;
	}

	/**
	 * Get the optional trust text.
	 */
	public function get_trust_text(): string {
		return $this->trust_text;
	}
}
