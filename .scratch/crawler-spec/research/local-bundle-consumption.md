# Local consumption of the Browsing bundle

Question: how a Dockerized Symfony app uses a local checkout of `sabat24/browsing-bundle` before Packagist exists, and how it edits that checkout after a Packagist tag, without PHP overlay machinery in the app.

Decision: [16 Standing path consumption](../issues/16-standing-path-consumption.md). Cutover plan: [06](../issues/06-flights-cutover-plan.md).

## Two eras

**Until Packagist (now, including issue 15).** Committed `require` `^0.1` plus a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). Gitignored Compose override bind-mounts the host checkout there. `composer update sabat24/browsing-bundle` makes `vendor/` a symlink. Lock records a path dist — install without that volume fails; accepted until 1.0. No `COMPOSER=` env, no second json/lock, no PHP in `src/`.

**After Packagist (1.0).** Delete the `repositories` entry, `composer update` from Packagist, commit lock. Local bundle edits in one app: gitignored volume **over** `vendor/sabat24/browsing-bundle`. Other apps keep their `^0.y` pins.

Per-app (not per-developer-on-the-same-app): typy without the path repository is untouched. Every flights developer needs the Compose override for `composer install` until Packagist.

Path repository: local directory; symlink when possible. Force symlink with `"symlink": true`. Override inferred version with `options.versions` keyed by package name ([Path](https://getcomposer.org/doc/05-repositories.md#path)). Untagged checkouts otherwise become `dev-main` (or a branch name) and will not satisfy `^0.1`.

Composer 2 repositories are canonical by default; a path repo listed first wins over implicit Packagist for that package ([Repository priorities](https://getcomposer.org/doc/articles/repository-priorities.md)).

**Compose:** default merge is `compose.yaml` + optional `compose.override.yaml`. `docker-compose.yml` remains a supported project filename. Volumes in an override merge by container target path; new targets are added ([Merge Compose files](https://docs.docker.com/compose/how-tos/multiple-compose-files/merge/)). Relative paths in the override resolve against the **base** Compose file, not the override file.

---

## Rejected: `COMPOSER` env + generated `composer.local.json` + PHP hook

Composer has **no merge of a delta file**. The official overlay is the `COMPOSER` environment variable: it replaces the `composer.json` filename, and the lock file follows that name (`composer.local.json` → `composer.local.lock`) ([CLI env vars](https://getcomposer.org/doc/03-cli.md#composer)).

That overlay was implemented in flights as `BrowsingOverlay` (`post-install-cmd` regenerating `composer.local.json`, marker file, recurse guards). It is the wrong layer: app code for a Composer/dev-workflow problem, a second lock, and a hook that can run `composer update`. Issue 16 deleted it.

`composer.local.json` is a **full** copy (Composer does not merge fragments). Drift when committed `composer.json` changes is the cost of “no official merge.” Not worth a PHP class.

Setting `COMPOSER` on the container makes `composer require` write the gitignored file instead of committed json. A standing path in committed `composer.json` until Packagist avoids that split.

---

## Rejected: other mechanisms (until Packagist)

**wikimedia/composer-merge-plugin.** Third-party plugin in committed `require`. Standing dependency in every consumer for a local-only workflow; merge still participates in the default lock.

**`composer config --global` path repo.** Writes `$COMPOSER_HOME/config.json` and applies to **every** project on the machine ([config](https://getcomposer.org/doc/03-cli.md#config)). Violates per-app pins.

**Vendor bind-mount as the *install* mechanism.** Composer never registers the package (`installed.json` / autoload). Fine **after** Packagist has already installed the package (second era). Not enough before the package is in `require`.

**Daily add/remove of a VCS or path repo.** Accidental commit of `composer.json`. The standing path is added once at cutover and deleted once on Packagist day.

---

## Version aliases

Inline alias (`dev-main as 1.2.3`) lives in **require** ([versions / aliases](https://getcomposer.org/doc/articles/versions.md#aliases)). Path `options.versions` keeps the require line `^0.1` through both eras.

---

## Comparison

| Mechanism | Until Packagist | After Packagist | Per-app | Live local edits |
|---|---|---|---|---|
| Standing path + Compose volume | **decision** | delete path, update from Packagist | yes (path in that app’s json) | symlink |
| Vendor bind-mount over `vendor/…` | autoload missing | **decision** for edits | yes (that app’s override) | mount |
| `COMPOSER=` + `composer.local.json` + PHP hook | rejected | rejected | yes | symlink |
| Merge plugin | rejected | rejected | yes | yes |
| Global `COMPOSER_HOME` path | rejected | rejected | **no** | yes |
