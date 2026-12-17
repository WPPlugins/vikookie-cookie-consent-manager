=== Vikookie – Cookie Consent Manager ===
Contributors: vikral8
Tags: cookie consent, gdpr, ccpa, cookie banner, privacy
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A production-ready cookie consent manager supporting GDPR, CCPA, UK GDPR, LGPD, PIPEDA, APPI, PDPA, POPIA, and more.

== Description ==

**Vikookie – Cookie Consent Manager** is a comprehensive, production-ready cookie consent solution for WordPress that helps website owners implement privacy-compliant consent banners.

> **Legal Disclaimer:** This plugin provides tools to help you comply with privacy regulations. It does not constitute legal advice and does not guarantee legal compliance. Please consult qualified legal counsel for your specific situation.

= Key Features =

**Consent Banner**
* Multiple display modes: Bottom Bar, Top Bar, Floating Box, Center Modal, Full-screen Overlay
* Accept All, Reject All, and Manage Preferences buttons
* No pre-checked boxes, no dark patterns
* Fully responsive and accessible (WCAG 2.1 AA)

**Cookie Categories**
* Essential (always active), Functional, Analytics, Marketing
* Unlimited custom categories

**Script Blocking Engine**
* Automatically blocks Google Analytics, Google Tag Manager, Meta Pixel, Microsoft Clarity, Hotjar, LinkedIn Insight Tag, TikTok Pixel, and more
* Handles external scripts, iframes, and YouTube and Vimeo embeds
* Inline scripts can be held back by giving them `type="text/plain" data-gccm-category="analytics"` (or another category)
* MutationObserver for dynamically added scripts

**Google Consent Mode v2**
* Full GCM v2 implementation: ad_storage, analytics_storage, ad_user_data, ad_personalization
* Default denied signals injected before GTM loads

**Geolocation**
* Optional (off by default): detect the visitor's country and apply the matching consent model
* Configurable rules for the EU/EEA, UK, United States and Brazil, plus fixed rules for Canada, Japan, Singapore, Thailand, South Africa, Australia and New Zealand
* Falls back to strict mode if detection fails

**Cookie Scanner**
* Scan pages and detect cookies and third-party scripts
* Scheduled via WP-Cron (weekly automatic scan)
* Classifies cookies into categories automatically

**Compliance Support**
* GDPR (European Union)
* ePrivacy Directive (EU Cookie Law)
* UK GDPR / PECR
* CCPA/CPRA (California)
* LGPD (Brazil)
* PIPEDA (Canada)
* APPI (Japan)
* PDPA (Singapore & Thailand)
* POPIA (South Africa)
* Australian Privacy Act
* New Zealand Privacy Act

**Design & Customisation**
* Themes: Light, Dark, Minimal, Glassmorphism
* Customise the primary colour, banner text and button labels
* Optional logo (by URL)
* Live preview in admin

**Developer-Friendly**
* Action and filter hooks
* REST API (gccm/v1)
* WP-CLI commands
* Translation-ready

= Performance =
* No jQuery on frontend
* Vanilla JavaScript (<30 KB)
* CSS <10 KB
* Transients and object caching support

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/vikookie-cookie-consent-manager/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Cookie Consent → Settings** to configure
4. Go to **Cookie Consent → Banner Design** to customise your banner
5. Go to **Cookie Consent → Compliance Settings** to set your consent mode
6. Run a **Cookie Scanner** scan to detect scripts on your site
7. Assign detected scripts to categories in **Script Manager**

== Frequently Asked Questions ==

= Does this plugin guarantee GDPR compliance? =

No. This plugin provides tools to help implement a consent mechanism. Legal compliance depends on your specific configuration, your privacy policy, and many other factors. Always consult qualified legal counsel.

= Does it work with Google Tag Manager? =

Yes. The plugin implements Google Consent Mode v2, which integrates directly with GTM. Enable GCM v2 in the Consent Mode settings.

= Will it slow down my site? =

The frontend assets are under 30 KB (JS) and 10 KB (CSS), with no jQuery dependency. The banner loads asynchronously.

= Does it support multilingual sites? =

All plugin strings use WordPress translation functions. Banner text entered in the settings is stored as a single value, so it is shown in one language.

= Can I create custom cookie categories? =

Yes. Go to Cookie Consent → Consent Categories and add unlimited custom categories.

== Screenshots ==

1. Cookie consent banner (bottom bar, light theme)
2. Preferences modal
3. Admin dashboard
4. Banner design with live preview
5. Compliance settings
6. Cookie scanner results
7. Consent logs
8. Consent categories
9. Script manager
10. Geo rules
11. Google Consent Mode v2 settings
12. Import / export
13. General settings

