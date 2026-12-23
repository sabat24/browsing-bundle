# 13: OpenOptions in flights, luxmed, and typy

**What to build:** The three apps already on Browsing compile against `open(ContextKey, ?OpenOptions)`. Flights Airline capture stays ephemeral Chrome. Luxmed `PortalSession` stays the portal wrapper. Typy HTML fetch still omits the second argument. No app-owned options wrapper types. No dual `open`.

**Blocked by:** 12 OpenOptions on Browsing

**Status:** resolved

- [x] Flights three `open` sites pass `new OpenOptions(transport: Transport::Chrome)` with lifecycle omitted; `captureNetwork` behaviour unchanged (stories 9, 27)
- [x] Luxmed `PortalSession` passes cookies, headers, and base URL on `OpenOptions`; `PortalCredentialsVerifier` passes headers only (stories 10–11)
- [x] Typy `DataProviderPageFetcher` omits the second `open` argument; Ninja and Core JS put `Transport::HttpClient` and `NullCookieProvider` on `OpenOptions` (stories 12–13)
- [x] Factory test doubles in all three apps rewrite `open`; no `*OpenOptions` types in the apps (stories 14–16)
- [x] Stay on `^0.1` / 0.1.0 (story 7)

## Answer

Flights, luxmed, and typy compile against `open(ContextKey, ?OpenOptions)` only. No app-owned `*OpenOptions`. No dual `open`. Still `^0.1` / path `0.1.0`.

- **flights:** `WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, `ProbeTimetableLimitsConsoleCommand` pass `new OpenOptions(transport: Transport::Chrome)` (lifecycle omitted). `captureNetwork` unchanged.
- **luxmed:** `PortalSession` stays the wrapper; cookies, headers, and base URL on `OpenOptions`. `PortalCredentialsVerifier` is headers-only.
- **typy:** `DataProviderPageFetcher` still omits the second argument. Ninja and Core JS put `Transport::HttpClient` and `NullCookieProvider` on `OpenOptions`. Factory stubs rewritten.

Tests (Docker, one stack at a time): flights 24 OK; luxmed 63 OK; typy 1079 OK.
