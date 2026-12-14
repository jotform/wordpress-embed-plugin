# Router decision tree (v1)

This is a lightweight routing guide. It assumes you can run `wp-project-triage` first.

## Step 1: classify repo kind (from triage)

Use `triage.project.kind` and the strongest signals:

- `wp-core` → treat as WordPress core checkout work (core patches, PHPUnit, build tools).
- `wp-site` → treat as a full site repo (wp-content present; changes might be theme + plugins).
- `wp-block-theme` → theme.json/templates/patterns workflows.
- `wp-theme` → classic theme workflows (templates PHP, `functions.php`, `style.css`).
- `wp-block-plugin` → Gutenberg block development in a plugin (block.json, build pipeline).
- `wp-plugin` / `wp-mu-plugin` → plugin workflows (hooks, admin, settings, cron, REST, security).
- `gutenberg` → Gutenberg monorepo workflows (packages, tooling, docs).

If multiple kinds match, prefer the most specific:
`gutenberg` > `wp-core` > `wp-site` > `wp-block-theme` > `wp-block-plugin` > `wp-theme` > `wp-plugin`.

## Step 2: route by user intent (keywords)

This repository is a single plugin (`wp-plugin`). Only the skills in `.agents/skills/` are installed here; route to them and do not invent skills that are not present.

- **Any change to plugin code, hooks, bootstrap, shortcode, renderer, admin notice, uninstall, security, the Gutenberg block in `src/`, build tooling, or release packaging**
  - Route → `wp-plugin-development` (`.agents/skills/wp-plugin-development/SKILL.md`).
  - For the block in `src/` and the `@wordpress/scripts` build, also follow the Build section of `README.md`.
- **Testing in the local WordPress, backward compatibility, Classic block / TinyMCE form picker, existing shortcodes, adding forms**
  - Route → `test-wordpress-local` (`.agents/skills/test-wordpress-local/SKILL.md`).
- **After any change that can affect existing embeds or the Classic block form-insertion flow**
  - Route → `test-wordpress-local` before declaring the work verified, as `AGENTS.md` requires.
- **Topics without an installed skill (REST API, Interactivity API, WP-CLI, PHPStan, performance, Playground)**
  - Follow `AGENTS.md`, `README.md`, and the official WordPress developer documentation. Do not route to an upstream skill name that is not installed.

## Step 3: guardrails checklist (always)

- Verify detected tooling before suggesting commands (Composer vs npm/yarn/pnpm).
- Prefer existing lint/test scripts if present.
- Take target WP core and PHP versions from `Requires at least` and `Requires PHP` in `readme.txt`; ask only if they are missing.
- `AGENTS.md` and `README.md` take precedence over the generic guidance in these skills.
