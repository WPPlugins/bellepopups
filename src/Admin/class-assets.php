<?php
/**
 * Admin assets.
 *
 * @package BellePopups
 */

namespace BellePopups\Admin;

use BellePopups\Service\CampaignImageService;
use BellePopups\Service\VisualStyleService;
use BellePopups\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assets.
 */
final class Assets {
	/**
	 * Register WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue assets Only on BellePopups admin screens.
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! current_user_can( Capabilities::manage_plugin() ) ) {
			return;
		}

		wp_enqueue_style(
			'bellepopups-admin-menu',
			BELLEPOPUPS_URL . 'assets/css/admin-menu.css',
			array(),
			BELLEPOPUPS_VERSION
		);

		$allowed_screens = array(
			'toplevel_page_bellepopups',
			'bellepopups_page_bellepopups-campaigns',
			'bellepopups_page_bellepopups-templates',
		);

		if ( ! in_array( $hook_suffix, $allowed_screens, true ) ) {
			return;
		}

		if ( 'bellepopups_page_bellepopups-campaigns' === $hook_suffix && $this->is_campaign_form_screen() ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-datepicker' );
		}

		wp_enqueue_style(
			'bellepopups-frontend-structure',
			BELLEPOPUPS_URL . 'assets/css/frontend.css',
			array(),
			BELLEPOPUPS_VERSION
		);

		wp_enqueue_style(
			'bellepopups-admin',
			BELLEPOPUPS_URL . 'assets/css/admin.css',
			array(),
			BELLEPOPUPS_VERSION
		);

		wp_enqueue_script(
			'bellepopups-admin',
			BELLEPOPUPS_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			BELLEPOPUPS_VERSION,
			true
		);

		wp_localize_script(
			'bellepopups-admin',
			'bellepopupsAdmin',
			array(
				'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
				'mediaTitle'             => __( 'Select campaign image', 'bellepopups' ),
				'mediaButton'            => __( 'Use this image', 'bellepopups' ),
				'selectImage'            => __( 'Select image', 'bellepopups' ),
				'changeImage'            => __( 'Change image', 'bellepopups' ),
				'emptyImage'             => __( 'No image selected', 'bellepopups' ),
				'noImage'                => __( 'No image', 'bellepopups' ),
				'imagePreviewLabel'      => __( 'Selected image for the campaign', 'bellepopups' ),
				'editLocations'          => __( 'Edit locations', 'bellepopups' ),
				'selectLocations'        => __( 'Select locations', 'bellepopups' ),
				'thisFormat'             => __( 'this format', 'bellepopups' ),
				/* translators: 1: image layout label, 2: campaign type label. */
				'layoutUnavailable'      => __( '%1$s is not available for %2$s. This format does not support images.', 'bellepopups' ),
				/* translators: 1: image layout label, 2: campaign type label, 3: fallback image layout label. */
				'layoutFallback'         => __( '%1$s is not available for %2$s. It will be shown as %3$s.', 'bellepopups' ),
				'onPageLoad'             => __( 'On page load', 'bellepopups' ),
				/* translators: %s: delay in seconds. */
				'afterSeconds'           => __( 'After %s seconds', 'bellepopups' ),
				/* translators: %s: scroll percentage. */
				'onScrollAt'             => __( 'On scroll at %s%%', 'bellepopups' ),
				'learnMore'              => __( 'Learn more', 'bellepopups' ),
				'noButton'               => __( 'No button', 'bellepopups' ),
				'noSelectedLocations'    => __( 'No selected locations', 'bellepopups' ),
				'fieldInvalid'           => __( 'Review this field before saving.', 'bellepopups' ),
				'automatic'              => __( 'Automatic', 'bellepopups' ),
				'button'                 => __( 'Button', 'bellepopups' ),
				'everyPageLoad'          => __( 'Every time the page loads', 'bellepopups' ),
				'fromNowNoEndDate'       => __( 'From now, no end date', 'bellepopups' ),
				/* translators: 1: start date, 2: end date. */
				'fromTo'                 => __( 'From %1$s to %2$s', 'bellepopups' ),
				/* translators: %s: start date in the JavaScript preview summary. */
				'fromDate'               => __( 'Starting %s', 'bellepopups' ),
				/* translators: %s: end date. */
				'untilDate'              => __( 'Until %s', 'bellepopups' ),
				/* translators: %d: number of days. */
				'doNotShowForDay'        => __( 'Do not show again for %d day', 'bellepopups' ),
				/* translators: %d: number of days. */
				'doNotShowForDays'       => __( 'Do not show again for %d days', 'bellepopups' ),
				'selectedLocation'       => __( '1 selected location', 'bellepopups' ),
				/* translators: %d: selected locations count. */
				'selectedLocations'      => __( '%d selected locations', 'bellepopups' ),
				/* translators: %d: remaining selected location count. */
				'andMore'                => __( 'and %d more', 'bellepopups' ),
				'bookAppointment'        => __( 'Book appointment', 'bellepopups' ),
				'buttonNoUrl'            => __( 'The button is shown as a reference, but it will not navigate until you add a link.', 'bellepopups' ),
				'buttonPreviewOnly'      => __( 'The button is shown as a reference and does not navigate in this view.', 'bellepopups' ),
				'defaultPreviewMessage'  => __( 'Message for your clients', 'bellepopups' ),
				'campaignMessage'        => __( 'Campaign message', 'bellepopups' ),
				'contrastText'           => __( 'Text on background', 'bellepopups' ),
				'contrastTitle'          => __( 'Title on background', 'bellepopups' ),
				'contrastButton'         => __( 'Button text on button', 'bellepopups' ),
				'contrastClose'          => __( 'Close icon on background', 'bellepopups' ),
				'contrastPass'           => __( 'Good contrast', 'bellepopups' ),
				'contrastWarning'        => __( 'Contrast warning: requires at least', 'bellepopups' ),
				'interactiveColorFactor' => '0.84',
				'previousMonth'          => __( 'Previous month', 'bellepopups' ),
				'nextMonth'              => __( 'Next month', 'bellepopups' ),
				'dateFormat'             => $this->get_site_date_format(),
				'datepickerFormat'       => $this->get_datepicker_format(),
				'monthNames'             => $this->get_month_names( 'F' ),
				'monthNamesShort'        => $this->get_month_names( 'M' ),
				'dayNames'               => $this->get_day_names( 'l' ),
				'dayNamesShort'          => $this->get_day_names( 'D' ),
				'dayNamesMin'            => $this->get_day_names( 'D' ),
				'imageLayouts'           => ( new CampaignImageService() )->get_layout_compatibility_for_admin(),
				'cornerRadii'            => ( new VisualStyleService() )->get_corner_radii(),
				'saveDraft'              => __( 'Save draft', 'bellepopups' ),
				'saveChanges'            => __( 'Save changes', 'bellepopups' ),
				'saving'                 => __( 'Saving...', 'bellepopups' ),
				'draftSaved'             => __( 'Draft saved.', 'bellepopups' ),
				'changesSaved'           => __( 'Changes saved.', 'bellepopups' ),
				'saveError'              => __( 'The campaign could not be saved. Please try again.', 'bellepopups' ),
				'unsavedChanges'         => __( 'You have unsaved campaign changes.', 'bellepopups' ),
			)
		);
	}

	/**
	 * Determine whether the current campaigns screen is rendering the form.
	 */
	private function is_campaign_form_screen(): bool {
		$action = sanitize_key( (string) filter_input( INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) );

		return 'new' === $action || 'edit' === $action;
	}

	/**
	 * Get the configured site date format.
	 */
	private function get_site_date_format(): string {
		$format = get_option( 'date_format' );

		return is_string( $format ) && '' !== $format ? $format : 'F j, Y';
	}

	/**
	 * Convert a WordPress/PHP date format into a jQuery UI datepicker format.
	 */
	private function get_datepicker_format(): string {
		$format       = $this->get_site_date_format();
		$replacements = array(
			'd' => 'dd',
			'j' => 'd',
			'm' => 'mm',
			'n' => 'm',
			'Y' => 'yy',
			'y' => 'y',
			'F' => 'MM',
			'M' => 'M',
		);
		$result       = '';
		$literal      = '';
		$escaped      = false;
		$length       = strlen( $format );

		for ( $index = 0; $index < $length; $index++ ) {
			$char = $format[ $index ];

			if ( $escaped ) {
				$literal .= $char;
				$escaped  = false;
				continue;
			}

			if ( '\\' === $char ) {
				$escaped = true;
				continue;
			}

			if ( isset( $replacements[ $char ] ) ) {
				if ( '' !== $literal ) {
					$result .= $this->quote_datepicker_literal( $literal );
					$literal = '';
				}
				$result .= $replacements[ $char ];
				continue;
			}

			if ( ctype_alpha( $char ) ) {
				$literal .= $char;
				continue;
			}

			if ( '' !== $literal ) {
				$result .= $this->quote_datepicker_literal( $literal );
				$literal = '';
			}
			$result .= $char;
		}

		if ( '' !== $literal ) {
			$result .= $this->quote_datepicker_literal( $literal );
		}

		return $result;
	}

	/**
	 * Quote a literal segment for jQuery UI Datepicker.
	 *
	 * @param string $literal Literal text.
	 */
	private function quote_datepicker_literal( string $literal ): string {
		return "'" . str_replace( "'", "''", $literal ) . "'";
	}

	/**
	 * Get localized month names for datepicker.
	 *
	 * @param string $format Date format.
	 * @return string[]
	 */
	private function get_month_names( string $format ): array {
		$names = array();

		for ( $month = 1; $month <= 12; $month++ ) {
			$name    = wp_date( $format, (int) gmmktime( 12, 0, 0, $month, 15, 2026 ) );
			$names[] = is_string( $name ) ? $name : '';
		}

		return array_values( array_filter( $names, 'is_string' ) );
	}

	/**
	 * Get localized day names for datepicker.
	 *
	 * @param string $format Date format.
	 * @return string[]
	 */
	private function get_day_names( string $format ): array {
		$names = array();

		for ( $day = 4; $day <= 10; $day++ ) {
			$name    = wp_date( $format, (int) gmmktime( 12, 0, 0, 1, $day, 2026 ) );
			$names[] = is_string( $name ) ? $name : '';
		}

		return array_values( array_filter( $names, 'is_string' ) );
	}
}
