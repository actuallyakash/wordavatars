=== WordAvatars ===
Contributors: akashgupta
Tags: avatar, gravatar, profile, identicon, gutenberg
Requires at least: 6.4
Tested up to: 6.6
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Design your own avatar inside WordPress — replaces Gravatar with a local, privacy-friendly avatar generator.

== Description ==

WordAvatars lets logged-in users design a personalized SVG avatar directly inside your WordPress site, instead of relying on Gravatar. Users who haven't customized an avatar get a deterministic identicon derived from their email address — the same email always produces the same avatar, with no data ever sent to a third-party service.

* Design your avatar via a Gutenberg block or your Profile screen
* Two avatar styles included: Avataaars and Adventurer
* Fully replaces Gravatar across comments, author boxes, and the admin bar
* No external HTTP requests — everything renders locally as SVG

== Installation ==

1. Upload the plugin to `/wp-content/plugins/wordavatars/` or install via Plugins > Add New.
2. Activate the plugin.
3. Visit your Profile screen, or add the "Avatar Customizer" block to a page, to design your avatar.

== Frequently Asked Questions ==

= Does this plugin contact Gravatar? =

No. Once activated, WordAvatars fully replaces the Gravatar pipeline — no requests are made to gravatar.com.

= What happens to users who haven't designed an avatar yet? =

They see a deterministic identicon generated from their email address. The same email always produces the same avatar.

== Screenshots ==

1. The avatar customizer on the Profile screen.
2. The Avatar Customizer block on the front end.

== Changelog ==

= 0.1.0 =
* Initial release.

== Credits ==

* "Avataaars" avatar style by Pablo Stanley (https://avataaars.com/), free for personal and commercial use.
* "Adventurer" avatar style by Lisa Wischofsky, via DiceBear (https://www.dicebear.com/styles/adventurer/), licensed CC BY 4.0.
