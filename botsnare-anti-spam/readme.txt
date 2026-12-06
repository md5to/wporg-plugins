=== BotSnare Anti-Spam ===
Contributors: md5to
Tags: anti-spam, spam, honeypot, contact form 7, comments
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Invisible anti-spam for comments, Contact Form 7, WPForms, WooCommerce and WordPress registration. No captcha, no puzzles, no external service.

== Description ==

Captchas annoy real people and still let bots through. **BotSnare Anti-Spam** stops automated submissions with four invisible layers that real visitors never notice:

1. **Honeypot** – an off-screen field with a site-specific name. Humans never see it; bots fill it in.
2. **Time trap** – a cryptographically signed timestamp. Forms submitted faster than a human can type (default 3 seconds) are rejected, and forged or missing tokens are caught.
3. **JavaScript token** – the browser has to compute a value after real interaction (mouse, keyboard, touch or scroll). Simple bots and form-posting scripts fail.
4. **Rate limits** – maximum submissions per visitor and form type in a sliding window (default 5 per 10 minutes).

= Protected out of the box =

* WordPress comments (send to Spam folder for review, or reject outright)
* Contact Form 7 (uses CF7's own spam flag and spam log)
* WPForms (Lite and Pro)
* WooCommerce "My Account" registration
* WordPress registration (wp-login.php?action=register)

= Dashboard and log =

* KPIs: blocked in 7 / 30 days, real submissions, spam share
* Bar chart of blocked attempts per day
* Breakdown by reason and by form
* Searchable blocked log with masked IPs and a text sample, automatic retention (default 30 days)
* Widget on the WordPress dashboard

= Privacy first =

* No external requests, no cookies, no tracking, no third-party captcha.
* IP addresses are stored only as a salted hash plus a masked form (203.0.113.x).
* Everything stays in your database and is removed on uninstall.

= Pro add-on (optional, separate plugin) =

This plugin is complete on its own. An optional BotSnare Pro add-on, sold separately on [md5to.com](https://md5to.com/plugins/), adds:

* **Content firewall** – maximum links per message, blocked words/phrases, block messages written in Cyrillic, CJK, Arabic or Thai.
* **Disposable e-mail blocking** – 190+ throw-away domains bundled, plus your own list (sub-domains included).
* **IP allow / deny lists** with CIDR ranges for IPv4 and IPv6.
* **Gravity Forms** protection.
* **Weekly e-mail digest** and **CSV export** of the blocked log.

= For developers =

* `botsnare_pre_verify` – return `allow`, a reason code, or `''` before checks run.
* `botsnare_verify` – add your own rules; return a reason code to block.
* `botsnare_fields_html` – change the hidden fields markup.
* `botsnare_blocked` (action) – fires after a submission is blocked.
* Protect any custom form: print `\MD5TO\BotSnare\Shield::fields( 'my_form' )` inside the form and call `\MD5TO\BotSnare\Shield::verify( 'my_form' )` when processing it (returns `''` for humans).

== Installation ==

1. Upload `botsnare-anti-spam` to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate it. Protection starts immediately with safe defaults.
3. Optional: review **BotSnare → Protection** to choose forms, layers, timing and rate limits.

== Frequently Asked Questions ==

= Do my visitors have to do anything? =

No. There is no captcha, checkbox or puzzle.

= What about visitors without JavaScript? =

If the JavaScript layer is on they see a short notice asking them to enable JavaScript. You can switch the JS layer off and keep the other three.

= I use full-page caching. Will forms break? =

The token is valid for 48 hours by default. If your cache lives longer, raise "Form expires after" or set it to 0 (never).

= My site is behind Cloudflare / a load balancer. =

Choose the matching IP source in the settings so rate limits use the real visitor IP.

= Are logged-in users checked? =

Not for comments by default ("Never check logged-in users").

= Does it slow my site down? =

The script is about 1 KB and only loads on pages that contain a protected form. Checks are a few hash comparisons.

= Where do blocked comments go? =

By default to the Spam folder with the reason saved, so nothing legitimate is lost. You can choose to reject them instead.

== Screenshots ==

1. Dashboard with blocked totals, daily chart and breakdown by reason and form.
2. Protection settings: forms, layers, timing, rate limits and comment handling.
3. Blocked log with reason, masked IP and message sample.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
