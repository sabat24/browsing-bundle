# 06: Bundle HTTP test gaps

**What to build:** Through `SessionFactory` and a local fixture, HTTP 5xx is a `Response` with that status, and extra query params merge with and override an existing URL query. Flights behaviour is unchanged. No new public API.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] `browse()->get` of a 5xx fixture path returns `Response` whose status is that 5xx (story 28; 4xx already covered)
- [x] `browse()->get` with query params on a URL that already has a query merges and overrides; the fixture echo or final URL shows the merged query
- [x] Tests go only through `SessionFactory` (boot the bundle, local fixture, never a live site)
- [x] Existing HTTP GET/POST/cookie/4xx coverage still passes; no published helper or version bump

## Answer

Added `SessionFactoryHttpCompletenessTest::testHttp5xxReturnsResponse` and `testBrowseGetMergesQueryWithExistingUrlQueryAndOverridesKeys` on both HttpBrowser and HttpClient against the existing `/status/503` and `/echo-query` fixture routes. No production or version changes. Updated luxmed-cutover spec **Coverage** (stories 35–37 `covered`) and v1 spec coverage rows for stories 19 and 28. `make test`: 60 tests OK.
