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
		'treatment_discount' => 'facial_promo',
		'flash_promotion'    => 'facial_promo',
		'bridal_events'      => 'free_consultation',
		'email_signup'       => 'beauty_gift_card',
		'important_notice'   => 'limited_beauty_course',
		'holiday_closure'    => 'summer_skin',
		'waiting_list'       => 'last_appointments',
		'whatsapp_contact'   => 'book_appointment',
	);

	/**
	 * Distinct, accessible colorway for each ready-to-use campaign.
	 *
	 * @var array<string, array<string, string>>
	 */
	private const PRESET_COLORWAYS = array(
		'book_appointment'      => array(
			'bg_color'          => '#eaf7f6',
			'title_color'       => '#143e40',
			'text_color'        => '#365e60',
			'accent_color'      => '#0a6b6d',
			'button_text_color' => '#ffffff',
			'close_color'       => '#143e40',
			'highlight_color'   => '#0a6b6d',
		),
		'free_consultation'     => array(
			'bg_color'          => '#f5f0fa',
			'title_color'       => '#3c2850',
			'text_color'        => '#5d4a6c',
			'accent_color'      => '#724c8d',
			'button_text_color' => '#ffffff',
			'close_color'       => '#3c2850',
			'highlight_color'   => '#724c8d',
		),
		'facial_promo'          => array(
			'bg_color'          => '#fff0ea',
			'title_color'       => '#562a22',
			'text_color'        => '#76493f',
			'accent_color'      => '#a84234',
			'button_text_color' => '#ffffff',
			'close_color'       => '#562a22',
			'highlight_color'   => '#a84234',
		),
		'treatment_discount'    => array(
			'bg_color'          => '#f3efff',
			'title_color'       => '#251d4a',
			'text_color'        => '#4e456d',
			'accent_color'      => '#5b3bb6',
			'button_text_color' => '#ffffff',
			'close_color'       => '#251d4a',
			'highlight_color'   => '#5b3bb6',
		),
		'flash_promotion'       => array(
			'bg_color'          => '#1d1326',
			'title_color'       => '#ffffff',
			'text_color'        => '#e8dff1',
			'accent_color'      => '#ffd166',
			'button_text_color' => '#211726',
			'close_color'       => '#ffffff',
			'highlight_color'   => '#ffd166',
		),
		'beauty_gift_card'      => array(
			'bg_color'          => '#fff1f6',
			'title_color'       => '#4f2636',
			'text_color'        => '#704b59',
			'accent_color'      => '#9b3f63',
			'button_text_color' => '#ffffff',
			'close_color'       => '#4f2636',
			'highlight_color'   => '#9b3f63',
		),
		'limited_beauty_course' => array(
			'bg_color'          => '#fff4cc',
			'title_color'       => '#3c2d0e',
			'text_color'        => '#5f4d28',
			'accent_color'      => '#8a5800',
			'button_text_color' => '#ffffff',
			'close_color'       => '#3c2d0e',
			'highlight_color'   => '#8a5800',
		),
		'new_treatment'         => array(
			'bg_color'          => '#f0f6ec',
			'title_color'       => '#263f2c',
			'text_color'        => '#506353',
			'accent_color'      => '#477449',
			'button_text_color' => '#ffffff',
			'close_color'       => '#263f2c',
			'highlight_color'   => '#477449',
		),
		'last_appointments'     => array(
			'bg_color'          => '#ebf5ff',
			'title_color'       => '#173b5c',
			'text_color'        => '#41627d',
			'accent_color'      => '#1a6293',
			'button_text_color' => '#ffffff',
			'close_color'       => '#173b5c',
			'highlight_color'   => '#1a6293',
		),
		'bridal_events'         => array(
			'bg_color'          => '#171c2b',
			'title_color'       => '#ffffff',
			'text_color'        => '#dde3ef',
			'accent_color'      => '#d0a95c',
			'button_text_color' => '#171c2b',
			'close_color'       => '#ffffff',
			'highlight_color'   => '#d0a95c',
		),
		'summer_skin'           => array(
			'bg_color'          => '#fff5df',
			'title_color'       => '#50330f',
			'text_color'        => '#735635',
			'accent_color'      => '#bc5a1a',
			'button_text_color' => '#ffffff',
			'close_color'       => '#50330f',
			'highlight_color'   => '#bc5a1a',
		),
		'black_friday_beauty'   => array(
			'bg_color'          => '#13151a',
			'title_color'       => '#ffffff',
			'text_color'        => '#dce1ea',
			'accent_color'      => '#64c7f2',
			'button_text_color' => '#10202a',
			'close_color'       => '#ffffff',
			'highlight_color'   => '#64c7f2',
		),
		'email_signup'          => array(
			'bg_color'          => '#eef6ff',
			'title_color'       => '#193f62',
			'text_color'        => '#46657d',
			'accent_color'      => '#236ca2',
			'button_text_color' => '#ffffff',
			'close_color'       => '#193f62',
			'highlight_color'   => '#236ca2',
		),
		'important_notice'      => array(
			'bg_color'          => '#fff0ef',
			'title_color'       => '#5a211c',
			'text_color'        => '#7a4842',
			'accent_color'      => '#b13228',
			'button_text_color' => '#ffffff',
			'close_color'       => '#5a211c',
			'highlight_color'   => '#b13228',
		),
		'holiday_closure'       => array(
			'bg_color'          => '#eff3fa',
			'title_color'       => '#293a55',
			'text_color'        => '#52627b',
			'accent_color'      => '#536e9b',
			'button_text_color' => '#ffffff',
			'close_color'       => '#293a55',
			'highlight_color'   => '#536e9b',
		),
		'waiting_list'          => array(
			'bg_color'          => '#f3f0ff',
			'title_color'       => '#33275b',
			'text_color'        => '#594e78',
			'accent_color'      => '#6952a3',
			'button_text_color' => '#ffffff',
			'close_color'       => '#33275b',
			'highlight_color'   => '#6952a3',
		),
		'whatsapp_contact'      => array(
			'bg_color'          => '#eaf8ee',
			'title_color'       => '#173d25',
			'text_color'        => '#43634c',
			'accent_color'      => '#1d7540',
			'button_text_color' => '#ffffff',
			'close_color'       => '#173d25',
			'highlight_color'   => '#1d7540',
		),
	);

	/**
	 * Get the initial campaign presets.
	 *
	 * @return array<string, array{name:string,description:string,use:string,objective:string,format_label:string,preview_variant:string,image_note?:string,data:array<string,mixed>}>
	 */
	public function get_presets(): array {
		$presets = array(
			'book_appointment'      => array(
				'name'            => __( 'Book your appointment', 'bellepopups' ),
				'description'     => __( 'Encourage bookings without interrupting browsing.', 'bellepopups' ),
				'use'             => __( 'Bookings', 'bellepopups' ),
				'objective'       => __( 'Bookings', 'bellepopups' ),
				'format_label'    => __( 'Floating banner', 'bellepopups' ),
				'preview_variant' => 'floating_reservation',
				'image_note'      => __( 'Ideal for keeping a visible, discreet callout.', 'bellepopups' ),
				'data'            => array(
					'style_preset'    => 'clinical',
					'title'           => __( 'Book your appointment', 'bellepopups' ),
					'type'            => 'floating_banner',
					'status'          => 'draft',
					'message'         => __( 'Book your next appointment and prepare your treatment calmly.', 'bellepopups' ),
					'button_text'     => __( 'Book appointment', 'bellepopups' ),
					'trust_text'      => __( 'Schedule open for new bookings.', 'bellepopups' ),
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'elegant',
					'title'           => __( 'Free aesthetic consultation', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Request a first consultation and discover which treatment best suits you.', 'bellepopups' ),
					'button_text'     => __( 'Request consultation', 'bellepopups' ),
					'trust_text'      => __( 'Personalized guidance before getting started.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'     => 'warm',
					'title'            => __( 'Facial promotion', 'bellepopups' ),
					'type'             => 'modal',
					'status'           => 'draft',
					'top_label'        => __( 'Selected treatments', 'bellepopups' ),
					'highlight_text'   => '-15%',
					'highlight_size'   => 64,
					'highlight_weight' => 'semibold',
					'message'          => __( 'Enjoy a special promotion on selected facial treatments.', 'bellepopups' ),
					'button_text'      => __( 'View promotion', 'bellepopups' ),
					'trust_text'       => __( 'Promotion available for a limited time.', 'bellepopups' ),
					'image_layout'     => 'background',
					'campaign_format'  => 'auto',
					'button_radius'    => 'soft',
					'frequency_type'   => 'days',
					'frequency_days'   => 7,
					'trigger_type'     => 'after_delay',
					'delay_seconds'    => 4,
				),
			),
			'treatment_discount'    => array(
				'name'            => __( 'Treatment discount', 'bellepopups' ),
				'description'     => __( 'Present a clear percentage discount without overwhelming the message.', 'bellepopups' ),
				'use'             => __( 'Promotions', 'bellepopups' ),
				'objective'       => __( 'Discount', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_discount',
				'image_note'      => __( 'Balanced for a specific service or treatment offer.', 'bellepopups' ),
				'data'            => array(
					'style_preset'     => 'elegant',
					'title'            => __( 'Treatment discount', 'bellepopups' ),
					'type'             => 'modal',
					'status'           => 'draft',
					'top_label'        => __( 'Limited offer', 'bellepopups' ),
					'highlight_text'   => '20%',
					'highlight_size'   => 88,
					'highlight_weight' => 'bold',
					'message'          => __( 'Save on the treatment you have been waiting for.', 'bellepopups' ),
					'button_text'      => __( 'View offer', 'bellepopups' ),
					'trust_text'       => __( 'Available for a limited time.', 'bellepopups' ),
					'image_layout'     => 'side',
					'campaign_format'  => 'auto',
					'button_radius'    => 'soft',
					'frequency_type'   => 'days',
					'frequency_days'   => 7,
					'trigger_type'     => 'after_delay',
					'delay_seconds'    => 4,
				),
			),
			'flash_promotion'       => array(
				'name'            => __( 'Flash offer', 'bellepopups' ),
				'description'     => __( 'Give a short, high-impact offer immediate visual priority.', 'bellepopups' ),
				'use'             => __( 'Promotions', 'bellepopups' ),
				'objective'       => __( 'Offer', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_flash_offer',
				'image_note'      => __( 'Designed for a brief promotion with limited availability.', 'bellepopups' ),
				'data'            => array(
					'style_preset'     => 'impact',
					'title'            => __( 'Flash offer', 'bellepopups' ),
					'type'             => 'modal',
					'status'           => 'draft',
					'top_label'        => __( 'For a limited time', 'bellepopups' ),
					'highlight_text'   => '2x1',
					'highlight_size'   => 112,
					'highlight_weight' => 'bold',
					'message'          => __( 'Book now and enjoy twice as much care.', 'bellepopups' ),
					'button_text'      => __( 'Claim offer', 'bellepopups' ),
					'trust_text'       => __( 'Limited availability.', 'bellepopups' ),
					'image_layout'     => 'none',
					'campaign_format'  => 'auto',
					'button_radius'    => 'soft',
					'frequency_type'   => 'session',
					'trigger_type'     => 'on_load',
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
					'style_preset'    => 'elegant',
					'title'           => __( 'Beauty gift card', 'bellepopups' ),
					'type'            => 'floating_banner',
					'status'          => 'draft',
					'message'         => __( 'Give wellness with a special gift card for beauty treatments.', 'bellepopups' ),
					'button_text'     => __( 'Buy gift card', 'bellepopups' ),
					'trust_text'      => __( 'Ideal for birthdays, special dates, or surprises.', 'bellepopups' ),
					'image_layout'    => 'top',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'impact',
					'title'           => __( 'Beauty course with limited seats', 'bellepopups' ),
					'type'            => 'top_bar',
					'status'          => 'draft',
					'message'         => __( 'Last seats available.', 'bellepopups' ),
					'button_text'     => __( 'View course', 'bellepopups' ),
					'trust_text'      => '',
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'editorial',
					'title'           => __( 'New treatment', 'bellepopups' ),
					'type'            => 'slide_in',
					'status'          => 'draft',
					'message'         => __( 'You can now discover our new treatment designed to take better care of you.', 'bellepopups' ),
					'button_text'     => __( 'Discover treatment', 'bellepopups' ),
					'trust_text'      => __( 'Ask about availability this week.', 'bellepopups' ),
					'image_layout'    => 'side',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'clinical',
					'title'           => __( 'Last available appointments', 'bellepopups' ),
					'type'            => 'compact_notice',
					'status'          => 'draft',
					'message'         => __( 'Only a few appointments are available this week.', 'bellepopups' ),
					'button_text'     => __( 'Book now', 'bellepopups' ),
					'trust_text'      => '',
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'premium',
					'title'           => __( 'Bridal and events campaign', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Prepare your skin, hair, or makeup for that special day.', 'bellepopups' ),
					'button_text'     => __( 'Request information', 'bellepopups' ),
					'trust_text'      => __( 'Personalized plans for brides and guests.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'warm',
					'title'           => __( 'Prepare your skin for summer', 'bellepopups' ),
					'type'            => 'modal',
					'status'          => 'draft',
					'message'         => __( 'Prepare your skin for summer with selected treatments.', 'bellepopups' ),
					'button_text'     => __( 'View treatments', 'bellepopups' ),
					'trust_text'      => __( 'Special seasonal campaign.', 'bellepopups' ),
					'image_layout'    => 'background',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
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
					'style_preset'    => 'dark',
					'title'           => __( 'Black Friday beauty', 'bellepopups' ),
					'type'            => 'bottom_bar',
					'status'          => 'draft',
					'message'         => __( 'Take advantage of limited-time beauty offers.', 'bellepopups' ),
					'button_text'     => __( 'View offers', 'bellepopups' ),
					'trust_text'      => '',
					'image_layout'    => 'none',
					'campaign_format' => 'auto',
					'button_radius'   => 'soft',
					'frequency_type'  => 'session',
					'trigger_type'    => 'on_load',
				),
			),
			'email_signup'          => array(
				'name'            => __( 'Email updates', 'bellepopups' ),
				'description'     => __( 'Invite visitors to a dedicated signup page with a clear reason to subscribe.', 'bellepopups' ),
				'use'             => __( 'Email', 'bellepopups' ),
				'objective'       => __( 'Email signup', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_signup',
				'image_note'      => __( 'Connect the button to your existing signup page or form.', 'bellepopups' ),
				'data'            => array(
					'style_preset'   => 'minimalist',
					'title'          => __( 'Email updates', 'bellepopups' ),
					'type'           => 'modal',
					'status'         => 'draft',
					'top_label'      => __( 'Stay informed', 'bellepopups' ),
					'message'        => __( 'Receive useful updates, new services, and occasional offers.', 'bellepopups' ),
					'button_text'    => __( 'Join the list', 'bellepopups' ),
					'trust_text'     => __( 'Useful emails only. Unsubscribe whenever you like.', 'bellepopups' ),
					'image_layout'   => 'none',
					'frequency_type' => 'days',
					'frequency_days' => 14,
					'trigger_type'   => 'after_delay',
					'delay_seconds'  => 5,
				),
			),
			'important_notice'      => array(
				'name'            => __( 'Important notice', 'bellepopups' ),
				'description'     => __( 'Share a concise operational update without blocking the page.', 'bellepopups' ),
				'use'             => __( 'Notices', 'bellepopups' ),
				'objective'       => __( 'Important notice', 'bellepopups' ),
				'format_label'    => __( 'Top bar', 'bellepopups' ),
				'preview_variant' => 'top_bar_notice',
				'image_note'      => __( 'Best for short messages that affect most visitors.', 'bellepopups' ),
				'data'            => array(
					'style_preset'   => 'impact',
					'title'          => __( 'Important notice', 'bellepopups' ),
					'type'           => 'top_bar',
					'status'         => 'draft',
					'message'        => __( 'Please review this important update before continuing.', 'bellepopups' ),
					'button_text'    => __( 'Read the update', 'bellepopups' ),
					'trust_text'     => '',
					'image_layout'   => 'none',
					'frequency_type' => 'session',
					'trigger_type'   => 'on_load',
				),
			),
			'holiday_closure'       => array(
				'name'            => __( 'Holiday closure', 'bellepopups' ),
				'description'     => __( 'Set expectations clearly during holidays or a temporary closure.', 'bellepopups' ),
				'use'             => __( 'Notices', 'bellepopups' ),
				'objective'       => __( 'Temporary closure', 'bellepopups' ),
				'format_label'    => __( 'Compact notice', 'bellepopups' ),
				'preview_variant' => 'compact_closure',
				'image_note'      => __( 'Add dates in the schedule step before activating it.', 'bellepopups' ),
				'data'            => array(
					'style_preset'   => 'warm',
					'title'          => __( 'Holiday closure', 'bellepopups' ),
					'type'           => 'compact_notice',
					'status'         => 'draft',
					'message'        => __( 'We are taking a short break and will reply when we return.', 'bellepopups' ),
					'button_text'    => __( 'See opening times', 'bellepopups' ),
					'trust_text'     => '',
					'image_layout'   => 'none',
					'frequency_type' => 'session',
					'trigger_type'   => 'after_delay',
					'delay_seconds'  => 2,
				),
			),
			'waiting_list'          => array(
				'name'            => __( 'Waiting list', 'bellepopups' ),
				'description'     => __( 'Turn unavailable appointments or products into a useful next step.', 'bellepopups' ),
				'use'             => __( 'Bookings', 'bellepopups' ),
				'objective'       => __( 'Waiting list', 'bellepopups' ),
				'format_label'    => __( 'Centered popup', 'bellepopups' ),
				'preview_variant' => 'centered_waiting_list',
				'image_note'      => __( 'Link the button to your waiting-list page or contact form.', 'bellepopups' ),
				'data'            => array(
					'style_preset'   => 'clinical',
					'title'          => __( 'Waiting list', 'bellepopups' ),
					'type'           => 'modal',
					'status'         => 'draft',
					'top_label'      => __( 'Next availability', 'bellepopups' ),
					'message'        => __( 'Join the waiting list and we will let you know when a place becomes available.', 'bellepopups' ),
					'button_text'    => __( 'Join waiting list', 'bellepopups' ),
					'trust_text'     => __( 'No commitment. We will contact you first.', 'bellepopups' ),
					'image_layout'   => 'none',
					'frequency_type' => 'days',
					'frequency_days' => 7,
					'trigger_type'   => 'after_delay',
					'delay_seconds'  => 4,
				),
			),
			'whatsapp_contact'      => array(
				'name'            => __( 'WhatsApp contact', 'bellepopups' ),
				'description'     => __( 'Offer a familiar contact route without interrupting the visit.', 'bellepopups' ),
				'use'             => __( 'Contact', 'bellepopups' ),
				'objective'       => __( 'WhatsApp', 'bellepopups' ),
				'format_label'    => __( 'Floating banner', 'bellepopups' ),
				'preview_variant' => 'floating_contact',
				'image_note'      => __( 'Paste your own WhatsApp link in the button field.', 'bellepopups' ),
				'data'            => array(
					'style_preset'   => 'minimalist',
					'title'          => __( 'WhatsApp contact', 'bellepopups' ),
					'type'           => 'floating_banner',
					'status'         => 'draft',
					'message'        => __( 'Do you have a question? Send us a message and we will help you.', 'bellepopups' ),
					'button_text'    => __( 'Open WhatsApp', 'bellepopups' ),
					'trust_text'     => __( 'We reply during business hours.', 'bellepopups' ),
					'image_layout'   => 'none',
					'frequency_type' => 'session',
					'trigger_type'   => 'after_delay',
					'delay_seconds'  => 3,
				),
			),
		);

		$visual_styles = new VisualStyleService();
		$styles        = $visual_styles->get_style_presets();
		foreach ( $presets as $preset_id => $preset ) {
			$style_id = isset( $preset['data']['style_preset'] ) ? sanitize_key( $preset['data']['style_preset'] ) : VisualStyleService::DEFAULT_STYLE_PRESET;

			if ( isset( $styles[ $style_id ] ) ) {
				$presets[ $preset_id ]['data'] = array_merge( $styles[ $style_id ]['values'], $preset['data'] );
			}
			if ( isset( self::PRESET_COLORWAYS[ $preset_id ] ) ) {
				$presets[ $preset_id ]['data'] = array_merge( $presets[ $preset_id ]['data'], self::PRESET_COLORWAYS[ $preset_id ] );
			}
			$presets[ $preset_id ]['data']['animation'] = $preset['data']['animation'] ?? VisualStyleService::DEFAULT_ANIMATION;
		}

		return $presets;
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
	 * Get canonical preview data for one preset.
	 *
	 * @param string $preset_id Preset id.
	 * @return array<string, mixed>
	 */
	public function get_preview_data( string $preset_id ): array {
		$preset = $this->get_preset( $preset_id );

		if ( ! $preset ) {
			return array();
		}

		$data        = isset( $preset['data'] ) && is_array( $preset['data'] ) ? $preset['data'] : array();
		$button_text = trim( $this->get_scalar_string( $data, 'button_text' ) );
		$message     = trim( $this->get_scalar_string( $data, 'message' ) );
		$name        = $this->get_scalar_string( $preset, 'name' );

		return array(
			'title'            => $name,
			'type'             => sanitize_key( $this->get_scalar_string( $data, 'type', 'modal' ) ),
			'message'          => '' !== $message ? $message : $name,
			'topLabel'         => $this->get_scalar_string( $data, 'top_label' ),
			'highlightText'    => $this->get_scalar_string( $data, 'highlight_text' ),
			'highlightSize'    => $this->get_absolute_integer( $data, 'highlight_size', VisualStyleService::DEFAULT_HIGHLIGHT_SIZE ),
			'highlightColor'   => $this->get_scalar_string( $data, 'highlight_color', $this->get_scalar_string( $data, 'accent_color', VisualStyleService::DEFAULT_HIGHLIGHT_COLOR ) ),
			'highlightWeight'  => $this->get_scalar_string( $data, 'highlight_weight', VisualStyleService::DEFAULT_HIGHLIGHT_WEIGHT ),
			'buttonText'       => '' !== $button_text ? $button_text : __( 'Learn more', 'bellepopups' ),
			'hasButton'        => true,
			'trustText'        => $this->get_scalar_string( $data, 'trust_text' ),
			'bgColor'          => $this->get_scalar_string( $data, 'bg_color', '#ffffff' ),
			'titleColor'       => $this->get_scalar_string( $data, 'title_color', $this->get_scalar_string( $data, 'text_color', '#101010' ) ),
			'textColor'        => $this->get_scalar_string( $data, 'text_color', '#101010' ),
			'accentColor'      => $this->get_scalar_string( $data, 'accent_color', '#d0963f' ),
			'buttonTextColor'  => $this->get_scalar_string( $data, 'button_text_color', VisualStyleService::DEFAULT_BUTTON_TEXT_COLOR ),
			'closeColor'       => $this->get_scalar_string( $data, 'close_color', '#101010' ),
			'cornerStyle'      => sanitize_key( $this->get_scalar_string( $data, 'corner_style', 'soft' ) ),
			'format'           => sanitize_key( $this->get_scalar_string( $data, 'campaign_format', 'auto' ) ),
			'buttonRadius'     => sanitize_key( $this->get_scalar_string( $data, 'button_radius', 'soft' ) ),
			'stylePreset'      => sanitize_key( $this->get_scalar_string( $data, 'style_preset', 'minimalist' ) ),
			'spacingPreset'    => sanitize_key( $this->get_scalar_string( $data, 'spacing_preset', 'balanced' ) ),
			'typographyPreset' => sanitize_key( $this->get_scalar_string( $data, 'typography_preset', 'balanced' ) ),
			'animation'        => sanitize_key( $this->get_scalar_string( $data, 'animation', 'fade' ) ),
			'image'            => array(
				'id'           => 0,
				'url'          => '',
				'alt'          => '',
				'layout'       => sanitize_key( $this->get_scalar_string( $data, 'image_layout', 'none' ) ),
				'position'     => sanitize_key( $this->get_scalar_string( $data, 'image_position', 'center' ) ),
				'positionX'    => $this->get_absolute_integer( $data, 'image_position_x', 50 ),
				'positionY'    => $this->get_absolute_integer( $data, 'image_position_y', 50 ),
				'overlay'      => $this->get_absolute_integer( $data, 'image_overlay', 25 ),
				'overlayColor' => $this->get_scalar_string( $data, 'image_overlay_color', '#101010' ),
			),
		);
	}

	/**
	 * Get canonical preview data for one campaign type.
	 *
	 * @param string $type Campaign type.
	 * @return array<string, mixed>
	 */
	public function get_type_preview_data( string $type ): array {
		$type      = sanitize_key( $type );
		$preset_id = self::TYPE_THUMBNAILS[ $type ] ?? self::TYPE_THUMBNAILS['modal'];

		return $this->get_preview_data( $preset_id );
	}

	/**
	 * Read a scalar string from preset data.
	 *
	 * @param array<string, mixed> $data Data.
	 * @param string               $key Key.
	 * @param string               $default_value Default value.
	 */
	private function get_scalar_string( array $data, string $key, string $default_value = '' ): string {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? (string) $value : $default_value;
	}

	/**
	 * Read an absolute integer from preset data.
	 *
	 * @param array<string, mixed> $data Data.
	 * @param string               $key Key.
	 * @param int                  $default_value Default value.
	 */
	private function get_absolute_integer( array $data, string $key, int $default_value ): int {
		$value = $data[ $key ] ?? $default_value;

		return is_scalar( $value ) ? abs( (int) $value ) : $default_value;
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
