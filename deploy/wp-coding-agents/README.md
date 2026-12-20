# wp-coding-agents self-upgrade

Ported from `Extra-Chill/extrachill` `deploy/wp-coding-agents/`. `upgrade.sh` is the same script, except it points at this repository's server config. Keep the two in step.

`deploy-releases.yml` polls the latest wp-coding-agents release. When the host is behind, it SSHes in as `deploy` and runs only the root-owned `sudo wp-coding-agents-upgrade start` and `status`. That one upgrade also covers Homeboy (at the version wp-coding-agents pins), Roadie and Pi.

- **Grant:** `host.conf` gives `deploy` that sudo access through `SELF_UPGRADE_USERS`. wp-coding-agents reads the file from this repository's `main` through a root-owned mirror. Bootstrap once as root by running an upgrade with `--host-config-repo https://github.com/Sarai-Chinwag/saraichinwag.com --host-config-path deploy/wp-coding-agents/host.conf`; later upgrades remember it.
- **Trigger, not pin:** a release triggers the upgrade, but the wrapper applies reviewed `origin/main`. Afterwards the poller checks that `VERSION` reached at least that release.
- **Dry runs:** they read versions and never call sudo.
- **Roadie restarts:** the upgrade restarts Roadie even mid-session. Roadie records interrupted sessions and resumes them within 15 minutes, so a session continues where it left off; only the tool call that was running at the time is lost. Waiting for idle belongs in the wrapper: Extra-Chill/wp-coding-agents#922.

Test from the repository root (`/tmp` must allow exec, or set `TMPDIR`):

```sh
python3 deploy/tests/coding-agents-upgrade-test.py
```
