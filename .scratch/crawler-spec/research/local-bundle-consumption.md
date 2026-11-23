# Local consumption of a Packagist bundle

Question: how a Dockerized Symfony app can use a local checkout of `sabat24/browsing-bundle` without committing a path repository, without a global symlink that would smash other apps’ version pins, and without rewriting the committed `composer.lock`.

## Gist

Composer has **no merge of a delta file**. The official overlay is the `COMPOSER` environment variable: it replaces the `composer.json` filename, and the lock file follows that name (`composer.local.json` → `composer.local.lock`) ([CLI env vars](https://getcomposer.org/doc/03-cli.md#composer)). A path repository in that local file, with `options.versions` to satisfy the app’s constraint, plus a gitignored Compose override for the volume and `COMPOSER=…`, meets every constraint. Bind-mounting over `vendor/` and `composer config repositories` (writes `composer.json`) do not.

## Constraints (from [Flights cutover plan](../issues/06-flights-cutover-plan.md))

1. Committed `composer.json` / `composer.lock` stay Packagist.
2. Local override is gitignored; developer does not edit committed `composer.json`.
3. Per-app opt-in. Other apps on the machine keep their Packagist pins.
4. Edit the bundle locally, see it in that app, no push/tag.
5. Local tree may be untagged / ahead of `^x.y`.
6. Composer runs in Docker; committed compose mounts only the app tree.

---

## Option A — `COMPOSER` env + path repo in a gitignored file (viable)

By setting `COMPOSER` it is possible to set the filename of `composer.json` to something else. Example: `COMPOSER=composer-other.json php composer.phar install`. The generated lock file uses the same name: `composer-other.lock` ([COMPOSER](https://getcomposer.org/doc/03-cli.md#composer)).

A gitignored `composer.local.json` is a **full** `composer.json` (Composer does not merge fragments). Copy the committed file, add a path repository. `composer.local.lock` is also gitignored, so `composer update` under this env never touches the committed lock.

Path repository: local directory, absolute or relative; symlink when possible, else copy. Force symlink with `"symlink": true`. Override inferred version with `options.versions` keyed by package name ([Path](https://getcomposer.org/doc/05-repositories.md#path)). Untagged checkouts otherwise become `dev-master` (or a branch name) and will not satisfy `^1.2`. Set `versions` to a version that matches the app’s committed constraint (typically the Packagist version currently in that app’s lock).

Composer 2 repositories are canonical by default; a path repo listed first wins over implicit Packagist for that package ([Repository priorities](https://getcomposer.org/doc/articles/repository-priorities.md)).

`composer config` without `--global` writes the local `composer.json` (or `--file`). `--global` writes `$COMPOSER_HOME/config.json` and would apply to **every** project on the machine ([config](https://getcomposer.org/doc/03-cli.md#config)). Both violate the constraints if used as the standing workflow.

**Compose:** default merge is `compose.yaml` + optional `compose.override.yaml`. `docker-compose.yml` remains a supported project filename. Volumes in an override merge by container target path; new targets are added ([Merge Compose files](https://docs.docker.com/compose/how-tos/multiple-compose-files/merge/)). A gitignored override can set `COMPOSER=composer.local.json` and bind-mount the host checkout to the path URL used in `composer.local.json` (e.g. `/opt/browsing-bundle`). Relative paths in the override resolve against the **base** Compose file, not the override file.

**Drift:** `composer.local.json` is a copy. When committed `composer.json` changes, refresh the local copy. That is the cost of “no official merge.”

**Per-app:** only the app that has these gitignored files is overridden. typy without them still installs from Packagist at its locked version.

---

## Option B — wikimedia/composer-merge-plugin (not viable as-is)

Not Composer core. It is a third-party plugin you `require` in the **committed** `composer.json`. That is a standing dependency in every consumer for a local-only workflow, and the merge still participates in the default `composer.lock`. Rejected for this plan.

---

## Option C — bind-mount over `vendor/sabat24/browsing-bundle` (not viable)

No path repository; committed lock untouched. Live edits work if PSR-4 paths match. Failures: `composer install` inside the container writes into the mounted bundle tree; new bundle dependencies are absent from `vendor`; `vendor/composer/installed.php` still describes the Packagist dist. Not an official Composer consumption mode.

---

## Option D — global path repo in `$COMPOSER_HOME/config.json` (not viable)

`composer config --global repositories.browsing path …` would make **every** app on the machine see the same checkout ([config --global](https://getcomposer.org/doc/03-cli.md#config)). Violates per-app version pins.

---

## Version aliases

Inline alias (`dev-main as 1.2.3`) lives in **require**, so it would have to appear in `composer.local.json`’s require, not in committed require ([versions / aliases](https://getcomposer.org/doc/articles/versions.md#aliases)). Prefer path `options.versions` so the local require line can stay identical to committed require.

---

## Comparison

| Mechanism | Committed json/lock intact | Gitignored overlay | Per-app | Live local edits | Version satisfy | Docker-visible |
|---|---|---|---|---|---|---|
| A `COMPOSER` + path + compose override | yes (`*.local.lock`) | yes | yes | yes (symlink) | `options.versions` | yes (volume) |
| B merge plugin | no (plugin + lock) | partial | yes | yes | possible | yes |
| C vendor bind-mount | lock yes; install clobbers bundle | compose only | yes | yes | Composer unaware | yes |
| D global config.json | json yes; all apps overridden | no | **no** | yes | possible | extra |

**Lockfile hazard:** any overlay that still uses the default `composer.lock` name can be committed by accident. Option A uses a different lock filename; Q9 still applies if someone copies that lock over.
