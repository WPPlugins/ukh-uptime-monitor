=== UKH Uptime Monitor ===
Contributors: khamami
Tags: uptime monitor, downtime alert, website monitoring, email alerts, status page
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Know the moment your site goes down — free uptime monitoring with email and Telegram alerts, response-time tracking and a public status page.

== Description ==

Your website can go down at 3 AM — and you will only find out hours later, when a customer complains.

UKH Uptime Monitor checks your WordPress site every 5 minutes, 24/7, and sends you an email alert the moment it goes down — and another one when it comes back up. No external service, no monthly fee, no account to create. Your data stays in your own WordPress database.

**Perfect for:** online shops, company websites, blogs, agencies and freelancers who manage client sites.

**What you get, free:**

* **Automatic monitoring** — your site is checked every 5 minutes via WP-Cron
* **Instant email alerts** — notified when your site goes down, and when it recovers
* **Telegram alerts** — the same down and recovery alerts sent to your Telegram, with a test button to verify your bot
* **Uptime dashboard** — uptime stats at a glance for the last 24 hours, 7 days and 30 days
* **Response time tracking** — see how fast (or slow) your site responds over time
* **Public status page** — share a live status page with your visitors using the `[ukhug_status]` shortcode
* **Dashboard widget** — a quick status check right from your WordPress dashboard
* **Activity log** — a complete history of every check, kept for 90 days
* **Lightweight and private** — no external dependencies, no bloat, no data sent to external servers

**Pro — $19/year:**

* **1-minute checks** — detect outages in 60 seconds instead of 5 minutes
* **PHP2Shell check** — find out whether your PHP version is vulnerable to the critical PHP2Shell bugs (CVE-2026-109618 and CVE-2026-109619), and what to do about it
* **Multi-site monitoring** — coming soon

Buy Pro at https://www.ukhtechnologies.my.id/ukh-uptime-monitor/ and activate it with your license key in the plugin settings.

**How it works:**

1. Install and activate the plugin.
2. UKH Uptime Monitor starts checking your site every 5 minutes.
3. If your site goes down, you receive an email alert immediately.
4. When your site comes back up, you receive a recovery notification.

That is all. No API key, no third-party account, no setup beyond entering your alert email.

== Installation ==

1. Upload the `ukh-uptime-monitor` folder to `/wp-content/plugins/`, or install via the WordPress plugin screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to UKH Uptime Monitor in the admin menu to configure settings.
4. Set your alert email and click "Check Now" to test.

== Frequently Asked Questions ==

= How often does it check my site? =

Every 5 minutes (300 seconds) via WP-Cron.

= Will it slow down my site? =

No. The plugin uses WP-Cron, which runs in the background. Each check is a single HTTP request that takes less than 1 second.

= Can I change the check interval? =

The free version checks every 5 minutes. After activating Pro, you can switch to 1-minute checks in Settings.

= Does the 1-minute check really run every minute? =

It runs on WP-Cron, which only triggers when your site gets visits — on a quiet site the real gap can be longer than 1 minute. For true 1-minute timing, set a real server cron that calls `wp-cron.php` every minute and disable the built-in WP-Cron loop. The same applies to the free 5-minute checks.

= What is Pro, and how do I activate it? =

Pro unlocks 1-minute checks, the PHP2Shell security check, and multi-site monitoring (coming soon). It costs $19/year. Buy it at https://www.ukhtechnologies.my.id/ukh-uptime-monitor/ — checkout is automatic via Midtrans (QRIS, bank transfer, e-wallet or card) and your license key appears right after payment, plus it is emailed to you. Then paste the key in the "UKH Uptime Monitor Pro" section of the plugin settings and click Activate. The plugin verifies the key with the license server; if the server cannot be reached it is accepted provisionally and verified automatically later.

= What is the PHP2Shell check? =

PHP2Shell (CVE-2026-109618 and CVE-2026-109619) are critical bugs in PHP's multipart parser that let an attacker take over a website with a single web request. The check compares your site's PHP version against the fixed releases — 8.2.35, 8.3.36, 8.4.27 and 8.5.12 — and reports VULNERABLE, PATCHED or UNKNOWN, with upgrade advice. PHP 8.1 and older are end-of-life and have no official fix. The check is version-based only: it never sends exploit probes, and it cannot tell whether an attack already happened. It is a Pro feature.

= Does it support Telegram alerts? =

Yes. Create a bot with @BotFather, paste the bot token and your chat ID in the Telegram Alerts section, and use "Send Test Message" to verify. Down and recovery alerts are then sent to Telegram as well as email.

= Does it work with caching plugins? =

