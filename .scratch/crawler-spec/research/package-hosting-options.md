# Package hosting options

Question: how to host and consume this Composer package from the personal Symfony apps (flights, typy, luxmed, translator, logistic/php). No hosting decision is made here.

Primary sources: official Composer, Satis, Packagist.org, Private Packagist, GitHub Packages, and Symfony Flex documentation, plus the consumer apps’ `composer.json` / Docker files and git remotes. Secondary write-ups are not used as evidence.

## Environment (this stack)

Facts from the consumer trees as of this research:

- None of flights, typy, luxmed, translator, or logistic/php declare a `repositories` key. Composer therefore uses only the default Packagist.org repository ([Composer repositories](https://getcomposer.org/doc/05-repositories.md): “By default, only the Packagist.org repository is registered”).
- All five are Symfony Flex projects (`symfony/flex` in `require`, `allow-plugins.symfony/flex: true`). flights / typy / luxmed / logistic set `extra.symfony.allow-contrib` to `false`; translator sets it to `true`. All are `license: proprietary`.
- Composer is run inside Docker, not on the host. flights: `docker-compose exec flights composer install` ([AGENTS.md](../../../../flights/AGENTS.md)); typy: `docker compose exec bets composer install`. The flights image installs `git`, `zip`, `unzip`, and Composer (`/home/sabat/projects/flights/docker/local/Dockerfile`). The app tree is bind-mounted at `/var/www`. No `COMPOSER_AUTH`, `auth.json`, or SSH agent is configured in `docker-compose.yml`.
- Git remotes today: flights, typy (`bets`), luxmed, and logistic are `git@bitbucket.org:sabatowski/…`. translator has no remote. This crawler repo has no remote and no `composer.json` yet.
- There is no Satis (or other private Composer registry) in this stack. GWO is a different stack: `https://packages.gwo.pl` is a `composer`-type repository in e.g. `/home/sabat/projects/gwo/gwo-portal/composer.json`, alongside `https://wpackagist.org`. That is not wired into flights/typy/luxmed/translator/logistic.

A local `path` repository ([Composer path repos](https://getcomposer.org/doc/05-repositories.md#path)) is a consumption overlay for development (symlink/mirror a directory), not a hosting option. The spec map still lists path-repo vs tagged versions as unspecified.

## Cross-cutting Composer facts

These apply to every option.

**Root-only repositories.** Custom repositories must be declared in each consuming app’s `composer.json`. Repository declarations in dependencies are ignored ([Composer repositories](https://getcomposer.org/doc/05-repositories.md); [schema `repositories`](https://getcomposer.org/doc/04-schema.md#repositories)).

**Auth storage.** Credentials live in project `auth.json`, global `auth.json`, inline `composer.json` (discouraged), or the `COMPOSER_AUTH` environment variable (JSON object). Project `auth.json` should be gitignored ([Authentication for privately hosted packages](https://getcomposer.org/doc/articles/authentication-for-private-packages.md)). `COMPOSER_AUTH` is the documented way to inject the same JSON in CI or a container ([Composer CLI env vars](https://getcomposer.org/doc/03-cli.md#composer-auth)).

**Versions.** Do not hardcode `version` in a VCS package’s `composer.json`. Composer infers versions from tags and branches ([Libraries](https://getcomposer.org/doc/02-libraries.md#library-versioning); [Versions](https://getcomposer.org/doc/articles/versions.md)). Tags `X.Y.Z` / `vX.Y.Z` become stable versions; other branches become `dev-<branch>`. Consumer apps set `minimum-stability: stable` (logistic: `beta`) and `prefer-stable: true`, so untagged branches need an explicit `@dev` (or similar) constraint.

**Dist vs source.** GitHub and Bitbucket VCS drivers can fetch zip `dist` via their APIs without a git client; otherwise Composer clones `source`. Tags typically install from dist; branches clone the repo ([Versions](https://getcomposer.org/doc/articles/versions.md#branches); [VCS Git alternatives](https://getcomposer.org/doc/05-repositories.md#git-alternatives)).

**Flex vs hosting.** Flex is a Composer plugin already enabled in every consumer. Recipes are a separate lookup from package hosting ([Symfony setup: Installing Packages](https://symfony.com/doc/current/setup.html)). Official public recipe repos are [symfony/recipes](https://github.com/symfony/recipes) and [symfony/recipes-contrib](https://github.com/symfony/recipes-contrib). `extra.symfony.allow-contrib` only opts into recipes-contrib, not a private recipe store. Private bundles can still use Flex by pointing `extra.symfony.endpoint` at a private recipes repository ([Flex private recipes](https://symfony.com/doc/current/setup/flex_private_recipes.html)). A package can also be required with Flex installed and no recipe; then bundle registration / config is manual.

---

## Option A — Public GitHub (or Bitbucket) + Packagist.org

### What official docs say

Packagist.org is Composer’s default public repository ([Packagist.org about](https://packagist.org/about); [Publishing to packagist](https://getcomposer.org/doc/02-libraries.md#publishing-to-packagist)). Submit a **public HTTPS** repository URL after committing `composer.json` at the repo root. Packagist crawls tags as versions (`X.Y.Z` / `vX.Y.Z`). Existing packages without a hook are crawled weekly; GitHub/Bitbucket/GitLab/Gitea hooks crawl on push ([Packagist.org about](https://packagist.org/about)). Bitbucket webhook URL: `https://packagist.org/api/bitbucket?username=USERNAME&apiToken=API_TOKEN`.

Packagist.org is not for private code: “Use Private Packagist if you want to share private code as a Composer package … without publishing it for everyone on Packagist.org” ([Packagist.org about](https://packagist.org/about)). Vendor names become reserved once a package is published.

Consumers add nothing under `repositories`; they `require` the package name. That matches the current consumer `composer.json` files.

### Auth / Docker / `composer update`

No package-specific auth. `composer update` inside the container talks to packagist.org over HTTPS (already how these apps install Symfony and other public packages). GitHub rate limits can still apply to VCS metadata in other situations; for a Packagist-published package Composer uses Packagist metadata and dist URLs.

### Tagging / versions

Tag in git → Packagist crawl (instant with hook) → `composer update` in each app can resolve the new constraint. Branches appear as `dev-*` versions.

### Cost

Packagist.org hosting is free. Public GitHub Packages usage is also free, but that is unrelated (no Composer registry; see Option B). GitHub/Bitbucket public repo hosting follows those products’ public-repo terms.

### Flex

A public Packagist package can have a recipe in the official recipes or recipes-contrib repositories ([Symfony setup](https://symfony.com/doc/current/setup.html)). Contrib recipes need `allow-contrib: true` (only translator has that today). Flex itself does not require Packagist; the recipe endpoint and the Composer repository are independent.

### Trade-offs

- Lowest consumer friction: no `repositories`, no tokens, no extra Docker secrets.
- Source and package metadata are public. Incompatible with “stay private.”
- Name/vendor on Packagist.org is effectively permanent ([Packagist.org about](https://packagist.org/about)).
- Relies on Packagist.org + the VCS host for dist (GitHub/Bitbucket zip APIs).

---

## Option B — Private GitHub + Packagist.org, or GitHub Packages (Composer)

### Private GitHub + Packagist.org

Not applicable for a private package. Packagist.org requires a public HTTPS repository URL and tells you to use Private Packagist for private code ([Packagist.org about](https://packagist.org/about)). A private GitHub repo is still consumable as a Composer **VCS** repository (Option C), not via packagist.org.

### GitHub Packages Composer registry

GitHub Packages documents these registries only: npm, RubyGems, Apache Maven, Gradle, NuGet, and Docker/Container ([Introduction to GitHub Packages](https://docs.github.com/en/packages/learn-github-packages/introduction-to-github-packages); [Working with a GitHub Packages registry](https://docs.github.com/en/packages/working-with-a-github-packages-registry)). There is no Composer client or `composer.json` row in the supported-clients table.

The Composer team states the same: “GitHub Packages does not support Composer at all” ([Private Packagist about](https://packagist.com/about/)).

GitHub Dependabot can talk to an external `composer-repository` (example URL `https://repo.packagist.com/…`) ([Dependabot private registries](https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/configure-access-to-private-registries)). That is a consumer of a Composer registry, not GitHub Packages hosting Composer.

GitHub Packages billing (free public packages; private storage/transfer quotas on the GitHub plan) therefore does not apply to this PHP package unless some other ecosystem registry were used ([GitHub Packages billing](https://docs.github.com/en/billing/managing-billing-for-your-products/managing-billing-for-github-packages/about-billing-for-github-packages)).

### Trade-offs

- “Private GitHub + Packagist.org” does not keep the package private on Packagist.org.
- “GitHub Packages Composer” is not a documented GitHub product. Private GitHub source can still be used via Composer VCS (Option C) or a Composer repository in front of it (Options D/E).

---

## Option C — VCS / git repo in each app’s `composer.json` (Bitbucket or GitHub)

### What official docs say

Any git repo with a root `composer.json` is already Composer-installable if the consumer lists it as a `vcs` repository and `require`s the package name ([Publishing to a VCS](https://getcomposer.org/doc/02-libraries.md#publishing-to-a-vcs); [VCS repositories](https://getcomposer.org/doc/05-repositories.md#vcs)). Private GitHub and Bitbucket are the documented private-repo case:

```json
{
    "repositories": [
        { "type": "vcs", "url": "git@ssh.bitbucket.org:vendor/my-private-repo.git" }
    ],
    "require": { "vendor/my-private-repo": "dev-master" }
}
```

“The only requirement is the installation of SSH keys for a git client” ([Using private repositories](https://getcomposer.org/doc/05-repositories.md#using-private-repositories)).

Type `vcs` auto-selects a driver from the URL. You may set `github`, `bitbucket`, or `git` explicitly. GitHub and Bitbucket drivers use those sites’ APIs for zip `dist` ([Git alternatives](https://getcomposer.org/doc/05-repositories.md#git-alternatives)). **Bitbucket driver:** “the repository endpoint for Bitbucket needs to be https rather than git” ([Bitbucket Driver Configuration](https://getcomposer.org/doc/05-repositories.md#bitbucket-driver-configuration)).

`no-api: true` on a GitHub VCS repo clones with git but still tries GitHub zip files.

### Auth

- SSH URL (`git@ssh.bitbucket.org:…` or `git@github.com:…`): git client + SSH keys in the environment that runs Composer ([Using private repositories](https://getcomposer.org/doc/05-repositories.md#using-private-repositories)).
- HTTPS GitHub: `github-oauth.github.com` token. Fine-grained PAT with Contents: Read for private repos; classic `repo` is broader. Needed for `vcs` entries pointing at private GitHub and for HTTPS clone/dist ([github-oauth](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#github-oauth)).
- HTTPS Bitbucket: `bitbucket-oauth` (OAuth consumer, Repository > Read) or HTTP basic with Atlassian email + API token (`read:repository:bitbucket`) ([bitbucket-oauth](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#bitbucket-oauth)).

### Docker / `composer update`

`composer update` in `docker-compose exec <service> …` runs as the image user (`developer`, uid 1000 in flights). That process must see credentials:

- Mount SSH keys / `SSH_AUTH_SOCK` into the container, or
- Set `COMPOSER_AUTH` on the service, or
- Provide `auth.json` in the bind-mounted project (gitignored) or in the container user’s Composer home.

None of that exists in the current compose files. The image does include `git`, so a `git`/`vcs` clone can work once keys or tokens are present. Each of the five apps needs its own `repositories` entry (root-only rule). Private Packagist docs note that Composer walks tags/branches of every VCS repo on each update, which is slower than a `composer` repository ([Private Packagist setup: Add VCS repositories](https://packagist.com/docs/setup)).

### Tagging / versions

Same VCS versioning as Option A, but there is no Packagist crawl: `composer update` talks to GitHub/Bitbucket (API or git) at update time. New tags are visible as soon as the host lists them.

### Cost

No extra Composer-registry product. Cost is the existing Bitbucket/GitHub plan. Aligns with current remotes (four apps already on Bitbucket).

### Flex

Independent of VCS hosting. Private recipe repo + `extra.symfony.endpoint` ([Flex private recipes](https://symfony.com/doc/current/setup/flex_private_recipes.html)), or no recipe. GitHub is the documented private-recipe host; GitLab is the other. Bitbucket is not shown as a Flex recipe endpoint in that Symfony page.

### Trade-offs

- No extra service to run. Fits current Bitbucket remotes.
- Five copies of the same `repositories` block; forgotten in one app → install fails.
- Every `composer update` hits the VCS host (API rate limits / SSH). No shared `packages.json` cache.
- Docker auth is new work (keys or `COMPOSER_AUTH`) that these compose files do not have.
- Package stays as private as the git repo.

---

## Option D — Satis in front of Bitbucket or GitHub

Official: [Satis](https://composer.github.io/satis/), [Using Satis](https://composer.github.io/satis/using.html), [Composer: Satis](https://getcomposer.org/doc/05-repositories.md#satis), [Handling private packages](https://getcomposer.org/doc/articles/handling-private-packages.md#satis).

Satis is an open-source **static** Composer repository generator: “ultra-lightweight, static, file-based version of Packagist.” You list VCS (or other) repositories in `satis.json`, run `bin/satis build`, and host the output (`packages.json` + Composer v2 `p2/` metadata) on any static HTTP server.

Typical `satis.json`: `name` (valid package name, e.g. `acme/satis`) and `homepage` are required; `repositories` with `{ "type": "vcs", "url": "…" }`; either `"require-all": true` or a `require` map. Build: `php bin/satis build satis.json web/`. Documented to run as a cron job. Docker: `docker pull composer/satis` / `ghcr.io/composer/satis` ([Satis README](https://github.com/composer/satis/blob/main/README.md)).

Consumers add **one** `composer` repository:

```json
{ "repositories": [{ "type": "composer", "url": "https://packages.example.org/" }] }
```

That is the same pattern GWO uses with `https://packages.gwo.pl`, but GWO is not this stack.

### Auth

Two layers:

1. **Satis build → VCS.** SSH keys (`--no-interaction` so git does not prompt), `auth.json` next to `satis.json`, global Composer auth, or `COMPOSER_AUTH` ([Using Satis: Authentication](https://composer.github.io/satis/using.html)).
2. **Apps → Satis HTTP.** A URL alone is readable by anyone who knows it. Restrict with TLS + HTTP basic, client certificate, SSH (`ssh2.sftp://`, needs SSH2 PECL), or a custom token header ([Using Satis: Security](https://composer.github.io/satis/using.html); [Handling private packages: Security](https://getcomposer.org/doc/articles/handling-private-packages.md#security)).

Satis has no per-user access control in the product itself ([Private Packagist about](https://packagist.com/about/): “Satis has no per-user access control”).

### Docker / `composer update`

Apps `composer update` against the Satis URL (HTTPS). Dist can be:

- GitHub/Bitbucket zip URLs copied into metadata (installs still depend on those hosts), or
- Satis `archive` (`directory`, `format` zip/tar, optional `prefix-url`) so zips are served from Satis ([Using Satis: Downloads](https://composer.github.io/satis/using.html)).

`archive` checksums change if archives are rebuilt; Satis documents keeping the archive directory persistent, or `checksum: false`, or `rearchive: false`.

This stack would need: a Satis host (or static files + rebuild job), credentials for Bitbucket/GitHub at build time, and app-side auth if the Satis URL is not public. None of that exists in flights/typy/luxmed/translator/logistic today.

### Tagging / versions

Same git tags as other options. Visibility in apps depends on rebuild: full cron rebuild, or partial `php bin/satis build satis.json web/ vendor/package` / `--repository-url` (webhooks) ([Partial updates](https://composer.github.io/satis/using.html)). Unlike Packagist/Private Packagist, there is no built-in “push tag → metadata live” without that job.

### Cost

Satis is MIT open source. Cost is whatever serves the static output and runs the build (VM, object storage, CI). No Packagist.com subscription.

### Flex

Unchanged: Flex recipes are not served by Satis. Private Flex endpoint remains a separate GitHub/GitLab recipes repo.

### Trade-offs

- One registry URL in each app (like GWO’s `packages.gwo.pl`), instead of repeating VCS URLs.
- You operate a generator: rebuilds, persistence of archives, TLS, who can GET the URL.
- Stale metadata if the build job lags; first build / empty output-dir resets `published-time` and can interact with Composer cooldown ([Publication times](https://composer.github.io/satis/using.html)).
- No per-developer tokens.
- Matches “host metadata of private packages” without publishing to packagist.org.

---

## Option E — Private Packagist (packagist.com)

Official: [packagist.com docs](https://packagist.com/docs), [setup](https://packagist.com/docs/setup), [pricing](https://packagist.com/pricing), [about](https://packagist.com/about/), [Composer: Private Packagist](https://getcomposer.org/doc/05-repositories.md#private-packagist), [Handling private packages](https://getcomposer.org/doc/articles/handling-private-packages.md#private-packagist).

Commercial Composer repository by Packagist Conductors (Composer/Packagist.org authors). Cloud or self-hosted. Private packages from GitHub, GitLab, Bitbucket, or any git/svn/hg URL. New versions on git tag/push via webhooks. Also mirrors packagist.org.

Consumer `composer.json` (org slug is an example):

```json
"repositories": [
    {"type": "composer", "url": "https://repo.packagist.com/acme-company/"},
    {"packagist.org": false}
]
```

Disabling packagist.org is required so public packages come from the mirror ([setup](https://packagist.com/docs/setup)). Composer 2 skips packagist.org automatically when mirrored; Composer 1 would fetch twice if both are enabled.

### Auth

User: `composer config --global --auth http-basic.repo.packagist.com <user> <token>`. CI/deploy: organization read-only tokens (free; not billed as users) or `COMPOSER_AUTH='{"http-basic":{"repo.packagist.com":{"username":"token","password":"<token>"}}}'` ([setup](https://packagist.com/docs/setup)). Every human who runs `composer update`/`install` against it needs a user account ([pricing FAQ](https://packagist.com/pricing)).

### Docker / `composer update`

Same as any authenticated `composer` repository: put `COMPOSER_AUTH` (or `auth.json`) on the container. Then `composer update` uses `https://repo.packagist.com/…`. After adding the repo, `composer update mirrors` rewrites lock dist URLs ([setup](https://packagist.com/docs/setup)).

Sync with Bitbucket is a documented organization type ([docs quick start](https://packagist.com/docs)).

### Tagging / versions

Push a git tag; webhook updates package metadata; apps resolve on next `composer update`. Private Packagist contrasts this with Satis rebuilds ([about](https://packagist.com/about/)).

### Cost (published)

- Cloud: from **€59/month including 3 users**; extra users **€17/month**; 14-day trial; monthly or annual; cancel anytime ([about](https://packagist.com/about/), [pricing](https://packagist.com/pricing)). Annual listing also shows €649/year base in the pricing page UI.
- Self-hosted: Helm from **€3,900/year**, Kots from **€5,900/year**, including 10 users; extra user/suborg €199/year; 30-day trial ([Self-hosted pricing](https://packagist.com/pricing/self-hosted)).
- “Working by yourself? Get in touch for a special single user plan” ([pricing](https://packagist.com/pricing)).
- Prices exclude VAT.

Revenue funds Composer and Packagist.org ([about](https://packagist.com/about/)).

### Flex

Same split as other private options: Private Packagist is the Composer repository, not a Flex recipe server. Private recipes still need `extra.symfony.endpoint`.

### Trade-offs

- Least operational load of the private-registry options; Bitbucket sync and CI tokens are documented.
- Recurring cost at published Cloud/self-hosted rates; billed per human user.
- Forces `packagist.org: false` and mirror workflow in every consumer (behavior change for all public packages, not only this one).
- Import-from-Satis exists if Satis were introduced first ([setup](https://packagist.com/docs/setup)).
- Overkill relative to a single private package if the only need is hiding this bundle from packagist.org.

---

## Flex (all options)

| Package visibility | Flex recipe path (official) |
| --- | --- |
| Public on Packagist.org | Contribute to [symfony/recipes](https://github.com/symfony/recipes) or [symfony/recipes-contrib](https://github.com/symfony/recipes-contrib). Contrib needs `allow-contrib` (false in four of five apps). |
| Private | Separate private recipes git repo + `extra.symfony.endpoint` ([Flex private recipes](https://symfony.com/doc/current/setup/flex_private_recipes.html)). Documented hosts: GitHub and GitLab. |
| Any | Flex can stay enabled with **no** recipe: `composer require` still installs; `bundles.php` / config are manual. |

Hosting choice does not enable or block Flex. A private package can use Flex; it cannot use the official public recipe repos unless the package is public enough for those repos to reference it.

---

## Docker summary

All five consumers run Composer in an app container with the project bind-mounted. flights’ image has `git` + Composer and no auth plumbing.

| Option | What the container needs beyond today’s compose |
| --- | --- |
| A Public Packagist | Nothing extra |
| B GitHub Packages Composer | Not applicable (no Composer registry) |
| C VCS Bitbucket/GitHub | SSH keys or `COMPOSER_AUTH` / `auth.json`; `git` already in flights image |
| D Satis | Reachable Satis URL; optional HTTP basic/token; `COMPOSER_AUTH` if protected |
| E Private Packagist | `COMPOSER_AUTH` or `auth.json` for `repo.packagist.com`; `packagist.org: false` in `composer.json` |

A `path` repo for local flights cutover would also need the crawler directory mounted into the container (not a hosting choice).

---

## Comparison (facts only)

| | A Public Packagist | B GitHub Packages Composer | C VCS in each app | D Satis | E Private Packagist |
| --- | --- | --- | --- | --- | --- |
| Official status | Default public repo | **No Composer registry** | Documented for private GitHub/Bitbucket | Official static generator | Official commercial repo |
| Privacy | Public | n/a | Private as the git repo | Private if HTTP is locked down | Private; per-user tokens |
| Consumer `repositories` | None | n/a | VCS URL × 5 apps | One `composer` URL | One `composer` URL + disable packagist.org |
| Auth in Docker today | None needed | n/a | Missing (keys/`COMPOSER_AUTH`) | Missing if Satis is private | Missing (`COMPOSER_AUTH`) |
| New versions | Tag + Packagist hook | n/a | Tag; next `composer update` hits VCS | Tag + Satis rebuild | Tag + webhook |
| Cost | Free | n/a | Existing git host | Self-host Satis | From €59/mo Cloud (3 users) |
| This environment | Matches current `composer.json` | — | Matches Bitbucket remotes | No Satis here; GWO uses a `composer` URL elsewhere | Not in this stack |
| Flex | Public recipes possible | n/a | Private recipes or none | Private recipes or none | Private recipes or none |

---

## Sources

- [Composer: Repositories](https://getcomposer.org/doc/05-repositories.md) (VCS, private GitHub/Bitbucket, path, Satis, Private Packagist, disable packagist.org)
- [Composer: Libraries](https://getcomposer.org/doc/02-libraries.md) (VCS install, Packagist submit, versioning)
- [Composer: Versions](https://getcomposer.org/doc/articles/versions.md)
- [Composer: Authentication for privately hosted packages](https://getcomposer.org/doc/articles/authentication-for-private-packages.md)
- [Composer: Handling private packages](https://getcomposer.org/doc/articles/handling-private-packages.md)
- [Composer: CLI `COMPOSER_AUTH`](https://getcomposer.org/doc/03-cli.md#composer-auth)
- [Composer schema: repositories](https://getcomposer.org/doc/04-schema.md#repositories)
- [Satis](https://composer.github.io/satis/) · [Using Satis](https://composer.github.io/satis/using.html) · [Satis README](https://github.com/composer/satis/blob/main/README.md)
- [Packagist.org about](https://packagist.org/about)
- [Private Packagist docs](https://packagist.com/docs) · [setup](https://packagist.com/docs/setup) · [pricing](https://packagist.com/pricing) · [about](https://packagist.com/about/) · [self-hosted pricing](https://packagist.com/pricing/self-hosted)
- [GitHub Packages introduction](https://docs.github.com/en/packages/learn-github-packages/introduction-to-github-packages) · [registries](https://docs.github.com/en/packages/working-with-a-github-packages-registry) · [billing](https://docs.github.com/en/billing/managing-billing-for-your-products/managing-billing-for-github-packages/about-billing-for-github-packages)
- [Symfony Flex private recipes](https://symfony.com/doc/current/setup/flex_private_recipes.html) · [Symfony setup (Flex recipes)](https://symfony.com/doc/current/setup.html)
- Local: consumer `composer.json` files; flights `docker-compose.yml` and `docker/local/Dockerfile`; git remotes; GWO `gwo-portal/composer.json` (`https://packages.gwo.pl`)
