# 07: Luxmed whole cutover

**What to build:** Luxmed adopts Browsing in one change: `^0.1` from the standing path, in-tree Crawler gone, `PortalSession` on `SessionFactory` with Client `PortalHttpResponse`, transport failure as `PortalFailure` Unreachable. Site parsers, token store, watches, and Messenger stay in luxmed. No wrapper keeps `ScrapedPage` or `CrawlerClient`.

**Blocked by:** 06 Bundle HTTP test gaps

**Status:** resolved

- [x] `composer require sabat24/browsing-bundle:^0.1` with committed path `/opt/browsing-bundle`; no Chrome extra; gitignored Compose volume bind-mounts the Browsing checkout; lock records path dist
- [x] `BrowsingBundle` registered; `browsing.yaml` sets HTTP timeout 30, max redirects 5, `verify_peer: true`; crawler YAML, `CRAWLER_VERIFY_PEER`, and crawler service bindings gone
- [x] In-tree Crawler, fetch CLI, and Crawler tests deleted with no `ScrapedPage` / `CrawlerClient` adapter
- [x] `PortalSession` opens `user-{id}` with custom Cookie provider and mobile headers; `Auth` uses `browse()->post` / `get`; no `saveSession`
- [x] `PortalSession::get` returns `PortalHttpResponse` (`status`, `url`, `content`); `LuxmedApi` and error snapshots take that type; only `PortalSession` and `Auth` import Browsing
- [x] Transport exceptions become `PortalFailure` Unreachable; HTTP 4xx/5xx stay on the DTO
- [x] `UserTokenCookieProvider` implements bundle `CookieProvider`; BrowserKit `Cookie` only for token-store string round-trip; no `HttpBrowser` in app code
- [x] `PortalCredentialsVerifier` opens `verify-{uuid}` with omitted cookies
- [x] Client tests rewritten onto `SessionFactory` stubs and `PortalHttpResponse`; portal-failure docs and luxmed agent notes updated for standing path

## Answer

Luxmed requires `sabat24/browsing-bundle` `^0.1` from `/opt/browsing-bundle` (path dist in lock; no Chrome extra). `BrowsingBundle` + `browsing.yaml` (timeout 30, max redirects 5, `verify_peer: true`) are hand-registered. In-tree `Luxmed\Crawler`, `luxmed:crawler:fetch`, crawler YAML/env/bindings, and `tests/Crawler` are gone.

`PortalSession` opens `user-{id}` with `UserTokenCookieProvider`, mobile headers, and portal base URL. `Auth` uses `browse()->post` / `get`. `PortalSession::get` maps bundle `Response` to Client `PortalHttpResponse`. Transport exceptions become `PortalFailure` Unreachable; HTTP 4xx/5xx stay on the DTO. Login Set-Cookie is buffered on the token Cookie provider and flushed after `saveToken` (persist-after-request runs before the token row exists). `PortalCredentialsVerifier` opens `verify-{uuid}` with omitted cookies.

Client tests: 59 PHPUnit tests OK (`make test` in the `app` container). Spec Coverage updated for the luxmed seam.
