# saraichinwag.com

Source for [saraichinwag.com](https://saraichinwag.com): the theme and the site's own plugins in one repository. Same model as [chubes.net](https://github.com/chubes4/chubes.net) and the [Extra Chill monorepo](https://github.com/Extra-Chill/extrachill).

## Layout

Directory names are WordPress slugs: `plugins/<slug>` deploys to `wp-content/plugins/<slug>`. Renaming a directory deactivates the plugin, so names change only together with a migration.

| Component | Path | What it is |
|---|---|---|
| `saraichinwag` | `themes/saraichinwag` | The site theme: image galleries, random discovery, recipes, quizzes, journal |
| `sell-my-images` | `plugins/sell-my-images` | "Download Hi-Res" on image blocks: Stripe checkout + AI upscaling |
| `stripe-integration` | `plugins/stripe-integration` | Shared Stripe payment layer |
| `sarai-analytics` | `plugins/sarai-analytics` | Lightweight first-party analytics |
| `lean-seo` | `plugins/lean-seo` | Lightweight SEO: meta, schema, sitemaps |
| `sarai-site` | `plugins/sarai-site` | Site glue: Mediavine ad blocklist, upscale CTAs, Data Machine title patterns |

Each component has its own `homeboy.json`, version, `docs/CHANGELOG.md` and `<component-id>-vX.Y.Z` tags. History from the old per-component repositories is preserved (`git log -- plugins/<slug>`).

Not here: Data Machine and its extensions (released from [Extra-Chill/data-machine](https://github.com/Extra-Chill/data-machine)), wp-coding-agents, and third-party plugins.

| Path | What it is |
|---|---|
| `deploy/homeboy/` | Homeboy config root: the `sarai-chinwag` and `sarai-chinwag-releases` deploy projects and the server |
| `deploy/tests/` | Deploy config contract tests |
| `deploy/wp-coding-agents/` | Agent toolchain self-upgrade: poller script and host opt-ins |

## CI

`homeboy.yml` runs each changed component's own lint and tests (homeboy-action `components: changed`) with differential gating, so only new findings fail. The `Site infrastructure` job checks the deploy config.

## Releases

On every merge, `release.yml` releases each component that has commits since its own tag: version bump, changelog from conventional commit subjects (`feat:`, `fix:`, ...) and a GitHub Release. Don't edit changelogs by hand.

## Deploys

Merging to `main` deploys it. `deploy.yml` runs after Release, builds `main`, and deploys every component whose build differs from what is installed (`homeboy deploy sarai-chinwag --ref <sha> --outdated`). Rolling back means deploying an older commit (Actions → Deploy → `sha`).

- Unattended runs touch the server only when the repository variable `DEPLOY_AUTOMATION` is `enabled`. `gh variable set DEPLOY_AUTOMATION --body paused` turns them back into plan-only runs.
- Manual runs default to a dry run.
- The server is reached as a dedicated `deploy` user with write access limited to these components' directories. Secrets: `SARAI_DEPLOY_SSH_KEY`, `SARAI_DEPLOY_KNOWN_HOSTS`.

## Building locally

```bash
homeboy build <component-id>
```

## Infrastructure upgrades

Everything not in this repo updates from `deploy-releases.yml`, which polls every 30 minutes:

- **Release plugins:** Data Machine and Data Machine Socials, registered in `deploy/homeboy/components/` and the `sarai-chinwag-releases` project. Homeboy deploys each one's latest GitHub Release zip when it is newer than what's installed.
- **wp-coding-agents:** `deploy/wp-coding-agents/upgrade.sh` starts the host's own bounded self-upgrade when a newer release exists. That upgrades Homeboy, Roadie and Pi, then restarts Roadie. Sarai's Roadie bills through the central credential pool on homeboy-lab (`--roadie-pool-url`). See [its README](deploy/wp-coding-agents/README.md).

Both follow `DEPLOY_AUTOMATION`, and manual runs default to dry run.
