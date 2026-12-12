# WordAvatars

A WordPress plugin that gives every user a fun, cartoon-style avatar, even if they never set a profile photo. Users can design their own avatar on their Profile screen or through a block. Avatars are rendered as SVG on your own server, so nothing is sent to Gravatar.

This repository holds the source code and build tools. For the user-facing description, FAQ and changelog, see [`readme.txt`](readme.txt).

## Requirements

- WordPress 6.4+
- PHP 8.0+
- Node.js 20+ (to build the JavaScript)
- Composer (only for PHP linting and static analysis)

## Getting started

```sh
git clone https://github.com/actuallyakash/wordavatars.git
cd wordavatars
npm install
npm run build
```

`dist/` is not committed, so the plugin won't load its customizer or block until you have run `npm run build`. Then symlink or copy the folder into `wp-content/plugins/`, activate it, and turn it on under **Settings > WordAvatars**.

To rebuild automatically while you work:

```sh
npx vite build --watch
```

## Project layout

| Path | What's in it |
| --- | --- |
| `wordavatars.php` | Plugin bootstrap |
| `src/` | PHP: avatar rendering, the SVG endpoint, REST API, settings, Profile screen, block registration |
| `src-js/` | JavaScript source for the customizer and the block editor script |
| `assets/block.json`, `assets/render.php` | The WordAvatars Customizer block |
| `assets/themes/` | Avatar styles (Avataaars, Adventurer): each has a `theme.json`, a `shell.svg` and SVG parts |
| `dist/` | Built JavaScript (generated, git-ignored) |
| `bin/` | Release zip and SVG check scripts |

## Commands

| Command | What it does |
| --- | --- |
| `npm run build` | Builds `src-js/` into `dist/` with Vite |
| `npm run lint:js` | Lints JavaScript with ESLint (WordPress rules) |
| `npm run lint:js:fix` | Lints and auto-fixes what it can |
| `npm run check:svg` | Checks every avatar SVG part is valid XML. A single bad file breaks the customizer |
| `composer install` | Installs PHP dev tools |
| `composer lint` | Lints PHP with PHPCS (WordPress Coding Standards) |
| `composer static-analysis` | Runs PHPStan |
| `npm run zip` | Builds the release zip (see below) |

## Building a release

```sh
npm run zip
```

This writes `release/wordavatars-<version>.zip`, which holds only runtime files: no JS sources, dev tooling or `vendor/`. The script stops unless the version matches in all four places:

- the `Version:` header in `wordavatars.php`
- `WORDAVATARS_VERSION` in `wordavatars.php`
- `Stable tag:` in `readme.txt`
- `version` in `package.json`

## Credits

Avatar art comes from Avataaars by Pablo Stanley and Adventurer by Lisa Wischofsky (via DiceBear). See [`CREDITS.md`](CREDITS.md) for license details.

## License

GPLv2 or later. See [`LICENSE`](LICENSE).
