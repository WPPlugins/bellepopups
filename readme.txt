=== BellePopups ===
Contributors: bellewebstudio
Tags: popup, popup builder, announcement bar, modal, banner
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build responsive WordPress popups, announcement bars and banners with visual templates, triggers, scheduling and device controls.

== Description ==

= WordPress Popup Builder =

BellePopups is a visual WordPress popup builder for creating responsive popups, modal windows, announcement bars, floating banners and on-site notices without code.

Create promotional campaigns, booking reminders, special offers and important announcements with ready-to-use templates and a guided visual editor.

Choose where and when each campaign appears with page targeting, device controls, date scheduling, triggers and visitor frequency settings.

BellePopups is designed for beauty, aesthetics, wellness and service businesses that need clear visual messages without complex setup.

Version 0.1.5 includes:

* Centered popups.
* Top and bottom bars.
* Floating banners.
* Side notices.
* Compact notices.
* Basic templates for bookings, promotions, courses, gift cards, agenda notices, and seasonal campaigns.
* Display rules for the whole website, the home page, or selected locations.
* Optional start and end dates.
* Device targeting for all devices, desktop, or mobile.
* Display frequency after a visitor closes a notice.
* Basic visual settings for colors, borders, and button shape.
* Independent mobile image height and focal-position controls with safe inheritance from desktop and tablet framing.
* Quick admin actions to activate, pause, or move notices to the trash.

BellePopups does not make its own external requests, does not load its own external fonts, does not create its own cookies, and does not include its own external tracking.

== Installation ==

1. Upload the `bellepopups` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin from the WordPress Plugins screen.
3. Open BellePopups from the main admin menu.
4. Create a popup, review its display rules, and activate it when it is ready.

== Frequently Asked Questions ==

= What types of notices can I create in this version? =

You can create centered popups, top bars, bottom bars, floating banners, side notices, and compact notices.

= Does BellePopups include templates? =

Yes. It includes basic templates for common use cases such as bookings, promotions, courses, gift cards, agenda notices, and seasonal campaigns. When you use a template, the form is filled in so you can review it before saving.

= Can I choose where a popup appears? =

Yes. You can show it across the whole website, only on the home page, or on selected locations.

= Can I schedule popups by date? =

Yes. You can set an optional start date and end date. BellePopups uses those dates to decide whether a notice should be displayed.

= Can I show notices only on mobile or desktop? =

Yes. Each notice can be shown on all devices, only on desktop, or only on mobile.

= Does BellePopups include analytics or tracking? =

No. BellePopups does not include reports, visitor tracking, or its own analytics dashboard.

= Does the plugin connect to external platforms? =

No. BellePopups does not send data to external servers and does not make its own external requests.

= Does BellePopups create cookies? =

No. BellePopups does not create its own cookies.

= Why does BellePopups use browser storage? =

BellePopups may use `sessionStorage` or `localStorage` to remember that a visitor closed a notice and avoid showing it again too soon, depending on the configured frequency.

== Privacy ==

BellePopups does not send data to external servers and does not create its own cookies. To avoid showing a closed notice repeatedly, it may use browser local storage with keys prefixed with `bellepopups_*`.

This storage only remembers that a notice was closed and, when applicable, when that close state expires. It does not contain personal data, does not store IP addresses, does not store emails, and does not identify the visitor.

BellePopups does not include its own external tracking.

== Uninstall ==

In this version, BellePopups does not automatically delete notices created by the user when the plugin is uninstalled. This conservative behavior helps avoid accidental content loss.

== Screenshots ==

1. Campaign overview for creating, reviewing, activating and managing BellePopups campaigns.
2. Ready-to-use popup templates for beauty, wellness and service businesses.
3. Step-by-step visual editor for campaign content, format, imagery and styling.
4. A published BellePopups campaign displayed on a mobile website.
5. Display rules for locations, devices, dates, triggers and visitor frequency.
6. A published BellePopups campaign displayed on a desktop website.

== Changelog ==

= 0.1.6 =

* Prevented public campaign runtime from starting inside Divi Visual Builder.
* Kept modal dismissal behavior consistent for visitors, administrators, and other logged-in users.
* Preserved click-through and tap-through protection and normal frontend behavior.

= 0.1.5 =

* Modal popups can now be closed by clicking outside their content.
* Improved compatibility with visual editors after a popup is closed.
* Preserved keyboard navigation and focus restoration.
* Improved reliability when saving campaign drafts.

= 0.1.4 =

* Improved keyboard navigation for modal popups.
* Kept focus inside the popup while it is open.
* Restored focus correctly when the popup closes.
* Improved accessibility without changing page button or link behavior.

= 0.1.3 =

* Fixed the BellePopups brand display in translated admin interfaces.
* Prevented language packs from altering the product name.

= 0.1.2 =

* Added independent mobile image height and positioning controls while preserving desktop and tablet framing and existing campaign settings.
* Added campaign saving from any step of the editor.
* Added draft saving without requiring every campaign field to be completed first.
* Preserved each campaign's active or paused status when saving changes.
* Improved the responsive action bar on narrow screens.
* Corrected the canonical slide-in thumbnail when using a side image.
* Included complete Spanish translations in the plugin package for immediate localization.

= 0.1.1 =

* Unified campaign rendering across the editor, functional preview, frontend, and campaign thumbnails.
* Improved responsive behavior based on the popup's real available width, including safe side-image stacking without image cropping.
* Added viewport height limits, internal scrolling, and automatic recalculation after resize, orientation, and image-loading changes.
* Replaced isolated color pickers with synchronized visible HEX fields, color pickers, quick presets, and live contrast guidance.
* Derived button hover, focus, and active states from the saved campaign colors instead of fixed palette values.

= 0.1.0 =

* Initial plugin structure.
* BellePopups admin menu.
* Clean welcome screen and plugin entry point.
* Private internal post type for visual notices.
* Admin screens to create and edit basic notices.
* Frontend rendering for active notices with manual close control.
* Basic display rules for the whole website, home page, or selected locations.
* Basic trigger options: on page load, after a delay, or on scroll.
* Basic close frequency using browser storage, without plugin cookies.
* Basic visual settings for each notice: colors, borders, and button shape.
* Quick actions in the list screen to activate, pause, or move notices to the trash.
* Basic scheduling with optional start and end dates, without cron-based status changes.
* Device rules for all devices, desktop, or mobile.
* Basic templates for common campaign types without automatically saving anything.
