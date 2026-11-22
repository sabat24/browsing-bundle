# Package hosting options

Type: research
Status: resolved
Blocked by:

## Question

How should this Composer package be hosted and consumed by the personal Symfony apps (flights, typy, luxmed, translator, logistic/php)?

Compare, from primary sources:

- Public GitHub repository plus Packagist
- Private GitHub plus Packagist (if applicable) or GitHub Packages (Composer)
- Bitbucket VCS repository in each app's `composer.json` (`vcs` / `git`)
- Satis in front of Bitbucket (or GitHub), as described at https://composer.github.io/satis/
- Packagist private / Private Packagist

Constraints to check against the environment: these apps currently have no Satis and no private Composer registry (GWO uses `https://packages.gwo.pl` elsewhere, not this stack); Bitbucket and GitHub may both be in play; the package may stay private or be public.

For each option: auth model, how `composer update` works in Dockerized Symfony apps, tagging/versions, cost, and whether a private package can still use Flex. Recommend nothing as a decision — list facts and trade-offs. This ticket unblocks [Package identity](03-package-identity.md).

Write findings to `.scratch/crawler-spec/research/package-hosting-options.md`.

## Answer

Public Packagist is the only zero-config path for these apps; Packagist.org cannot host private code. GitHub Packages has no Composer registry. A private package is consumed as a VCS URL in each app, via Satis (`composer` repo of static `packages.json`), or via Private Packagist (from €59/mo Cloud). These five apps have no Satis/registry today (GWO’s `https://packages.gwo.pl` is a different stack); four remotes are already Bitbucket. Flex still works for a private package through a separate recipe endpoint, or with no recipe. No hosting decision.

Findings: [research/package-hosting-options.md](../research/package-hosting-options.md).
