# Browsing

Reusable Symfony bundle (`sabat24/browsing-bundle`) for site browsing: sessions, cookies, transports (HttpClient, HttpBrowser, Chrome), and generic reads from a session. Site parsers stay in consuming apps. PHP namespace: `sabat24\Browsing\`.

This repo is the package home. Implement from [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md).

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

## Wayfinding

Load [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md) to implement. The wayfinder map that locked it: [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md). Issue-tracker operations: [`docs/agents/issue-tracker.md`](docs/agents/issue-tracker.md).

## Language

Terms: [`GLOSSARY.md`](GLOSSARY.md). Standing architecture: [`docs/adr/`](docs/adr/).

## Consumers

flights, typy, luxmed, logistic/php, translator. First cutover is whole flights (HTTP Crawler plus Airline Chrome capture). Other apps later; their needs still constrain this spec.