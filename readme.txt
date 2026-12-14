=== Spluggy Notification Bar ===
Contributors: spluggy
Tags: notification bar, sticky header, announcement bar, banner, sticky menu
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create announcement bars and sticky headers with a visual editor, display rules, scheduling, and no external services.

== Description ==

Spluggy Notification Bar lets you create announcement bars and make your existing site header sticky, without editing theme files or writing code.

Use notification bars to share promotions, shipping information, maintenance notices, product announcements, newsletter links, coupon codes, countdowns, and other messages. Use the sticky-header feature to keep your existing navigation visible as visitors scroll.

Create and manage your bars from the Spluggy menu in the WordPress dashboard. The editor includes a live preview and controls for content, appearance, placement, visibility, and scheduling.

= Notification bars =

* Display a bar at the top or bottom of the page.
* Choose fixed positioning or let the bar appear in the normal page flow.
* Add a message with supported formatting, links, and emoji, plus an optional icon, call-to-action button, and secondary link.
* Add a copyable coupon code, a countdown timer, or rotating messages.
* Start with one of eight notification templates: Announcement, Special offer, Free shipping, Website maintenance, Important notice, New product launch, Newsletter promotion, or Limited-time sale.
* Customize colors, gradients, background images, text size and weight, alignment, spacing, borders, shadows, and button shape.
* Let visitors close a bar and optionally provide a button to reopen it.
* Show a bar after a delay or after a scroll threshold, close it automatically, or control how often it appears after dismissal.
* Optionally animate the call-to-action button. The animation respects the visitor's reduced-motion preference.

= Sticky header =

* Make an existing theme header or navigation element sticky as visitors scroll.
* Detect common header elements on your homepage or enter a CSS selector.
* Test a selector before using it.
* Set the scroll distance that activates the sticky behavior.
* Choose no transition, a fade, or a slide, and set the transition duration.
* Optionally change the sticky header background, opacity, text color, and link color, or keep the theme's existing colors.
* Optionally hide the header while scrolling down and show it again while scrolling up.
* Enable or disable the sticky behavior separately on desktop, tablet, and mobile.

Spluggy applies sticky behavior to an existing element selected from your theme. It does not create a replacement navigation menu.

= Display rules and scheduling =

* Display a bar across the site, on the homepage, or on selected content.
* Target public post types, specific page or post IDs, and URL paths. URL path rules support asterisks as wildcards.
* Exclude specific page or post IDs and URL paths. Exclusions take priority.
* Choose whether a bar is visible to everyone, logged-in visitors, logged-out visitors, or selected user roles.
* Set start and end dates and times using the site's configured time zone.
* Control desktop, tablet, and mobile visibility for each bar.
* Combine selected display locations with OR logic. Visitor login and role conditions must also match.

Scheduling is evaluated when the page is requested and in the visitor's browser where applicable. Spluggy does not need a scheduled cron task to show or hide a bar at its configured start or end time.

= Manage your bars =

* Create and manage notification bars and sticky-header configurations from the Spluggy dashboard.
* Search and filter the list, preview a bar, duplicate it, enable or disable it, and delete it.
* Review warnings about configurations that may overlap.
* Export bar configurations and import them on another site. Imported bars are disabled so you can review them before publishing.
* Use the built-in Help & Troubleshooting page for selector examples, diagnostics, and practical guidance.

= Lightweight and privacy-conscious =

* No jQuery or front-end framework is required by the plugin.
* Front-end styles and scripts are enqueued only when an applicable Spluggy item is present on the page.
* The plugin does not connect to an external service or send site or visitor data to Spluggy.
* The plugin does not set cookies or collect personal information.
* If dismissal memory is enabled, the browser stores a small local value containing the bar identifier and a revision timestamp. Depending on the selected frequency, it uses sessionStorage or localStorage. This value stays in the visitor's browser and is not sent to the site.
* Message HTML is restricted to supported formatting elements and safe link protocols.
* Admin actions check user capabilities and request nonces. Settings and output are sanitized or escaped.
* The interface includes keyboard-operable controls, visible focus styles, right-to-left support, and translation-ready strings.

== Installation ==

1. In your WordPress dashboard, go to **Plugins → Add New Plugin**.
2. Search for **Spluggy Notification Bar**, then select **Install Now** and **Activate**. To install manually, download the plugin ZIP, go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP, and activate it.
3. Open **Spluggy** in the WordPress admin menu.
4. Select **Create New Bar**, choose a notification-bar type and template, and add your content.
5. Adjust the design, display rules, and schedule as needed.
6. Save or publish the bar, then use **View on site** to check the result.

To make an existing header sticky, open **Spluggy → Sticky Header**, create a sticky-header configuration, select or enter your theme's header CSS selector, test it, and save.

== Frequently Asked Questions ==

