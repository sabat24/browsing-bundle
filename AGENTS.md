# Browsing

Reusable Symfony bundle (`sabat24/browsing-bundle`) for site browsing: BrowsingContext, cookies, transports (HttpClient, HttpBrowser, Chrome), and generic reads from a context. Site parsers stay in consuming apps. PHP namespace: `sabat24\Browsing\`.

This repo is the package home. v1 product: [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md). Luxmed cutover: [`.scratch/luxmed-cutover/spec.md`](.scratch/luxmed-cutover/spec.md).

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

v1 product spec (locked): [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md). Map that locked it: [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md).

Luxmed cutover spec (locked): [`.scratch/luxmed-cutover/spec.md`](.scratch/luxmed-cutover/spec.md). Map: [`.scratch/luxmed-cutover/map.md`](.scratch/luxmed-cutover/map.md).

Typy cutover spec (locked): [`.scratch/typy-cutover/spec.md`](.scratch/typy-cutover/spec.md). Map: [`.scratch/typy-cutover/map.md`](.scratch/typy-cutover/map.md).

Logistic and translator cutover spec (locked): [`.scratch/logistic-translator-cutover/spec.md`](.scratch/logistic-translator-cutover/spec.md). Map: [`.scratch/logistic-translator-cutover/map.md`](.scratch/logistic-translator-cutover/map.md). Issue-tracker operations: [`docs/agents/issue-tracker.md`](docs/agents/issue-tracker.md).

## Language

Terms: [`GLOSSARY.md`](GLOSSARY.md). Standing architecture: [`docs/adr/`](docs/adr/).

## Consumers

flights, typy, luxmed, logistic/php, translator. Flights, luxmed, and typy have cut over. Next is logistic and translator implementation ([`.scratch/logistic-translator-cutover/spec.md`](.scratch/logistic-translator-cutover/spec.md)).
