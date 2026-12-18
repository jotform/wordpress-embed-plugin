# Online Form Builder - Survey, Payment and Contact Forms (WordPress plugin)

Developer notes. The WordPress.org listing lives in `readme.txt`.

## Layout

| Path | Purpose |
| --- | --- |
| `jotform-wp-embed.php` | Plugin header and bootstrap |
| `includes/` | PHP classes, one feature per class |
| `constant.js` | Shared JavaScript constants: CDN logo URL and admin notice DOM ID |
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

- The sign-in popup passes the key to the admin's browser, which forwards it to WordPress. The server stores it encrypted and never returns the saved key to the browser.
- One site option stores the encrypted key and account together. Each API request reads the host and key from the same record. Sites running pre-release builds with a separate key option must reconnect once because the old key cannot be reliably matched to the saved host. A successful connection removes the old key. Existing embeds keep working.
- All authenticated Jotform API requests use the `APIKEY` header, including theme
  style updates. Backend authorization checks the key's access to the form.
- Disconnecting and uninstalling delete the key from the site. To revoke it on Jotform, delete it in the account's API settings, which the settings page links to. Each site of a network connects separately.

When the site is connected, the Classic Editor's Jotform button opens the "Select a Form" picker, which lists the connected account's forms and inserts the chosen form's shortcode. When it isn't connected, the button opens the same sign-in window for admins and asks other users to contact an admin. Forms of an Enterprise account are inserted with a `host` attribute, for example `[jotform id="..." title="..." host="forms.example.com"]`; they keep rendering after a disconnect or a switch to another account. Existing shortcodes render as before.

## Build

Needed when you change `constant.js` or files in `src/`. PHP changes and the TinyMCE files at the root need no build. Requires the Node version in `.nvmrc` and pnpm.

```sh
pnpm install     # once, and after package.json changes
pnpm build       # compile src/ into build/
pnpm start       # rebuild on change
pnpm lint:js
pnpm prepare-svn # build and prepare release/svn/ for SmartSVN
pnpm plugin-zip  # build and create embed-form.zip in the project root
```

Run `pnpm build` and commit `build/` whenever `constant.js` or `src/` changes.
The ZIP and `release/` are ignored by Git. A build only refreshes `build/`;
run `pnpm prepare-svn` or `pnpm plugin-zip` to refresh the corresponding release
output. No custom Babel configuration or webpack output path is needed.

## Gutenberg block

`src/jotform-block/init.js` registers `jotform/form`, while
`src/jotform-block/index.js` contains its React editor component. The shared
metadata lives in `src/jotform-block/block.json`. These build to
`build/jotform-block.js` and `build/jotform-block.asset.php`.

The block appears as "Jotform" in the inserter and block settings. Its editor UI is split into
`FormSetup` (the setup card with a Select form button),
`BlockSettings` (the WordPress inspector panel), and a shared `JotformLogo`.
`editor.scss` is loaded only for the editor. The block and inserter reuse the local Figma logo SVG in
`src/jotform-block/assets/` at 24×24 px. The setup card and inspector open the
shared form-picker modal; the remaining inspector dropdowns use SelectControl's
WordPress icon.

The editor checks the site's Jotform connection. Without a connection, or when
reconnection is needed, an empty block shows the Connect screen. A block with a
saved form previews it from its saved attributes. Administrators can open the
same OAuth popup from the inspector's Jotform account panel. Other editors are
asked to contact an administrator. Once connected, the panel shows administrators
the connected profile and a Disconnect action with a confirmation dialog. Connecting updates all
Jotform blocks in the editor without reloading or clearing saved attributes.
Returning from another browser tab also refreshes the connection status, so a connection
completed on the account page is picked up automatically.

Once connected, the setup card's **Select form** button opens the same
`src/form-picker/` modal used by the Classic Editor. The inspector's form
selection also opens this modal instead of a dropdown. Both editors load the single
`form-picker` script and stylesheet; Gutenberg depends on that script and creates
its picker through `window.jotformEmbedFormPicker.create()` so the picker UI cannot
drift between separately compiled bundles. The picker searches on
the server and follows `X-Jotform-Next-Offset` pagination, including filtered
pages. Its loading, empty and retry states remain shared with Classic.
The block receives the selected form object, saves its ID, host and title, and
loads its details for the existing iframe preview. Classic continues to insert
a shortcode. Canceling does not change either integration's saved content.
Theme properties are loaded once per editor page and shared by inspector panels,
including when switching between blocks. Failed theme reads can retry when the
panel is reopened; reloading the editor picks up saved global style changes.