= How do I create an announcement bar? =

Open **Spluggy → Create New Bar**, choose a notification template, enter your message, and customize the appearance. Set the display rules and schedule, then publish the bar. Use **View on site** to check it on your website.

= How do I make my existing header sticky? =

Open **Spluggy → Sticky Header** and create a sticky-header configuration. Use **Detect on my homepage** to look for common header elements, or enter a CSS selector for your theme's header. Select the matching element, use **Test this selector**, set the scroll distance and transition, and save the configuration.

= What if the sticky header does not work or looks wrong? =

Themes use different markup and header structures. Open **Spluggy → Help & Troubleshooting** for selector examples and diagnostics. Try a selector for a larger header wrapper, confirm that the selector matches the intended element, and check whether your theme or another plugin already makes the header sticky. Clear any page or browser cache after changing the configuration.

= Can I show a bar only on selected pages? =

Yes. In the bar editor, open **Where to show it** and choose the selected-content option. You can target public post types, page or post IDs, and URL paths. You can also exclude IDs and paths. Exclusions take priority over inclusion rules.

= Can I show a bar only to logged-in users or specific roles? =

Yes. Use the visitor settings to show a bar to everyone, logged-in visitors, logged-out visitors, or selected WordPress user roles. When roles are selected, the visitor must be logged in and have one of those roles.

= Can I schedule a bar? =

Yes. Set a start date and time, an end date and time, or both in the **Schedule** section. Spluggy uses the time zone configured in WordPress under **Settings → General**. No cron job is required for the bar's schedule to be evaluated.

= What happens when a visitor closes a bar? =

The **Frequency** setting controls what happens after dismissal. You can show the bar on every page view, show it once per browser session, keep it dismissed for the current session, or keep it dismissed for a configured number of days. The selected behavior uses the visitor's browser storage, not a cookie. When a saved bar is edited, its revision changes and visitors who dismissed the previous revision can see the updated bar.

= Can visitors reopen a bar after closing it? =

Yes. Enable the reopen control in the bar editor. The visitor can use that control to display the bar again.

= Can I use a countdown timer or rotating messages? =

Yes. Enable the countdown in the editor and choose whether the countdown itself or the bar should be hidden when the countdown ends. You can also add additional messages and set the interval for rotating between them.

= Can I use shortcodes in a message? =

Yes. Enable **Run shortcodes in the message** for that bar. Shortcodes are processed by the plugins or theme that provide them. Only enable this option for shortcodes you trust.

= Does Spluggy use external services or collect visitor data? =

No. Spluggy does not connect to an external service, send data to Spluggy, set cookies, or collect personal information. If you enable dismissal memory, a small value is stored in the visitor's own browser using sessionStorage or localStorage. That value is not sent to your server.

= Does Spluggy work with page caching? =

The bar's schedule, delay, scroll trigger, countdown, and dismissal behavior are handled without requiring a cron job. Display rules that depend on a visitor's login state or role require your cache to serve the correct page variant to those visitors. Clear your cache after changing a bar. If a cache or optimization plugin delays or combines scripts, check the live page with those optimizations temporarily disabled.

= Will Spluggy slow down my website? =

Spluggy does not load its front-end stylesheet or script on pages where there is no applicable Spluggy item. It does not require jQuery or load external front-end libraries, fonts, or services. Actual performance depends on your theme, other plugins, hosting, and the number and complexity of active configurations.

= What happens to my bars when I deactivate or delete the plugin? =

Deactivating the plugin does not delete your bars or settings. When deleting the plugin, Spluggy keeps its saved data by default. To remove the saved bars and plugin settings during uninstall, enable **Delete all Spluggy data when the plugin is deleted** under **Spluggy → Settings** before deleting the plugin.

= Can I move my bars to another WordPress site? =

Yes. Use the export option in **Spluggy → Settings** to download a JSON file. On the destination site, use the import option to import that file. Imported bars are disabled by default, so you can review their content and display rules before enabling them.

== Screenshots ==

1. The Spluggy dashboard with bar summaries, a setup checklist, and recently edited items.
2. The creation wizard with the available notification-bar templates.
3. The notification-bar editor with live preview and content and design controls.
4. Sticky-header settings with selector detection, selector testing, and behavior controls.
5. Display rules for choosing where a bar appears and which visitors can see it.
6. An example notification bar displayed on a website.
7. The bars list with status, type, placement, and quick actions.

== Changelog ==

= 1.0.5 =
* Removed the custom CSS editor and moved the no-JavaScript display fallback into the enqueued assets.

= 1.0.4 =
* Updated the readme and release documentation to match the 1.0.4 plugin package.

= 1.0.2 =
* Initial public release.

== Upgrade Notice ==

= 1.0.4 =
Documentation and stable-tag metadata aligned with the 1.0.4 plugin package.
