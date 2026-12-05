=== Melanie Mattsson Sajtassistent ===
Contributors: melaniemattsson
Tags: security, speed, gdpr, health check, privacy
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A plain-language health check for small business sites: a score, one-click security and speed fixes, and a GDPR check for common privacy pitfalls.

== Description ==

Most site owners are not developers. They want to know one thing: is my site safe, fast and legal? Sajtassistent answers that in plain language, and fixes most problems with one click.

**Health check with a score**

Get a score from 0 to 100 and a short to-do list, most important first. Every point explains what is wrong, why it matters and what to do, without technical jargon. It checks, among other things:

* Updates for WordPress, plugins and themes
* Unused plugins that can still be attacked
* Old PHP versions, missing https and missing backups
* A user called "admin", visible error messages and risky registration settings
* Database clutter and oversized settings that slow every page down

**One-click security**

* Turn off the code editor in the admin
* Limit login attempts (5 tries, then a 15 minute pause)
* Hide whether a username exists on failed login
* Turn off XML-RPC
* Hide usernames from visitors (author scans and the REST API user list)
* Hide the WordPress version number
* Send basic security headers

**One-click speed**

* Remove the emoji script and embed discovery code
* Keep at most 5 revisions per page
* Calm down admin background requests
* Clean the database: old revisions, auto-drafts, trash and spam

**GDPR check**

* Is a privacy policy published?
* Scans your home page for services that send visitor data to other companies: Google Fonts, Google Analytics, Meta Pixel, TikTok, LinkedIn, Hotjar, YouTube, Google Maps, reCAPTCHA and Gravatar
* Warns when tracking runs without a cookie consent tool
* One-click fixes: stop loading Google Fonts, YouTube privacy-enhanced mode, shorten IP addresses on new comments

**Safe by default**

Nothing changes on your site until you turn it on, and every switch can be turned off again. The plugin does not send any data anywhere and has no accounts, ads or tracking.

**Svenska**

Sajtassistent finns på svenska. Tillägget ger dig en hälsokoll med poäng, säkerhet och snabbhet med ett klick och en GDPR-koll, förklarat på vanlig svenska för dig som driver ett litet företag.

== External services ==

This plugin does not connect to any third-party or external service, and it sends no data anywhere.

The privacy check (GDPR check) requests your own site's home page (your site's home URL) from your own server, only when an administrator runs the check. It then searches that page's HTML for the names of common tracking and embed services, such as google-analytics.com, googletagmanager.com, connect.facebook.net and maps.googleapis.com. These names are only text patterns used for matching. The plugin never contacts those services.

== Installation ==

1. Install the plugin from Plugins > Add New, or upload the folder to `/wp-content/plugins/`.
2. Activate it.
3. Open **Sajtassistent** in the admin menu and follow the to-do list.

== Frequently Asked Questions ==

= Will this break my site? =

Nothing is changed until you turn a switch on. If something looks wrong after a change, turn that switch off again under "Switches and cleanup".

= Does it replace a security plugin with a firewall? =

No. It fixes the most common weak spots and tells you what to do about the rest. Large or high-risk sites should also use a firewall and malware scanning.

= Does it make my site GDPR compliant? =

No plugin can do that on its own. It finds the most common problems and explains them, but you are still responsible for your privacy policy and consent. When in doubt, ask a lawyer.

= Does it send data anywhere? =

No. The home page scan is a request from your site to itself. Nothing is sent to us or anyone else.

= The home page scan fails. =

Some web hosts block a site from loading its own pages. Try again later or ask your host to allow "loopback requests".

== Screenshots ==

1. The health check with score and to-do list.
2. Switches and database cleanup.
3. The dashboard widget.

== Changelog ==

= 1.0.0 =
* First release.