Refreshing the selected form keeps the current preview and inspector
mounted, including when focus moves between the editor canvas and block settings.
An initial selection shows a loading indicator until its details are available.

Selecting a form loads its details and design width from
`GET /jotform/v1/forms/<id>`. The ID, embed host, title and available design width
are saved alongside display and dimension attributes. Both the editor and
frontend use iframe markup from `Jotform_Embed_Renderer::render()`. Frontend
rendering uses the saved metadata without making authenticated API requests.
Existing blocks without the added metadata retain their saved ID and the legacy
host fallback. The Form panel shows the form icon, title, an Edit form link and
a full-width Change form button that opens the shared picker. When connected,
the block toolbar also offers Change form and Edit form. Edit form opens the
selected form's builder on the connected account's web host in a new tab and
stays disabled until the form details are available.

The picker's Create new form action opens `/myforms/?action=createWizard` on the connected account's
US, EU, HIPAA or Enterprise web host in a new tab. The user creates the form in
Jotform; the plugin does not create forms through the API. Returning to the
picker refreshes the list. Listing and selecting require `edit_posts` or
`edit_pages`. The API key is used only by PHP. Classic inserts a shortcode; the block uses
the selected form data for its iframe renderer.

The SIZE control uses Gutenberg's native `align` support. Default width uses
`width: 100%` inside the theme's content-size container; Wide width uses
`width: 100%` inside its wide-size container. Custom uses the
full-width layout and exposes a pixel Width input initialized from the theme's
content size, capped at
the available space on smaller screens. Alignment controls appear only for
Custom. The browser resolves the theme's CSS length to pixels when Custom is
first selected. Saved custom widths and alignment are retained when switching
sizes.
Themes without a content size use their legacy content width, or 640 px if absent.
The previous percentage width control has been removed; old percentage values
are ignored. Existing full-width blocks without a saved custom width start from
the theme's content size.
Theme layout styles determine the content and wide sizes; no theme pixel widths
are hardcoded in the plugin.

The inspector follows the Form, Display and Dimensions design. Transparent background
defaults to off and uses the existing inverse `showBackground` attribute to preserve
saved block appearance. Turning it on adds `wpEmbedForm=1` and
`transparentBackground=1` to the iframe URL so Jotform removes its background;
turning it off removes both parameters. The editor and frontend use the same
renderer for both states. Use theme styles sends WordPress Global Styles through
the connected account's API client. The toggle calls separate apply and restore
routes. Restore uses the latest saved snapshot of the form's theme properties,
including `styleJSON` and `injectCSS`. Display and Dimensions use collapsible
WordPress panels without reset menus. The help link still awaits a confirmed documentation URL.

Default width caps the iframe at the selected form's design width when the API
provides one, while preserving the theme's outer layout area and shrinking to
fit narrower areas. Without design width metadata it uses the available space.
This does not inject CSS into forms or guarantee removal of Jotform's internal
margins. Wide and Custom use the full selected width.

The editor and frontend listen for Jotform's existing `setHeight` messages,
checking the exact origin, iframe window and form ID before resizing. The Height
control displays the received height and is disabled for Default width.
Wide width and Custom also start at the form's reported height, using the full
selected width. Entering a Height keeps that manual value; saved manual heights
remain supported.
There is no fit toggle; any previously saved `fitToForm` attribute is ignored.
The form's public design and legacy shortcode embeds are not changed.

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

WordPress.org SVN (`https://plugins.svn.wordpress.org/embed-form/`) receives plugin files, never the ZIP, `node_modules/` or the repository folder. Both `pnpm prepare-svn` and `pnpm plugin-zip` select files with `package.json` `files`. `src/` and `webpack.config.js` are included on purpose: WordPress.org requires the readable source of minified files.

`pnpm prepare-svn` creates this layout:

```text
release/svn/
  trunk/       # plugin files for SVN trunk/, with the next version
  assets/      # WordPress.org listing icons, banner and screenshots
  tags/1.4.5/  # same snapshot as trunk/ when the source Stable tag is 1.4.4
```

The command reads `Stable tag` from the source `readme.txt` and increments the patch component (`1.4.4` becomes `1.4.5`, `1.4.9` becomes `1.4.10`). It checks that the PHP header, `JOTFORM_EMBED_VERSION`, the readme and the Classic Editor metadata carry the same `major.minor.patch` version. All plugin files and listing images must be committed before packaging.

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
- `Version:` and `version` in `getInfo` in `jotform-wp-embed.js` (informational only)

Scripts in `build/` don't use this number; their version comes from the hash in the generated `*.asset.php` file.
