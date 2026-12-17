---
name: test-wordpress-local
description: Test the local WordPress installation and this Jotform form embed plugin in a live browser, especially backward compatibility of the Classic block, TinyMCE form picker, existing shortcodes, and adding forms. Use for requests such as WordPress'i localde dene, eski hali çalışıyor mu, or Classic block üzerinden form ekle.
---

# Local WordPress regression testing

Use the live local WordPress UI to verify the requested behavior. Default “eski hali çalışıyor mu?” to the legacy Classic block / TinyMCE form-picker and shortcode flow on the current plugin. Testing an actual older plugin or WordPress release is a separate comparison; establish the requested version before changing versions.

## Local environment and browser

- Default site: `http://localhost/wordpress/`; admin: `http://localhost/wordpress/wp-admin/`.
- New post: `/wp-admin/post-new.php`; new page: `/wp-admin/post-new.php?post_type=page`, relative to the WordPress installation URL.
- The plugin is **Online Form Builder by Jotform**, distinct from the separate Jotform AI Chatbot plugin.
- Treat this repository as the source checkout. Verify the installed plugin path and whether it is a symlink/copy of this checkout before attributing results to the current source. Discover the local WordPress installation from the current environment rather than assuming a developer-specific filesystem path.
- Use credentials already supplied in the current session or a personal, untracked local configuration. Do not write credentials, cookies, or browser session data into this repository or test reports. Ask for missing login information only when needed.

Use the user's own Chrome browser through `cua_repl` by default, reusing its WordPress and Jotform sessions. An isolated Playwright browser does not share these logins. Discover the available Chrome session and open a dedicated test tab, preserving existing user tabs. Use live AX/DOM inspection and iframe-capable browser controls. If Chrome access is unavailable, explain the blocker before switching to an isolated browser that would require a separate login. For manual login, use the browser tool's documented user takeover flow and resume after control is returned.

Actually inspect and interact with the page; do not stop at opening the URL. A sandboxed shell request failing to connect is not sufficient to declare localhost unavailable: verify in the browser. Recheck the local URL and installed versions when they differ from these defaults.

## Establish the test target

Read applicable repository instructions and `README.md` before diagnosing or changing code. Verify that the embed plugin is active, and record the installed WordPress/plugin versions when relevant to a compatibility claim. Do not silently update WordPress, switch plugin versions, or install a Classic Editor plugin to make a failed test pass.

Use a uniquely titled disposable draft such as `Codex WP Classic test <timestamp>`. Avoid changing existing user content. Saving the local test draft and previewing it are part of the test. Publish only if requested or needed for an explicitly requested public-page test. Track any artifacts you create and report their URL/status; clean up only your own test artifacts when appropriate.

The page editor may initially open a **Choose a pattern** dialog: close it without changing the persistent pattern preference. Gutenberg's editor canvas may be in an iframe, and TinyMCE inside another iframe. Locate the current frames and controls from live snapshots rather than reusing transient element references or assuming the editor is in the top document.

## Primary flow: Classic block → add a form

1. Create a post/page draft and insert the **Classic** block (`core/freeform`). This is distinct from the native Jotform block, Custom HTML, and Shortcode blocks; those do not prove Classic compatibility.
2. Open **Edit contents** (or the block toolbar **Edit** action) when the Classic block displays a placeholder. On the observed local WordPress 7.2 installation, this opens a **Classic Editor** dialog containing TinyMCE; this dialog is still the Gutenberg Classic block workflow, not proof that the separate Classic Editor plugin is installed. Focus the visual editing area so its TinyMCE toolbar is visible. Find the **Jotform** toolbar button, historically described as a pencil icon. Check its accessible name/title instead of relying on appearance alone.
3. Open the form picker through that button. Verify that the modal and its actual contents load and remain usable. The picker lists the site's connected Jotform account and its forms; when the site isn't connected, an admin connects from it through Jotform's sign-in window.
4. Select an existing test form through the real picker UI. Reuse a Jotform session if present. If Jotform requires login, user action, or an unavailable test form, report that exact blocker and continue independent checks. The local WordPress credentials do not authenticate Jotform.
5. Confirm the selected form inserts a shortcode such as `[jotform id="..." title="..."]` in the intended Classic block. Existing surrounding text must remain intact. Do not manually insert a shortcode or simulate a picker message and then describe the picker path as passing.
6. If editing in the Classic Editor dialog, click its **Save** to apply the block content, then **Save draft** in the main editor. Reload the editor, and verify that the shortcode and Classic block persist without an invalid-block error.
7. Open the draft's frontend preview and verify the actual embedded form loads and displays usable fields. A shortcode in the editor or a script/iframe element alone is not proof of successful rendering. Record relevant console/network errors when rendering fails.

Do not submit real forms just to verify rendering. Submission testing requires the user to request it or identify an appropriate test form and submission scope.

## Legacy regression coverage

For a general backward-compatibility request, also cover these cases where the environment permits; report any untested cases explicitly:

- **Existing embed:** inspect an existing post with a legacy `[jotform id="..."]` shortcode and its frontend without modifying it. Both the ID-only form and ID-plus-title form should remain supported. Use a disposable fixture when no suitable existing content is available.
- **Picker lifecycle:** open, cancel, reopen, and select a form; the picker must close cleanly without leaving an overlay or inserting unwanted content. Repeat insertion in the same editor session and check for duplicate insertion.
- **Two Classic blocks:** select a form in each block in turn. Confirm each result goes into the focused block, especially after the picker has already been opened once.
- **Persistence:** saved legacy content remains editable and renders after reload. Distinguish pre-existing content from newly inserted forms.
- **Full Classic Editor:** test only when already available or explicitly requested. Report separately from the Classic block; absence of the Classic Editor plugin does not block testing the Classic block.

Broader Gutenberg/Jotform block, Elementor, URL embed, mobile, or old WordPress version tests depend on the user's requested scope. Do not substitute them for the legacy flow.

## Focused diagnosis

Inspect current code before relying on these implementation details:

- `includes/class-jotform-embed-classic-editor.php`: registers TinyMCE plugin/button `JotFormWPEmbed`; requires edit-posts or edit-pages capability and rich editing.
- `jotform-wp-embed.js`: button action and insertion into the editor that owns the button.
- `src/form-picker/` (built to `build/form-picker.*`): picker dialog, form list from `jotform/v1/forms`, connect flow, modal cleanup. Reopen/multiple-block failures may involve callback lifetime or editor selection; reproduce before assigning a cause.
- `includes/`: shortcode and shared renderer implementation. The repository README requires rendering through `Jotform_Embed_Renderer::render()` and preservation of legacy shortcode output.

Root TinyMCE JS and PHP changes need no build. Changes in `src/` require the repository's prescribed build to update `build/`. Do not reinstall dependencies or rebuild unrelated assets as a routine testing step. If source differs from browser behavior, check the served plugin URL, symlink, loaded asset content, and caching before claiming a regression.

## Results

Respond in the user's language with a concise pass/fail/blocked list for the flows actually exercised. Include the local draft/preview URL, observed symptom and reproduction steps for failures, and relevant evidence. Distinguish code inspection, editor insertion, saved persistence, and frontend rendering. Do not claim the whole old flow works when login, form selection, or preview was not completed. When only asked to test, report findings; make code changes when the user also requests a fix.
