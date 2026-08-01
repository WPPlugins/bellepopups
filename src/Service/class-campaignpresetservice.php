<?php
/**
 * Campaign preset definitions.
 *
 * @package BellePopups
 */

namespace BellePopups\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign preset service.
 */
final class CampaignPresetService {
	/**
	 * Representative gallery preset for each campaign type.
	 *
	 * @var array<string, string>
	 */
	private const TYPE_THUMBNAILS = array(
		'modal'           => 'facial_promo',
		'top_bar'         => 'limited_beauty_course',
		'bottom_bar'      => 'black_friday_beauty',
		'floating_banner' => 'book_appointment',
		'slide_in'        => 'new_treatment',
		'compact_notice'  => 'last_appointments',
	);

	/**
	 * Existing canonical composition thumbnails reused by specific presets.
	 *
	 * @var array<string, string>
	 */
	private const PRESET_THUMBNAILS = array(
		'bridal_events' => 'free_consultation',
	);

	/**
	 * Get the initial campaign presets.
	 *
	 * @return array<string, array{name:string,description:string,use:string,objective:string,format_label:string,preview_variant:string,image_note?:string,data:array<string,mixed>}>
	 */
	public function get_presets(): array {
		return array(
			'book_appointment'      => array(
				'name'            => __( 'Book your appointment', 'bellepopups' ),
				'description'     => __( 'Encourage bookings without interrupting browsing.', 'bellepopups' ),
				'use'             => __( 'Bookings', 'bellepopups' ),
				'objective'       => __( 'Bookings', 'bellepopups' ),
				'format_label'    => __( 'Floating banner', 'bellepopups' ),
				'preview_variant' => 'floating_reservation',
				'image_note'      => __( 'Ideal for keeping a visible, discreet callout.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Book your appointment', 'bellepopups' ),
					'type'            => 'floating_banner',
					'status'          => 'draft',
					'message'         => __( 'Book your next appointment and prepare your treatment calmly.', 'bellepopups' ),
					'button_text'     => __( 'Book appointment', 'bellepopups' ),
					'trust_text'      => __( 'Schedule open for new bookings.', 'bellepopups' ),
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 3,
				),
			),
			'free_consultation'     => array(
				'name'            => __( 'Free aesthetic consultation', 'bellepopups' ),
				'description'     => __( 'Invite visitors to request an initial consultation before choosing a treatment.', 'bellepopups' ),
				'use'             => __( 'Consultation', 'bellepopups' ),
				'objective'       => __( 'Consultation', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_consultation',
				'image_note'      => __( 'Designed for trust messages and thoughtful decisions.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Free aesthetic consultation', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Request a first consultation and discover which treatment best suits you.', 'bellepopups' ),
					'button_text'     => __( 'Request consultation', 'bellepopups' ),
					'trust_text'      => __( 'Personalized guidance before getting started.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'days',
					'frequency_days'  => 7,
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 4,
				),
			),
			'facial_promo'          => array(
				'name'            => __( 'Facial promotion', 'bellepopups' ),
				'description'     => __( 'Highlight a facial treatment with a clear visual offer.', 'bellepopups' ),
				'use'             => __( 'Promotions', 'bellepopups' ),
				'objective'       => __( 'Promotion', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_promotion',
				'image_note'      => __( 'Works well for a specific treatment offer.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Facial promotion', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Enjoy a special promotion on selected facial treatments.', 'bellepopups' ),
					'button_text'     => __( 'View promotion', 'bellepopups' ),
					'trust_text'      => __( 'Promotion available for a limited time.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'days',
					'frequency_days'  => 7,
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 4,
				),
			),
			'beauty_gift_card'      => array(
				'name'            => __( 'Beauty gift card', 'bellepopups' ),
				'description'     => __( 'Promote gift cards for special dates and seasonal campaigns.', 'bellepopups' ),
				'use'             => __( 'Shop / gift cards', 'bellepopups' ),
				'objective'       => __( 'Gift card', 'bellepopups' ),
				'format_label'    => __( 'Floating banner', 'bellepopups' ),
				'preview_variant' => 'floating_gift',
				'image_note'      => __( 'Good for encouraging quick purchases without taking over the whole page.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Beauty gift card', 'bellepopups' ),
					'type'            => 'floating_banner',
					'status'          => 'draft',
					'message'         => __( 'Give wellness with a special gift card for beauty treatments.', 'bellepopups' ),
					'button_text'     => __( 'Buy gift card', 'bellepopups' ),
					'trust_text'      => __( 'Ideal for birthdays, special dates, or surprises.', 'bellepopups' ),
					'image_layout'    => 'top',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 3,
				),
			),
			'limited_beauty_course' => array(
				'name'            => __( 'Beauty course with limited seats', 'bellepopups' ),
				'description'     => __( 'Communicate limited availability without hiding the website content.', 'bellepopups' ),
				'use'             => __( 'Courses', 'bellepopups' ),
				'objective'       => __( 'Course', 'bellepopups' ),
				'format_label'    => __( 'Top bar', 'bellepopups' ),
				'preview_variant' => 'top_bar_course',
				'image_note'      => __( 'Perfect for urgent but restrained messages.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Beauty course with limited seats', 'bellepopups' ),
					'type'            => 'top_bar',
					'status'          => 'draft',
					'message'         => __( 'Last seats available.', 'bellepopups' ),
					'button_text'     => __( 'View course', 'bellepopups' ),
					'trust_text'      => '',
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'on_load',
				),
			),
			'new_treatment'         => array(
				'name'            => __( 'New treatment', 'bellepopups' ),
				'description'     => __( 'Present a new service with a side entrance and editorial tone.', 'bellepopups' ),
				'use'             => __( 'Trust', 'bellepopups' ),
				'objective'       => __( 'New service', 'bellepopups' ),
				'format_label'    => __( 'Side notice', 'bellepopups' ),
				'preview_variant' => 'trust_notice',
				'image_note'      => __( 'Useful for updates that need a little more context.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'New treatment', 'bellepopups' ),
					'type'            => 'slide_in',
					'status'          => 'draft',
					'message'         => __( 'You can now discover our new treatment designed to take better care of you.', 'bellepopups' ),
					'button_text'     => __( 'Discover treatment', 'bellepopups' ),
					'trust_text'      => __( 'Ask about availability this week.', 'bellepopups' ),
					'image_layout'    => 'side',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 5,
				),
			),
			'last_appointments'     => array(
				'name'            => __( 'Last available appointments', 'bellepopups' ),
				'description'     => __( 'Show a quick callout when there are open appointment slots.', 'bellepopups' ),
				'use'             => __( 'Bookings', 'bellepopups' ),
				'objective'       => __( 'Schedule', 'bellepopups' ),
				'format_label'    => __( 'Compact notice', 'bellepopups' ),
				'preview_variant' => 'compact_agenda',
				'image_note'      => __( 'Light, direct, and designed not to bother visitors.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Last available appointments', 'bellepopups' ),
					'type'            => 'compact_notice',
					'status'          => 'draft',
					'message'         => __( 'Only a few appointments are available this week.', 'bellepopups' ),
					'button_text'     => __( 'Book now', 'bellepopups' ),
					'trust_text'      => '',
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 3,
				),
			),
			'bridal_events'         => array(
				'name'            => __( 'Bridal and events campaign', 'bellepopups' ),
				'description'     => __( 'Point visitors to beauty plans for weddings, guests, and special occasions.', 'bellepopups' ),
				'use'             => __( 'Trust', 'bellepopups' ),
				'objective'       => __( 'Events', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_consultation',
				'image_note'      => __( 'Good for services that people decide on in advance.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Bridal and events campaign', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Prepare your skin, hair, or makeup for that special day.', 'bellepopups' ),
					'button_text'     => __( 'Request information', 'bellepopups' ),
					'trust_text'      => __( 'Personalized plans for brides and guests.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'session',
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 5,
				),
			),
			'summer_skin'           => array(
				'name'            => __( 'Prepare your skin for summer', 'bellepopups' ),
				'description'     => __( 'Launch a seasonal campaign focused on advance care.', 'bellepopups' ),
				'use'             => __( 'Seasonal', 'bellepopups' ),
				'objective'       => __( 'Seasonal', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'seasonal',
				'image_note'      => __( 'Good for campaigns tied to a date or time of year.', 'bellepopups' ),
				'data'            => array(
					'title'           => __( 'Prepare your skin for summer', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Prepare your skin for summer with selected treatments.', 'bellepopups' ),
					'button_text'     => __( 'View treatments', 'bellepopups' ),
					'trust_text'      => __( 'Special seasonal campaign.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'accent_color'    => '#d0963f',
					'frequency_type'  => 'days',
					'frequency_days'  => 7,
					'trigger_type'    => 'after_delay',
					'delay_seconds'   => 4,
				),
			),
			'black_friday_beauty'   => array(
				'name'            => __( 'Black Friday beauty', 'bellepopups' ),
				'description'     => __( 'Show a temporary offer without turning the website into an aggressive showcase.', 'bellepopups' ),
				'use'             => __( 'Seasonal', 'bellepopups' ),
				'objective'       => __( 'Offer', 'bellepopups' ),
				'format_label'    => __( 'Bottom bar', 'bellepopups' ),
				'preview_variant' => 'bottom_bar_offer',
				'image_note'      => __( 'Restrained for intense promotions like Black Friday.', 'bellepopups' ),
				'data'            => array(
					'title'             => __( 'Black Friday beauty', 'bellepopups' ),
					'type'              => 'bottom_bar',
					'status'            => 'draft',
					'message'           => __( 'Take advantage of limited-time beauty offers.', 'bellepopups' ),
					'button_text'       => __( 'View offers', 'bellepopups' ),
					'trust_text'        => '',
					'image_layout'      => 'none',
					'campaign_format'   => 'auto',
					'button_radius'     => 'soft',
					'bg_color'          => '#111111',
					'text_color'        => '#ffffff',
					'accent_color'      => '#d0963f',
					'button_text_color' => '#ffffff',
					'close_color'       => '#ffffff',
					'frequency_type'    => 'session',
					'trigger_type'      => 'on_load',
				),
			),
		);
	}

	/**
	 * Check whether a preset exists.
	 *
	 * @param string $preset_id Preset id.
	 */
	public function exists( string $preset_id ): bool {
		return array_key_exists( $preset_id, $this->get_presets() );
	}

	/**
	 * Get one preset by ID.
	 *
	 * @param string $preset_id Preset id.
	 * @return array{name:string,description:string,use:string,objective:string,format_label:string,preview_variant:string,image_note?:string,data:array<string,mixed>}|null
	 */
	public function get_preset( string $preset_id ): ?array {
		$presets   = $this->get_presets();
		$preset_id = sanitize_key( $preset_id );

		return $presets[ $preset_id ] ?? null;
	}

	/**
	 * Get the gallery thumbnail filename for one preset.
	 *
	 * @param string $preset_id Preset id.
	 */
	public function get_thumbnail_filename( string $preset_id ): string {
		$preset_id = sanitize_key( $preset_id );

		if ( ! $this->exists( $preset_id ) ) {
			$preset_id = self::TYPE_THUMBNAILS['modal'];
		}

		$preset_id = self::PRESET_THUMBNAILS[ $preset_id ] ?? $preset_id;

		return str_replace( '_', '-', sanitize_file_name( $preset_id ) ) . '.png';
	}

	/**
	 * Get the representative gallery thumbnail for one campaign type.
	 *
	 * @param string $type Campaign type.
	 */
	public function get_type_thumbnail_filename( string $type ): string {
		$type      = sanitize_key( $type );
		$preset_id = self::TYPE_THUMBNAILS[ $type ] ?? self::TYPE_THUMBNAILS['modal'];

		return $this->get_thumbnail_filename( $preset_id );
	}

	/**
	 * Merge a preset into existing form defaults.
	 *
	 * @param array<string, mixed> $defaults  Form defaults.
	 * @param string               $preset_id Preset id.
	 * @return array<string, mixed>
	 */
	public function apply_to_defaults( array $defaults, string $preset_id ): array {
		$preset = $this->get_preset( $preset_id );

		if ( ! $preset ) {
			return $defaults;
		}

		$data                   = $preset['data'];
		$button_text            = $data['button_text'] ?? '';
		$button_text            = is_scalar( $button_text ) ? (string) $button_text : '';
		$data['button_url']     = '';
		$data['button_enabled'] = '' !== trim( $button_text );
		$data['status']         = 'draft';
		$data['image_id']       = 0;

		return array_merge( $defaults, $data );
	}
}
