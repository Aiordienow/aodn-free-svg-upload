=== AODN Free SVG Upload ===
Contributors: aiordienow
Tags: svg, svg upload, svg sanitizer, media library, svg support
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Safely upload SVG files to WordPress with automatic sanitization, media library previews, and role-based permissions. Free forever.

== Description ==

WordPress blocks SVG uploads by default because SVG files can contain malicious code. **AODN Free SVG Upload** solves this by automatically sanitizing every SVG file on upload, stripping dangerous elements while preserving your designs.

= Features =

* **Safe SVG Uploads** — SVG files are sanitized automatically on upload. Malicious scripts, event handlers, and XXE attack vectors are removed.
* **Media Library Previews** — SVG files display correctly in both Grid and List views, plus attachment detail modals.
* **Role-Based Permissions** — Control which user roles can upload SVG files. Administrator-only by default.
* **Dimension Detection** — SVG width and height are extracted from viewBox/attributes for proper WordPress metadata.
* **Zero Configuration** — Install, activate, done. SVGs just work.
* **Lightweight** — No bloat. No JavaScript frameworks. Just clean PHP that does one thing perfectly.

= Security =

Every uploaded SVG is sanitized using a whitelist-based approach:

* ✅ Script tags and JavaScript removed
* ✅ Event handler attributes stripped (onclick, onload, etc.)
* ✅ XXE (XML External Entity) attacks blocked
* ✅ javascript: and data: URIs removed from links
* ✅ Dangerous elements blocked (object, embed, iframe, form)
* ✅ Only safe SVG elements and attributes are allowed

= By AI Or Die Now =

We make premium WordPress plugins that just work. No subscriptions. No BS.

* [AODN WordPress Media Folders](https://aiordienow.com/plugins/aodn-wordpress-media-folders) — Real folder organization for your Media Library
* [All Plugins](https://aiordienow.com/plugins) — View our complete plugin catalog

== Installation ==

1. Upload the plugin zip via **Plugins → Add New → Upload Plugin**
2. Activate the plugin
3. That's it! SVG uploads are now enabled and sanitized.
4. Optionally go to **Settings → SVG Upload** to control which roles can upload SVGs.

== Support ==

Email: support@aiordienow.com
Website: [aiordienow.com](https://aiordienow.com)
Terms of Service: https://aiordienow.com/terms-of-service/
Refund Policy: https://aiordienow.com/refund_returns/

This plugin is **free forever** — no premium tier, no renewal fees, no upsell. Automatic updates delivered directly to your WordPress dashboard.

== Frequently Asked Questions ==

= Is this safe? =

Yes. Every SVG file is sanitized on upload using a whitelist approach. Dangerous elements (script, iframe, object), event handlers (onclick, onload), and XXE attack vectors are all removed before the file is saved.

= Which roles can upload SVGs? =

By default, only Administrators. Go to Settings → SVG Upload to enable SVG uploads for other roles like Editor or Author.

= Does this change my existing SVG files? =

No. Only new uploads are sanitized. Existing files in your media library are not modified.

= Is this really free? No catch? =

Yes, completely free forever. No premium tier, no feature gates, no upsell nags. We make this plugin because SVG uploads should just work in WordPress. Check out our premium plugins at aiordienow.com/plugins if you want to support our work.

= Will my SVG designs look different after sanitization? =

In the vast majority of cases, no. The sanitizer preserves all standard SVG elements (paths, shapes, gradients, filters, text, animations) and only removes potentially dangerous content.

== Changelog ==

= 1.0.0 =
* Initial release
* SVG upload with automatic sanitization
* Media library preview support
* Role-based upload permissions
* SVG dimension extraction
* XSS, XXE, and injection protection