Yes. UKH Uptime Monitor makes HTTP requests like a regular visitor, so it works with all caching plugins.

= What happens if my site is down? =

You will receive an email alert with details about when the outage started and what error was detected. When the site comes back up, you will receive a recovery notification.

= Can I share a status page with my visitors? =

Yes! Use the shortcode `[ukhug_status]` on any page to display a public status page.

= Does it store data locally? =

Yes. All data is stored in your WordPress database. No data is sent to external servers.

= Does it need an external service or an account? =

No. Unlike most uptime services, UKH Uptime Monitor runs entirely inside your own WordPress site. There is nothing to sign up for.

= Where can I get support? =

Use the support forum on WordPress.org. Please include your WordPress version, the plugin version, and what you see on the plugin's dashboard when reporting a problem.

= How can I help improve the plugin? =

If the plugin saved you from a silent outage, please leave a review on WordPress.org — it is the single biggest help for a free plugin, and it helps other site owners find it.

== Screenshots ==

1. Uptime dashboard — uptime stats for 24 hours, 7 days and 30 days, plus response time.
2. Settings — set your alert email and test with "Check Now".
3. Email alert — the downtime alert you receive the moment your site goes down.
4. Public status page — the `[ukhug_status]` status page your visitors see.
5. Dashboard widget and activity log — quick status from the dashboard and 90 days of check history.
6. Pro and PHP2Shell check — license activation and the PHP2Shell verdict for your PHP version.

== Changelog ==

= 1.2.0 =
* Added: Pro version — activate with a license key (UKH-PRO-XXXX-XXXX-XXXX) in the plugin settings.
* Added: 1-minute check interval (Pro) — select it in Settings after activating Pro.
* Added: PHP2Shell check (Pro) — version-based check for CVE-2026-109618 and CVE-2026-109619; reports VULNERABLE, PATCHED or UNKNOWN for your PHP version, with the fixed release and upgrade advice.
* Added: Indonesian translations for all new Pro and PHP2Shell strings.
* Fixed: admin menu icon (dashicons-shield-alt — the old shield-alt2 icon does not exist, the menu showed blank), Plugin Check i18n findings (translators comments and ordered placeholders) and database findings (prepared-SQL ignores for the trusted table name); Tested up to WordPress 7.2.

= 1.1.0 =
* Added: Telegram alerts — down and recovery alerts sent to Telegram via your own bot, with a test button in settings.
* Added: Indonesian translations for all new Telegram strings.

= 1.0.5 =
* Added: Indonesian (id_ID) translation — admin dashboard, settings, emails, status page and dashboard widget are now fully translatable; the text domain is loaded from the languages folder.

= 1.0.4 =
* Updated: Listing text rewritten for clarity — what the plugin does, who it is for, and that no external service is needed.
* Updated: Tested up to WordPress 7.1.4.
* Updated: FAQ expanded (external service, support, reviews).

= 1.0.3 =
* Fixed: Author/Plugin URI now point to a working URL (www.ukhtechnologies.my.id).
* Removed: "Tested up to" from main PHP file header (readme is the only source).
* Fixed: Public status page attribution now requires explicit opt-in (default off).
* Updated: Contributors list.

= 1.0.2 =
* Fixed: Public status page no longer displays attribution by default (Guideline 10 compliance).
* Added: Optional "Powered by UKH Uptime Monitor" credit toggle in settings (opt-in).
* Fixed: Contributors list now includes the WordPress.org username.

= 1.0.1 =
* Renamed to a distinctive, brand-prefixed name (UKH Uptime Monitor).
* All functions/classes/options now use the `ukhug_` prefix (4+ chars) to avoid collisions.
* Fixed security: HTTPS verification (sslverify=true) now enforced on monitoring requests.
* Fixed settings form to use the WordPress Settings API (options.php) so configuration is saved.
* Prefixed custom cron schedule (`ukhug_five_minutes`) to avoid collisions.
* Updated Plugin URI to working subdomain wp.ukhtechnologies.my.id.

= 1.0.0 =
* Initial release
* Automatic uptime monitoring every 5 minutes
* Email alerts for downtime and recovery
* Uptime dashboard with 24h/7d/30d stats
* Response time tracking
* Public status page via shortcode
* Dashboard widget
* 90-day activity log

== Upgrade Notice ==

= 1.2.0 =
New: Pro license activation, 1-minute checks and the PHP2Shell security check. Free features unchanged — safe to update.

= 1.0.4 =
Listing-only update: clearer description and expanded FAQ. No code changes — safe to update.

= 1.0.1 =
Renaming, prefix, and security fixes per WordPress.org Plugin Review Team guidelines.

= 1.0.0 =
Initial release.
