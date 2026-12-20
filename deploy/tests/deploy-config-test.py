#!/usr/bin/env python3
"""Every component directory is attached to the deploy project, and every
attachment points at a real component whose homeboy.json agrees on id and
remote_path."""
import json
import pathlib
import sys

root = pathlib.Path(__file__).resolve().parents[2]
project = json.loads((root / "deploy/homeboy/projects/sarai-chinwag/sarai-chinwag.json").read_text())
attached = {c["local_path"]: c for c in project["components"]}
errors = []

dirs = sorted(
    str(p.parent.relative_to(root))
    for pattern in ("themes/*/homeboy.json", "plugins/*/homeboy.json")
    for p in root.glob(pattern)
)
for d in dirs:
    if d not in attached:
        errors.append(f"{d} has a homeboy.json but is not attached to the sarai-chinwag project")

for local_path, c in attached.items():
    manifest = root / local_path / "homeboy.json"
    if not manifest.exists():
        errors.append(f"{local_path}: attached but has no homeboy.json")
        continue
    m = json.loads(manifest.read_text())
    if m.get("id") != c["id"]:
        errors.append(f"{local_path}: id {m.get('id')!r} != project {c['id']!r}")
    if m.get("remote_path") != c["remote_path"]:
        errors.append(f"{local_path}: remote_path {m.get('remote_path')!r} != project {c['remote_path']!r}")
    if pathlib.PurePosixPath(c["remote_path"]).name != pathlib.PurePosixPath(local_path).name:
        errors.append(f"{local_path}: directory name must match the installed slug in {c['remote_path']}")

# WordPress stores active plugins as "<dir>/<main file>". Renaming either one
# silently deactivates the plugin on deploy. These match production's
# active_plugins option; change one only together with a migration.
PLUGIN_MAIN_FILES = {
    "plugins/lean-seo": "lean-seo.php",
    "plugins/sarai-analytics": "sarai-analytics.php",
    "plugins/sarai-site": "sarai-site.php",
    "plugins/sell-my-images": "sell-my-images.php",
    "plugins/stripe-integration": "stripe-integration.php",
}
for local_path in attached:
    if not local_path.startswith("plugins/"):
        continue
    main = PLUGIN_MAIN_FILES.get(local_path)
    if main is None:
        errors.append(f"{local_path}: add its main plugin file to PLUGIN_MAIN_FILES")
    elif "Plugin Name:" not in (root / local_path / main).read_text() if (root / local_path / main).exists() else True:
        errors.append(f"{local_path}/{main}: missing, or has no Plugin Name header")

server = json.loads((root / "deploy/homeboy/servers" / f"{project['server_id']}.json").read_text())
if server.get("user") == "root":
    errors.append("deploy server user must be the restricted deploy user, not root")

# Release-asset components (deploy-releases.yml): each one in
# deploy/homeboy/components/ is attached to sarai-chinwag-releases with the same
# remote_path, comes from a GitHub repository, and is never also a monorepo
# component.
releases = json.loads((root / "deploy/homeboy/projects/sarai-chinwag-releases/sarai-chinwag-releases.json").read_text())
if releases.get("server_id") != project["server_id"]:
    errors.append("sarai-chinwag-releases must deploy to the same server as sarai-chinwag")
release_attached = {c["id"]: c for c in releases["components"]}
registered = {p.stem: json.loads(p.read_text()) for p in (root / "deploy/homeboy/components").glob("*.json")}
for cid in sorted(set(registered) | set(release_attached)):
    reg, att = registered.get(cid), release_attached.get(cid)
    if reg is None:
        errors.append(f"{cid}: attached to sarai-chinwag-releases but has no deploy/homeboy/components/{cid}.json")
        continue
    if att is None:
        errors.append(f"{cid}: registered but not attached to sarai-chinwag-releases")
        continue
    if reg.get("id") != cid:
        errors.append(f"components/{cid}.json: id {reg.get('id')!r} != file name")
    if reg.get("remote_path") != att["remote_path"]:
        errors.append(f"{cid}: remote_path {reg.get('remote_path')!r} != project {att['remote_path']!r}")
    if att.get("local_path"):
        errors.append(f"{cid}: release components have no local_path")
    if not str(reg.get("remote_url", "")).startswith("https://github.com/"):
        errors.append(f"{cid}: remote_url must be a GitHub repository")
    if pathlib.PurePosixPath(att["remote_path"]).name != cid:
        errors.append(f"{cid}: remote_path must end in the component id")
    if any(c["id"] == cid for c in project["components"]):
        errors.append(f"{cid}: deployed by both sarai-chinwag and sarai-chinwag-releases")

for e in errors:
    print(f"FAIL: {e}")
if errors:
    sys.exit(1)
print(f"OK: {len(attached)} monorepo components, {len(release_attached)} release components")