== Changelog ==

= 1.0.3 =
* Fix: the Cookie Scanner stopped with a fatal error when a scanned page set more than one cookie. This affected manual scans, the weekly automatic scan and `wp gccm scan`.
* Fix: `wp gccm scan` now scans the URL it is given (`wp gccm scan <url>`). The `--url` option was taken by WP-CLI itself, so the home page was always scanned.

= 1.0.2 =
* Fix: the Detected Scripts table failed to create on MySQL/MariaDB servers with a 767-byte index limit (older InnoDB row formats).
* Fix: activation no longer records the database version unless every table was created; a failed install is retried and explained in an admin notice.
* Database tables now use the format dbDelta() requires.
* The screen-reader-only CSS class is now prefixed so it cannot restyle a theme's own class.

= 1.0.1 =
* Fix: accepted categories are now recorded in consent logs.
* Fix: Google Consent Mode updates now grant the signals mapped to accepted categories.
* Fix: Enable Plugin, Exclude Admin Users, Excluded Pages, Block Scripts, Store Consent Logs, Store IP Hashes, Geo Rules and Consent Mode default states are now applied.
* Fix: "Remove Data on Uninstall" is honoured when the plugin is deleted.
* Fix: settings export/import, Reset All Data, dashboard counts, the Consent Logs and Cookie Scanner pages, the REST API and WP-CLI commands.
* Security: stricter validation of settings and imported values; consent CSV exports are protected against spreadsheet formula injection.
* Geolocation is off unless enabled, and uses REMOTE_ADDR unless proxy headers are trusted via the `gccm_trusted_ip_headers` filter.

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.3 =
Fixes a fatal error in the Cookie Scanner on pages that set more than one cookie.

= 1.0.2 =
Fixes database table creation on servers with older InnoDB settings.

= 1.0.1 =
Bug-fix release: consent categories are now recorded, and several settings that were saved but not applied now take effect.

== External services ==

This plugin connects to one external service, ip-api.com, and only when the site administrator enables Geolocation. It makes no other external connections.

= ip-api.com (visitor country detection) =

**What it is and what it is used for:** ip-api.com is an IP geolocation API. When Geolocation is enabled, the plugin uses it to find the visitor's country, so that it can apply the matching consent model (GDPR, CCPA, LGPD, etc.).

**What data is sent:** The visitor's IP address, in the request URL (`http://ip-api.com/json/{IP}?fields=countryCode&lang=en`). Only the country code is requested back. No other data is sent.

**When it is sent:** Server-side, when a visitor loads a page, and only if all of the following are true:

* Geolocation is enabled under Cookie Consent → Geo Rules (it is off by default);
* the request has no `CF-IPCountry` or `X-Country-Code` header giving the country;
* the visitor's IP address is a public address;
* there is no cached result for that IP address (results, including failed lookups, are cached for 24 hours by default; see Settings → Performance).

If the lookup fails, the fallback mode set on the Geo Rules page (GDPR by default) is applied.

**Notes:** ip-api.com's free endpoint uses plain HTTP, so the request is not encrypted. Its free tier is for non-commercial use only; commercial sites need an ip-api.com Pro plan or should leave Geolocation off.

This service is provided by ip-api.com: [Terms of Service](https://ip-api.com/docs/legal), [Privacy Policy](https://ip-api.com/docs/legal) (both on the same page).

= Domain names in the Script Blocker (no connection is made) =

The Script Blocker contains a list of URL fragments such as `googletagmanager.com/gtm.js`, `connect.facebook.net`, `widget.intercom.io`, `clarity.ms`, `hotjar.com` and `player.vimeo.com` (see `includes/frontend/class-script-blocker.php`). These are text patterns only. The plugin compares them with the `src` of scripts and iframes that the site owner has already added to the page, and holds matching ones back until the visitor consents to that category.

The plugin never loads, requests or sends any data to these domains. Once the visitor consents, the site owner's own scripts load as they would without this plugin, under the site owner's configuration and those services' own terms.

= Cookie Scanner (your own site only) =

The Cookie Scanner fetches pages with `wp_remote_get()` to list the cookies and scripts on them. The Cookie Scanner admin page and the weekly WP-Cron scan only fetch pages of your own site; the admin page refuses URLs on other hosts. The `wp gccm scan <url>` WP-CLI command fetches the URL the administrator gives it. The request sends only a normal HTTP GET with the user agent `VikookieConsent-Scanner/{version} (WordPress; {your site URL})`, and no visitor data.

