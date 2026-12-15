# Online Form Builder - Survey, Payment and Contact Forms (WordPress plugin)

Developer notes. The WordPress.org listing lives in `readme.txt`.

## Layout

| Path | Purpose |
| --- | --- |
| `jotform-wp-embed.php` | Plugin header and bootstrap |
| `includes/` | PHP classes, one feature per class |
| `src/` | JavaScript source, compiled by `@wordpress/scripts` |
| `build/` | Compiled assets, committed so the plugin runs without a build step |
| `jotform-wp-embed.js`, `jotform-wp-embed-fp-wrapper.js` | Classic Editor (TinyMCE) button and form picker, loaded as is |

Every embed (shortcode, block, page builder widget) must render through `Jotform_Embed_Renderer::render()`.

## Backward compatibility

Existing sites depend on these, so keep them unchanged:

- The `[jotform id="..."]` shortcode and its output: `<script type="text/javascript" src="//www.jotform.com/jsform/<id>?redirect=1"></script>`
- The Classic Editor button, the `JotFormWPEmbed` class and the global `$jotformwp`
- The `jotform-ai-chatbot_admin_notice_dismissed` option

## Build

Only needed when you change files in `src/`. PHP changes and the TinyMCE files at the root need no build. Requires the Node version in `.nvmrc` and pnpm.

```sh
pnpm install     # once, and after package.json changes
pnpm build       # compile src/ into build/
pnpm start       # rebuild on change
pnpm lint:js
pnpm plugin-zip  # zip the files listed in package.json "files"
```

Run `pnpm build` and commit `build/` whenever `src/` changes.

## Release

WordPress.org needs only the plugin files, never `node_modules/`. Don't copy the repository folder into SVN; use the zip.

1. Update the version (see below) and run `pnpm build`.
2. Run `pnpm plugin-zip`. It creates `embed-form.zip` with only the files listed in `package.json` `files`. `src/` and `webpack.config.js` are included on purpose: WordPress.org requires the readable source of minified files.
3. Replace the contents of SVN `trunk/` with the zip contents, copy `trunk/` to `tags/<version>/` and commit.
4. Banners, icons and screenshots (`assets/` in this repository) go to the SVN `assets/` folder, not `trunk/`.

The version number changes only when a release is made, not on every change. Update it in all of these places:

- `Version:` in the plugin header of `jotform-wp-embed.php`
- `JOTFORM_EMBED_VERSION` in `jotform-wp-embed.php` (cache-busting `?ver=` for scripts loaded without a build asset file)
- `Stable tag` and a new `Changelog` entry in `readme.txt`
- `version` in `getInfo` in `jotform-wp-embed.js` (informational only)

Scripts in `build/` don't use this number; their version comes from the hash in the generated `*.asset.php` file.
