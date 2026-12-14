# WordPress form embed plugin

Read `README.md` for repository layout, backward-compatibility requirements, and build instructions.

## Code conventions

- Prefer the simplest structure that makes the code easy to read. Do not introduce a class, abstraction layer, or dependency without a concrete need.
- Give each class a clear responsibility. Keep Classic Editor integration, shortcode handling, rendering, and other editor integrations in their respective classes; do not accumulate unrelated features in one class.
- Keep `jotform-wp-embed.php` focused on bootstrap: constants, loading files, and registration calls. Put feature logic in the relevant class.
- Define shared behavior in one place. All form embed paths must use `Jotform_Embed_Renderer::render()`. Reuse shared validation and rendering rather than copying them between integrations.
- Use names that explain intent and methods that complete one coherent task. Extract methods when they make the flow clearer, not merely to reduce line counts.
- Follow the surrounding code style and use WordPress APIs where applicable. Avoid unrelated formatting changes.
- Preserve backward compatibility when refactoring, including existing shortcode syntax and output, hooks, and externally used class and global names. See `README.md` for the compatibility contracts.
- Write comments to explain reasons, compatibility constraints, or non-obvious decisions rather than restating the code.
- Keep changes focused on the requested behavior. Do not broaden a feature change into an unrelated architectural rewrite.

## Required local browser regression check

After a change that could affect existing embeds or the Classic block form-insertion flow, run the repository skill [test-wordpress-local](.agents/skills/test-wordpress-local/SKILL.md) before declaring the work verified. Use the user's own Chrome session by default.

This applies to TinyMCE registration and assets, form-picker callbacks and modal lifecycle, shortcode parsing/output, the shared renderer, plugin bootstrap/hooks, editor asset loading, and dependency/build/packaging changes that could affect those paths. Judge changes elsewhere by their effect on the same behavior. Documentation-only edits do not require a browser run.

At minimum, exercise Classic block → Jotform button → select a real form → apply block changes → save draft → reload editor → frontend preview with usable form fields. Inspect an existing legacy embed without modifying it. For picker lifecycle or editor-focus changes, also cover cancel/reopen, repeated insertion, and two Classic blocks.

If the local site, browser control, Jotform login, or a usable form is unavailable, complete independent checks and report the exact blocked steps. Do not replace the UI flow with manual shortcode insertion or simulated picker messages and claim it passed. Report which checks ran, their outcomes, and any remaining gaps.

Keep credentials and machine-specific configuration out of tracked files. Use disposable local drafts; do not submit forms or publish test content unless the user requests it.
