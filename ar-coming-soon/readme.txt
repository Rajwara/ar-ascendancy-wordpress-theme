=== A.R. Coming Soon ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later

"Coming soon" page in the A.R. ASCENDANCY design.

== How to use ==

1. Plugins → Add New → Upload Plugin → choose ar-coming-soon.zip → Install → Activate.
2. Settings → Coming Soon → tick "Coming-Soon-Seite einschalten" → Save.
3. For the launch: untick it and save. Nothing else changes on the website.

* Visitors see the coming soon page (German on the start page, English under /en/).
* Anyone logged in to WordPress (editor or administrator) sees the real website. The admin bar shows "Coming Soon: AN" as a reminder.
* Impressum and Datenschutz (both languages) stay readable for everyone, but inside the coming soon frame (logo, "Zurück" link, no site menu), so visitors cannot reach any other page.
* Countdown (optional): pick a date and time, or click "In 24 Stunden". Visitors see days, hours, minutes and seconds. With "automatisch ausschalten", the website goes online by itself when the countdown ends; open pages reload into the website.
* Login link (optional, on by default): "Anmelden" at the bottom of the page. A custom login address can be entered if a security plugin changed it.
* Changes apply at once: the page is never cached, and saving the settings empties the WordPress cache and the caches of common caching plugins.
* Guest preview link (in the settings): shows the real website for 30 days without a login, e.g. to show it to someone before the launch. A new link can be made at any time; the old one then stops working.
* Optional newsletter form: uses the Mailchimp connection of the A.R. ASCENDANCY theme (double opt-in).
* Texts (headline and paragraph, DE and EN) are editable in the settings. Colours follow the theme's brand colours.
* Search engines get "503 Service Unavailable" with Retry-After, the standard signal for "temporarily closed, come back later", so the launch is not harmed.

== Privacy ==

No connection to other servers (fonts and logo are part of the plugin), no cookies for visitors.
Only the guest preview link sets one technically necessary cookie (arcs_preview, 30 days) for the person who opens it.

== Fonts ==

Bodoni Moda and Manrope: SIL Open Font License 1.1. Caviar Dreams: free font by Lauren Thompson (Nymphont).
