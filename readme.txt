=== UKH Uptime Monitor ===
Contributors: khamami
Tags: uptime monitor, downtime alert, website monitoring, email alerts, status page
Requires at least: 5.8
Tested up to: 7.1.4
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Know the moment your WordPress site goes down — free uptime monitoring with instant email and Telegram alerts, response-time tracking and a public status page.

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

The free version checks every 5 minutes. Custom intervals are available in the Pro version.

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

== Changelog ==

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

= 1.0.4 =
Listing-only update: clearer description and expanded FAQ. No code changes — safe to update.

= 1.0.1 =
Renaming, prefix, and security fixes per WordPress.org Plugin Review Team guidelines.

= 1.0.0 =
Initial release.
