# Granice produktu Browsing v1

2026-12-24 11:43

**Changes**

- Jeden bounded context: `BrowsingContextFactory::open(ContextKey, …)` tworzy `BrowsingContext`; `browse()` to akty (`get`, `post`, `request`), `scrape()` to generyczne odczyty (m.in. `captureNetwork` z wymaganym `keep`).
- Trzy transporty: HttpClient, HttpBrowser, Chrome (`chrome-php/chrome` jako opcjonalna zależność aplikacji; `CHROME_PATH` w env aplikacji).
- Domyślny provider ciasteczek: filesystem pod `var/browsing`; v1 Chrome jest cookieless (bez portu cookie na Chrome).
- Publikacja: `sabat24/browsing-bundle`, namespace `Sabat24\Browsing\`, MIT, bez Flex recipe — rejestracja `BrowsingBundle` w `config/bundles.php` ręcznie.
- Wersjonowanie 0.x bez obietnicy BC; `1.0.0` dopiero gdy flights, typy, luxmed, logistic/php i translator nie mają in-tree browsing.

**Refused**

- W v1 nie ma: named-persistent / long-lived / headful Chrome, synchronizacji cookie Chrome, Chrome POST, portu identity, DOM (click/type/CSS), publicznego wait-for-navigation, clipboard, `saveSession`, `clearAllCookies`, strategii Bot prevention poza konfigurowalnymi liczbami.
- Poza pakietem zostają: parsery i lokatory stron, Messenger i planowanie scrape w aplikacjach, budżety/shuffle/retry, koncepcja User w bundle.