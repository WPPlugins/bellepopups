=== BellePopups ===
Contributors: bellewebstudio
Tags: popup, popup builder, modal, promotions, accessibility
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.51
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create a responsive WordPress popup with an image, text and a button. Preview three layouts and choose where, when and how often it appears.

== Description ==

Turn a product photo and a short message into a timed promotion, a booking invitation or a store announcement. Start with a blank popup, arrange the content and check the result on desktop, tablet and mobile.

= Build a Black Friday offer =

1. Open BellePopups and choose Create popup. Give the design a name so you can find it in My popups.
2. Choose Add, then Image. Pick a photo from the WordPress Media Library. Set its alternative text there. Choose a square crop and check the whole bottle in each view.
3. Add a short heading, the discount and the terms as separate text blocks. Use Enter for a line break. Adjust the font size and alignment for each screen.
4. Insert a spacer above the button. Try 28 px on desktop and 20 px on mobile. When the copy gets taller, a side photo fills its column with 10 px above and below. Check the focal point after adding space. Drag elements to change their order.
5. Add a button and paste the address of the collection. Set up any discount in your shop separately.
6. Save the design to open the display settings. Select the pages, devices, trigger, frequency and optional dates. Keep the popup inactive until you have checked all three views and the link.
7. Choose Active and save the settings. Test the page as a visitor. Pause the popup in My popups when the offer ends.

The visual editor currently uses Spanish labels. The English screenshots show translated labels for guidance. Look for Crear popup, Agregar, Guardar and Mis popups in the editor.

= One design across three screens =

* Combine up to four text blocks, one image and one button. Each text block accepts up to 150 characters. The button label accepts up to 30.
* Choose a left or right image column on desktop and tablet, or follow the block order. Mobile stacks the blocks. Desktop width follows the content up to 780 px.
* Set the image width, crop and focal point separately for each view. Adjust corner radius, border and shadow.
* Change the background, overlay opacity, close icon, entrance and exit effects. A button can open a link or close the popup.
* Check each view as you edit. If a change would exceed the available height, shorten the copy, use a wider crop or reduce the spacing.

= Where and when =

Choose the whole site, the homepage, specific pages or exclusions. Target all devices, desktop and tablet together, or mobile only. Open the popup on page load, after a delay, at a scroll threshold or when someone clicks a link or button.

After dismissal, show it again on each visit, once per session or after a chosen number of days. Optional dates let you schedule an offer. Check the time zone in WordPress before scheduling.

== Installation ==

1. In WordPress, open Plugins > Add New Plugin and search for BellePopups by BelleWeb. Alternatively, upload the installable ZIP.
2. Install and activate BellePopups.
3. Open BellePopups in the admin menu and choose Create popup.

== Frequently Asked Questions ==

= What happens to older notices? =

New designs start as a centered popup. Existing notices, including bars and banners, remain editable in their original editor.

= Can I use different content on mobile? =

The content and block order are shared. Adjust text size, text and button alignment, photo framing and spacer height for each view. Set a spacer to zero to remove that gap in one view.

= Why is the popup missing? =

Check its status, page, device, dates and trigger. A previous dismissal can suppress it. Try a private window. A design that cannot fit a very short screen can be hidden instead of displaying an internal scrollbar.

= How do I open it from a button? =

Choose the click trigger in the display settings. Copy the generated link to the button on your page. Keep the popup active on that page.

= Can I add a signup form or apply a discount? =

Use the button to link to a page with your form or to your store. Your form plugin collects the details and your shop applies the discount.

= Can visitors use a keyboard? =

Visitors can navigate the dialog with Tab and dismiss it with Escape. The popup supports reduced motion.

= What if I use a cache or CDN? =

Scheduled changes rely on WP-Cron. If an old offer remains visible, clear the page cache and any external CDN cache. Developers can connect the bellepopups_purge_page_cache action to a cache provider.

== Privacy ==

BellePopups does not add its own tracking, analytics or cookies. Depending on the frequency setting, sessionStorage or localStorage may remember a dismissal and its expiry. The plugin does not require an external account.

== Uninstall ==

Uninstalling the plugin preserves saved notices to avoid accidental loss.

== Screenshots ==

1. A Black Friday offer with a photo, four text blocks and a button.
2. Start with an empty popup and the Add menu.
3. Set the discount size and weight in the desktop view.
4. Adjust the image column on tablet.
5. Choose a square crop and focal point on mobile.
6. Set the pages, devices, delay, frequency and activation status.
7. Adjust the spacer above the button on desktop.
8. Choose a separate spacer height on mobile.

== Changelog ==

= 0.3.51 =

* Keep the chosen crop when fitting a stacked image on short screens. Reserve room for the close button below the WordPress toolbar.

= 0.3.50 =

* Place the close button outside every new editor popup and use 10 px insets for image layouts.

= 0.3.49 =

* Extend side photos to match taller text while keeping the 10 px top and bottom insets.

= 0.3.48 =

* Choose contrasting button text when its color is missing or invalid.

= 0.3.47 =

* Use 10 px around side-by-side photos.
* Fit desktop width automatically to text, buttons and image column proportions, up to 780 pixels.

= 0.3.44 =

* Choose left, right or block order separately for desktop and tablet.

= 0.3.43 =

* Fill the photo column on short landscape screens without stretching the image.

= 0.3.41 =

* Recover popups after rotation and fit photo layouts on short landscape screens.

= 0.3.40 =

* Restore page and post search and check all layout heights before activation.

= 0.3.39 =

* Prevent deletion from expanding images beyond the layout limit.
* Restart editor previews independently when switching effects.

= 0.3.38 =

* Discard rejected image selections across all device views.
* Match the WordPress menu icon to the editor.

= 0.3.36 =

* Recheck stored campaign dates in the browser to prevent expired offers on cached pages.
* Limit popup height during editing. New popup designs cannot scroll internally.
* Keep keyboard focus on the close icon when a popup opens and bring focused actions into view.
* Added a blank visual popup editor with responsive previews and draggable elements.
* Updated the welcome screen and popup list. Existing campaigns keep their original editor.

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
