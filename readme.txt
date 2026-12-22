=== Abdullahki Basit Çerez Onay ===
Contributors: abdullahkitr0
Tags: cookies, cookie consent, gdpr, kvkk, consent
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Author URI: https://abdullahki.com

Cookie consent banner for GDPR and KVKK with a preference panel, category-based script blocking and consent logs.

== Description ==

Abdullahki Basit Çerez Onay ("Simple Cookie Consent") is a lightweight plugin that lets site owners without technical knowledge set up a cookie consent flow in a few minutes. The default interface texts are in Turkish and can be edited in the settings.

**Key features:**

* Cookie consent banner as a bottom bar, top bar or centered modal.
* Preference panel with four categories: Necessary (cannot be disabled), Functional, Analytics and Marketing.
* "Accept all", "Reject all" and "Manage preferences" buttons. The reject button is as prominent as the accept button, and no checkbox is pre-ticked.
* Persistent "Change cookie preferences" button and the `[abdkco_cerez_tercih_butonu]` shortcode.
* Consent is stored as JSON in a first-party cookie (`abdkco_consent`) for 12 months, with an optional localStorage backup.
* Visitors are asked for consent again automatically when the policy version is increased.
* Category-based script blocking: scripts are first printed as `type="text/plain"` and converted to real scripts once consent is given.
* Google Consent Mode v2 support (ad_storage, analytics_storage, ad_user_data, ad_personalization).
* Accessibility: keyboard navigation, focus trap, `role="dialog"`, `aria-modal`, closing with ESC and visible focus rings.
* Compatible with caching plugins: the banner HTML is the same for everyone, and its visibility is decided instantly from the consent cookie in the browser, so visitors who already consented never see the banner.
* Consent logs: custom database table, date filter, CSV export and automatic cleanup.
* Raw IP addresses are never stored; only a salted SHA-256 hash is kept.

**Legal notice:** This plugin does **not** guarantee compliance with KVKK or GDPR. It only provides a technical tool to collect consent, apply preferences and keep records. You should verify your site's cookie inventory, policies and records with your own legal counsel.

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/abdullahki-basit-cerez-onay`, or upload the zip file via Plugins > Add New.
2. Activate the plugin. Default settings and the consent log table are created automatically on activation.
3. Go to **Settings > Çerez Onay** to enter texts, colors and category-based scripts.
4. Publish your cookie/privacy policy as a page and select it on the General tab.
5. Optionally add the `[abdkco_cerez_tercih_butonu]` shortcode to your footer or a page so the preference panel can be opened from anywhere.

== Frequently Asked Questions ==

= Does the plugin guarantee KVKK/GDPR compliance? =

No. The plugin only provides technical tools (consent collection, preference management, script blocking, logging). Legal compliance depends on your cookie inventory, policy texts and processes.

= Is my IP address stored in the consent logs? =

No raw IP address is stored. The IP address is hashed with SHA-256 using the site's salt. Logs are deleted by a daily cron job once the retention period set on the Settings > Çerez Onay > Logs tab has passed.

= I use page caching. Will it work? =

Yes. The banner HTML is the same for all visitors; visibility and script execution are decided by the consent cookie in the browser. Note: when the REST nonce on a cached page expires, a new consent record may fail to reach the server; the visitor experience and cookie storage are not affected.

= Where do I add my Google Analytics / Ads code? =

Paste it, including the script tags, into the matching category field (for example Analytics – head) on the Settings > Çerez Onay > Scripts tab. When Consent Mode v2 is enabled, gtag signals are sent as "denied" by default and updated according to the visitor's choice.

= Who can edit the script fields? =

Only users with the `unfiltered_html` capability. Other users see the fields as read-only. Saved scripts are signed, and a script whose signature does not match (for example after the site's security salts change) is not printed until it is saved again.

= Is the reject button less prominent than the accept button? =

No. Both buttons have the same size and font weight; the reject button uses a secondary color but is equally prominent. No checkbox is pre-ticked.

== Screenshots ==

1. Cookie consent banner (bottom bar).
2. Preference panel with four categories.
3. Admin area – tabbed settings page.
4. Consent log list.

== Changelog ==

= 1.0.0 =
* Initial release: banner, preference panel, script blocking, Consent Mode v2, consent logs, CSV export and automatic cleanup.
