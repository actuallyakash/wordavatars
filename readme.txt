=== WordAvatars ===
Contributors: actuallyakash
Tags: avatar, gravatar, profile, community, membership
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give every user a fun, cartoon-style avatar, even without a profile photo. Replaces Gravatar, runs entirely on your site.

== Description ==

On most WordPress sites, nearly everyone shows up as the same grey silhouette. Most people don't have a Gravatar, and few will upload a photo. Comment threads, author boxes, forums and member lists end up as a wall of identical blanks.

WordAvatars gives every user a colourful, cartoon-style avatar automatically, from the moment they register. Nobody has to do anything. Users who want to make it their own can design it themselves: pick a hairstyle, eyes, mouth, clothes, accessories and colours.

= Why site owners use it =

* **No more blank avatars.** Every user gets their own avatar, generated from their email address. The same email always gets the same avatar, so people are easy to recognise across your site.
* **A small moment of fun for your users.** Designing an avatar is a quick, personal touch for new members, students or commenters, and it makes your site feel more alive.
* **Works where avatars already appear.** It replaces Gravatar everywhere WordPress shows an avatar: comments, author boxes, the admin bar, and any theme or plugin that uses the standard WordPress avatar functions.
* **Private by default.** Avatars are drawn on your own server as SVG. Nothing is sent to Gravatar or any other service, and commenters' email addresses never appear in avatar URLs.

= Features =

* Avatar builder on the user's Profile screen
* "WordAvatars Customizer" block, so members can design their avatar on any front-end page, such as an account or onboarding page
* Two avatar styles: Avataaars and Adventurer
* Automatic avatars for users who haven't designed one, and for guests who comment
* Off until you switch it on in Settings > WordAvatars, so you can install it and set things up first

= Good fit for =

* Blogs and news sites with active comment sections
* Communities, forums and membership sites
* Online course, LMS and gamified learning sites
* Multi-author blogs and team sites
* Any site where people rarely set a profile photo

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

* "Avataaars" avatar style designed by Pablo Stanley (https://avataaars.com/). The artwork comes from the Avataaars React library by Pablo Stanley and Fang-Pen Lin (https://github.com/fangpenlin/avataaars), licensed MIT.
* "Adventurer" avatar style by Lisa Wischofsky, via DiceBear (https://www.dicebear.com/styles/adventurer/), licensed CC BY 4.0.
