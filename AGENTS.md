# Browsing

Reusable Symfony bundle (`sabat24/browsing-bundle`) for site browsing: BrowsingContext, cookies, transports (HttpClient, HttpBrowser, Chrome), and generic reads from a context. Site parsers stay in consuming apps. PHP namespace: `Sabat24\Browsing\`.

This repo is the package home. Settled product and consumption notes: [docs/decisions/changes/](docs/decisions/changes/).

## Runtime environment

**On the host:** searching the repo, reading/editing files, `git`, and other repository operations (no PHP on the host).

**In Docker (`browsing` service):** PHP 8.4, Composer, PHPUnit, PHPStan, PHPCS, Rector.

- **Service name:** `browsing`
- **Project root in container:** `/var/www` (bind-mounted from repo root)

### Common commands

```bash
make up
docker-compose exec -u 1000 browsing composer install
make test
make static
make cs
make rector
```

## Language

Terms: [`GLOSSARY.md`](GLOSSARY.md).
