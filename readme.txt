=== BellePopups ===
Contributors: bellewebstudio
Tags: popup, announcement bar, modal, banner, accessibility
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create professional, responsive, and accessible popups with guided templates and controlled visual styles. Free, without upsells or a complex builder.

== Description ==

= Professional popups without a complex builder =

BellePopups is a guided popup editor for creating responsive modal windows, announcement bars, floating banners, side notices, and compact notices without code.

Start with one of 17 practical templates, choose a visual style, and check the result in the live desktop or mobile preview. Controlled typography, colors, alignment, and subtle animations make professional results easier without adding a free-form canvas.

Choose where and when each campaign appears with page targeting, device controls, date scheduling, triggers and visitor frequency settings.

Accessibility is built into the experience with keyboard-friendly modals, focus management, Escape support, reduced motion, and accessible names.

BellePopups is entirely free. It has no Pro tier, locked controls, ads, telemetry, external fonts, or required external services.

Key features:

* A guided editor with a large, faithful responsive preview.
* 17 practical templates for bookings, offers, email updates, launches, notices, temporary closures, waiting lists, contact, and more.
* Eight controlled visual styles with typography, color, alignment, and animation choices.
* Responsive centered popups, top and bottom bars, floating banners, side notices, and compact notices.
* Independent mobile image height and focal-position controls with safe inheritance from desktop and tablet framing.
* Keyboard-friendly modal behavior with focus trapping, restoration, Escape, inert page content, and reduced-motion support.
* Display rules for the whole website, the home page, or selected locations.
* Optional start and end dates.
* Device targeting for all devices, desktop, or mobile.
* Display frequency after a visitor closes a notice.
* Essential on-load, delay, and scroll triggers.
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

Yes. It includes 17 differentiated templates for common goals such as bookings, promotions, email updates, launches, important notices, temporary closures, waiting lists, contact, and seasonal campaigns. A template always opens as a draft with no destination URL or image carried over, so you can review it safely.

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

1. Large responsive preview inside the guided campaign editor.
2. Controlled visual styles with live customization.
3. Ready-to-use templates for common business goals.
4. Mobile image framing and focal-position controls.
5. Display rules for locations, devices, dates, triggers, and visitor frequency.
6. Campaign overview for reviewing, activating, pausing, and managing notices.

== Changelog ==

= 0.2.2 =

* Added explicit create and update validation so invalid update requests cannot create campaigns.
* Kept CTA visibility consistent between the editor preview and the published frontend.
* Preserved conditional CTA settings when saving with the button disabled.

= 0.2.1 =

* Improved frontend style isolation so theme and builder CSS cannot alter popup spacing and layout unexpectedly.
* Protected campaign text, CTA buttons, images, and the close button from conflicting global styles.
* Improved visual consistency between the editor preview and the published frontend.

= 0.2.0 =

* Added eight controlled visual styles and four title styles.
* Expanded the template library to 17 practical, draft-safe starting points for common business goals.
* Added None, Fade, Slide, and Zoom entrance animations with reduced-motion support.
* Added left, center, and right alignment for campaign content across all six formats.
* Improved the responsive editor preview, template gallery, image controls, and mobile image framing.
* Improved modal accessibility, conditional controls, and compatibility with Divi Visual Builder.
* Preserved the appearance of existing 0.1.x campaigns until a new style is chosen.

= 0.1.7 =

* Enlarged the campaign editor preview on wide screens while preserving responsive geometry.
* Clarified image overlay controls and draft saving, including clean state after a successful first save.
* Added a subtle campaign entrance that respects reduced-motion preferences.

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
