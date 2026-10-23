=== WordAvatars ===
Contributors: akashgupta
Tags: avatar, gravatar, profile, identicon, gutenberg
Requires at least: 6.4
Tested up to: 7.1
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
3. Go to Settings > WordAvatars, tick "Enable WordAvatars" and save. Nothing changes on your site until you do this, so you can install the plugin first and switch it on when you're ready.
4. Visit your Profile screen, or add the "WordAvatars Customizer" block to a page, to design your avatar.

== Frequently Asked Questions ==

= Does this plugin contact Gravatar? =

No. Once enabled in Settings > WordAvatars, it fully replaces the Gravatar pipeline — no requests are made to gravatar.com, including for visitors who comment without an account.

= What happens to users who haven't designed an avatar yet? =

They see a deterministic identicon generated from their email address. The same email always produces the same avatar.

= What do guests who comment without an email address see? =

A shared default avatar, served by your own site. Everyone without an email address gets the same one.

= Do commenters' email addresses appear in avatar URLs? =

No. To generate a commenter's avatar, the email is encrypted into the URL with a key derived from your site's secret salts. Only your site can read it back; visitors viewing the page source can't.

= What happens to saved avatars if I deactivate or delete the plugin? =

Deactivating keeps everything, so avatars come back if you reactivate. Deleting the plugin from the Plugins screen removes all saved avatars and the plugin's settings.

== Screenshots ==

1. The avatar customizer on the Profile screen.
2. The WordAvatars Customizer block on the front end.

== Development ==

The JavaScript in `dist/` is built from the source in `src-js/`. The source code and build tools are on GitHub: https://github.com/actuallyakash/wordavatars

To build it yourself:

1. Install Node.js 20 or later.
2. Clone the repository and run `npm install` in it.
3. Run `npm run build` to regenerate `dist/`.

== Changelog ==

= 0.1.0 =
* Initial release.

== Credits ==

* "Avataaars" avatar style by Pablo Stanley (https://avataaars.com/), free for personal and commercial use.
* "Adventurer" avatar style by Lisa Wischofsky, via DiceBear (https://www.dicebear.com/styles/adventurer/), licensed CC BY 4.0.
