# Online Form Builder by Jotform (WordPress plugin)

Developer notes. The WordPress.org listing lives in `readme.txt`.

## Layout

| Path | Purpose |
| --- | --- |
| `jotform-wp-embed.php` | Plugin header and bootstrap |
| `includes/` | PHP classes, one feature per class |
| `src/` | JavaScript source, compiled by `@wordpress/scripts` |
| `build/` | Compiled assets, committed so the plugin runs without a build step |
| `embed-form.zip` | Generated plugin archive; not committed |
| `release/svn/trunk/` | Generated plugin files ready to copy into SVN `trunk/`; not committed |
| `release/svn/assets/` | Store screenshots, icons and banner for SVN `assets/`; not committed |
| `release/svn/tags/<next-version>/` | Same plugin snapshot as generated `trunk/`, with the next patch version |
| `scripts/prepare-svn.mjs` | Checks source versions and prepares the next patch release directories |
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
pnpm prepare-svn # build and prepare release/svn/ for SmartSVN
pnpm plugin-zip  # build and create embed-form.zip in the project root
```

Run `pnpm build` and commit `build/` whenever `src/` changes.
The ZIP and `release/` are ignored by Git. A build only refreshes `build/`;
run `pnpm prepare-svn` or `pnpm plugin-zip` to refresh the corresponding release
output. No custom Babel configuration or webpack output path is needed.

## Gutenberg block (in development)

`src/jotform-block/init.js` registers `jotform/form`, while
`src/jotform-block/index.js` contains its React editor component. The shared
metadata lives in `src/jotform-block/block.json`. These build to
`build/jotform-block.js` and `build/jotform-block.asset.php`.

The block can be found in the inserter and added to a page. Its editor component
currently displays only a Jotform placeholder. It has no form selection,
picker integration, saved form attributes or frontend embed output. The native
dropdown selection interface will be implemented after the new design is defined.
Classic Editor form selection and existing shortcodes remain separate integrations.

The block targets WordPress 5.3 and PHP 7.4. `block.json` is shared between the
JavaScript registration and the PHP loader. PHP registers the block by name,
because WordPress 5.3 does not support registration from a metadata file path.
The editor uses Block API v1 and the default `@wordpress/scripts` Babel preset.
The JSX component uses `/* @jsxRuntime classic */` and imports React from
`@wordpress/element`, so JSX compiles to `React.createElement` without requiring
the newer JSX runtime that WordPress 5.3 does not provide. Add this directive and
import to future JSX files that need the same compatibility.
The loader skips block registration if the block API or
compiled assets are unavailable, so existing shortcodes still work.

## Release

WordPress.org SVN receives plugin files, not the ZIP itself.
Both release formats select files using `package.json` `files`, including
the compiled assets in `build/`. It excludes `node_modules/`, Git metadata, local
settings, staging output and previous ZIPs. Readable JavaScript sources and webpack
configuration are included so the minified assets can be rebuilt.

`pnpm prepare-svn` creates this layout:

```text
release/svn/
  trunk/       # PHP, compiled assets, sources, readme and build configuration
  assets/      # WordPress.org listing icons, banner and screenshots
  tags/1.4.3/  # Exact copy of generated trunk/ when source Stable tag is 1.4.2
```

The command reads `Stable tag` from the source `readme.txt` and increments the
patch component: `1.4.2` becomes `1.4.3`, and `1.4.9` becomes `1.4.10`. It requires
a numeric `major.minor.patch` version and matching source versions in the PHP
header, version constant and Classic Editor metadata.

Only the prepared files receive the new PHP header, version constant, readme
stable tag and Classic Editor versions. `tags/<next-version>/` is then copied
from generated `trunk/`, including PHP, built assets, sources and readme. Store
images remain exclusively in `assets/`. Source versions stay unchanged, so
repeating preparation produces the same next version instead of bumping again.
The command reports missing release notes rather than inventing changelog text;
add the next version's entry to source `readme.txt` and rerun before publication.

1. Finish feature and release checks, and add the next version's changelog entry to source `readme.txt`. Keep the source version fields at the current stable version while preparing.
2. Update your existing SVN working copy in SmartSVN so its remote changes are included.
3. Run `pnpm prepare-svn`. It builds the assets and prepares `release/svn/` without creating a ZIP. This command replaces only its generated staging directory, never edits your SVN working copy and never commits anything.
4. Copy the **contents** of `release/svn/trunk/` into your local SVN `trunk/`. `jotform-wp-embed.php` must be directly under `trunk/`. Remove obsolete plugin files from the working copy as needed; copying files alone does not remove old files. Keep SVN's `.svn` metadata.
5. Copy the **contents** of `release/svn/assets/` into SVN `assets/`. These store images do not belong in `trunk/` or release tags. Remove obsolete listing images if needed; current screenshots still describe the existing Classic flow.
6. Add only the generated **new** `release/svn/tags/<next-version>/` to your working copy's `tags/`. Keep all existing tags. Alternatively, use SmartSVN's SVN copy action to copy the updated working-copy `trunk/` to that new tag, preserving SVN history; its contents must match the prepared snapshot. Never replace an existing published tag.
7. In SmartSVN, review additions, changes and removals and commit `trunk/`, the new tag and listing asset changes together only when publishing is intended. The tag name, prepared plugin version and prepared `Stable tag` must match. The preparation command does not connect to SVN or check whether the next version already exists remotely.

The optional `pnpm plugin-zip` command builds `embed-form.zip` from the source
version, without the SVN command's patch bump. It is a development snapshot,
not the incremented release prepared under `release/svn/`.

After an actual release, synchronize the source to the released version before
preparing another release. Update all these places together:

- `Version:` in the plugin header of `jotform-wp-embed.php`
- `JOTFORM_EMBED_VERSION` in `jotform-wp-embed.php` (cache-busting `?ver=` for scripts loaded without a build asset file)
- `Stable tag` and a new `Changelog` entry in `readme.txt`
- `version` in `getInfo` in `jotform-wp-embed.js` (informational only)

Scripts in `build/` don't use this number; their version comes from the hash in the generated `*.asset.php` file.
