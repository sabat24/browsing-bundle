# 12: Bot prevention and bundle config

**What to build:** A consuming app can space and humanize a Session with numbers on the bundle (delay before each request, cooldown after Chrome close, post-navigation scroll on Chrome), defaulting to no delay. Extension defaults are enough to boot; YAML overrides them when the app wants production pacing, cookie dir, HTTP timeouts, or `CHROME_PATH`.

**Blocked by:** 09 HttpBrowser GET Session, 11 Chrome network-body capture

**Status:** ready-for-agent

- [ ] Bot prevention delay min/max is configurable; default 0 means a request is not slowed; when min/max are set, a random delay runs before each request
- [ ] After Chrome close there is a configurable cooldown; Chrome navigation performs a post-navigation scroll — both are bundle policy, not a strategy port
- [ ] Default HTTP UA/Accept, timeout, max redirects, and verify_peer apply as Session behavior; Chrome binary, flags, headless, and stealth flags apply as Chrome transport defaults
- [ ] Apps can override those defaults in YAML; apps that do not add YAML still boot (cookie dir, Bot prevention 0, HTTP timeouts, `CHROME_PATH` from the environment)
- [ ] Messenger-style daily budget, shuffle, retry backoff, and DelayStamp are not Bot prevention and are not added to the bundle
- [ ] Tests stay on `SessionFactory`: default 0 is observable (no forced sleep); configured delay/cooldown/scroll are observable without asserting internal flag lists
