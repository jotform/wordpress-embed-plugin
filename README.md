# Online Form Builder - Survey, Payment and Contact Forms (WordPress plugin)

Developer notes. The WordPress.org listing lives in `readme.txt`.

## Layout

| Path | Purpose |
| --- | --- |
| `jotform-wp-embed.php` | Plugin header and bootstrap |
| `includes/` | PHP classes, one feature per class |
| `src/` | JavaScript source, compiled by `@wordpress/scripts` |
| `build/` | Compiled assets, committed so the plugin runs without a build step |
| `scripts/prepare-svn.mjs` | Prepares `release/svn/` for a SmartSVN release; not shipped |
| `jotform-wp-embed.js` | Classic Editor (TinyMCE) button, loaded as is |
| `src/form-picker/` | Form picker the Classic Editor button opens |

Every embed (shortcode, block, page builder widget) must render through `Jotform_Embed_Renderer::render()`.

## Backward compatibility

Existing sites depend on these, so keep them unchanged:

- The `[jotform id="..."]` shortcode and its output: `<script type="text/javascript" src="//www.jotform.com/jsform/<id>?redirect=1"></script>`
- The Classic Editor button, the `JotFormWPEmbed` class and the global `$jotformwp`
- The `jotform-ai-chatbot_admin_notice_dismissed` option

## Jotform connection

Admins connect a Jotform account on the Jotform settings page (`admin.php?page=jotform-embed`). **Connect to Jotform** opens Jotform's sign-in in a window. After the admin allows access, the plugin receives an API key, checks it with the Jotform API and saves it. US, EU, HIPAA and Jotform Enterprise accounts are supported; Enterprise admins choose **Login with Enterprise** in the sign-in window.

- Disconnecting and uninstalling delete the key from the site. To revoke it on Jotform, delete it in the account's API settings, which the settings page links to. Each site of a network connects separately.

When the site is connected, the Classic Editor's Jotform button opens the "Select a Form" picker, which lists the connected account's forms and inserts the chosen form's shortcode. When it isn't connected, the button opens the same sign-in window for admins and asks other users to contact an admin. Forms of an Enterprise account are inserted with a `host` attribute, for example `[jotform id="..." title="..." host="forms.example.com"]`; they keep rendering after a disconnect or a switch to another account. Existing shortcodes render as before.

## Build

Only needed when you change files in `src/`. PHP changes and the TinyMCE files at the root need no build. Requires the Node version in `.nvmrc` and pnpm.

```sh
pnpm install     # once, and after package.json changes
pnpm build       # compile src/ into build/
pnpm start       # rebuild on change
pnpm lint:js
pnpm prepare-svn # build and prepare release/svn/ for SmartSVN
pnpm plugin-zip  # zip the files listed in package.json "files"
```

Run `pnpm build` and commit `build/` whenever `src/` changes. `release/` and the ZIP are ignored by Git.

## Release

WordPress.org SVN (`https://plugins.svn.wordpress.org/embed-form/`) receives plugin files, never the ZIP, `node_modules/` or the repository folder. Both `pnpm prepare-svn` and `pnpm plugin-zip` select files with `package.json` `files`. `src/` and `webpack.config.js` are included on purpose: WordPress.org requires the readable source of minified files.

`pnpm prepare-svn` creates this layout:

```text
release/svn/
  trunk/       # plugin files for SVN trunk/, with the next version
  assets/      # WordPress.org listing icons, banner and screenshots
  tags/1.4.4/  # same snapshot as trunk/ when the source Stable tag is 1.4.3
```

The command reads `Stable tag` from the source `readme.txt` and increments the patch component (`1.4.3` becomes `1.4.4`, `1.4.9` becomes `1.4.10`). It stops unless the PHP header, `JOTFORM_EMBED_VERSION`, the readme and the Classic Editor metadata carry the same `major.minor.patch` version, and unless every release file is committed: files are copied from the working tree, so local edits such as a development host would otherwise be released.

Only the prepared files receive the next version; the source stays at the current version, so rerunning the command prepares the same version again. The command never touches the SVN working copy, never connects to SVN and does not check whether the tag already exists. It reports a missing changelog entry for the next version instead of inventing one.

1. Add the next version's changelog entry to the source `readme.txt`, keep the source version fields at the current stable version, and commit.
2. In SmartSVN, update the SVN working copy (checked out from the repository root, so `trunk/`, `tags/` and `assets/` are all in it).
3. Run `pnpm prepare-svn`.
4. Delete everything in the working copy's `trunk/` except `.svn`, then copy the **contents** of `release/svn/trunk/` into it. `jotform-wp-embed.php` must sit directly under `trunk/`. In SmartSVN, add the new files and remove the missing ones.
5. Copy the **contents** of `release/svn/assets/` into SVN `assets/`. Store images never go into `trunk/` or a tag.
6. Create the tag with SmartSVN's working-copy copy (the equivalent of `svn cp trunk tags/<next-version>`), which keeps SVN history. Copying `release/svn/tags/<next-version>/` into `tags/` and adding it also works; it has the same contents. Never change or replace an existing tag.
7. Check that the tag name, `Version:` in `tags/<next-version>/jotform-wp-embed.php` and `Stable tag` in both `trunk/readme.txt` and `tags/<next-version>/readme.txt` are the same, then commit `trunk/`, the new tag and `assets/` in one commit. Every commit rebuilds the downloads, so commit only when publishing.

After the release, bump the source to the released version and commit it before preparing another release. Update all of these places together:

- `Version:` in the plugin header of `jotform-wp-embed.php`
- `JOTFORM_EMBED_VERSION` in `jotform-wp-embed.php` (cache-busting `?ver=` for scripts loaded without a build asset file)
- `Stable tag` and a new `Changelog` entry in `readme.txt`
- `version` in `getInfo` in `jotform-wp-embed.js` (informational only)

Scripts in `build/` don't use this number; their version comes from the hash in the generated `*.asset.php` file.
