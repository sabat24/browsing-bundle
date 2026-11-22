# Browsing

Reusable Symfony bundle (`sabat24/browsing-bundle`) for site browsing: sessions, cookies, transports (HttpClient, HttpBrowser, Chrome), and generic reads from a session. Site parsers stay in consuming apps. PHP namespace: `sabat24\Browsing\`.

This repo is the package home. PHP is specified by the wayfinder map and written after that map is clear.

## Wayfinding

The spec is charted as a wayfinder map. Load [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md) at the start of a map session. Issue-tracker operations: [`docs/agents/issue-tracker.md`](docs/agents/issue-tracker.md).

## Language

Terms: [`GLOSSARY.md`](GLOSSARY.md). Standing architecture: [`docs/adr/`](docs/adr/).

## Consumers

flights, typy, luxmed, logistic/php, translator. First cutover is whole flights (HTTP Crawler plus Airline Chrome capture). Other apps later; their needs still constrain this spec.
