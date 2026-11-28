# Glossary and ADR

Type: grilling
Status: resolved
Blocked by: 01

## Question

Rewrite [GLOSSARY.md](../../../GLOSSARY.md) so **BrowsingContext** is the aggregate and **Session** is `_Avoid_` except where it still means an HTTP / cookie-jar / Symfony session. Add **ContextKey**. Update every glossary sentence that currently says Session when it means the aggregate (Browsing, Base URL, Transport, Chrome lifecycle, façades, Cookie provider, Identity port, Bot prevention).

Write a short ADR (`docs/adr/0003-…`) for why the aggregate is BrowsingContext rather than Session: Symfony `SessionInterface` collision, “not a browser tab”, Session kept only for real session meanings. Point at [0002-package-identity](../../../docs/adr/0002-package-identity.md) (Session was a feature; that name is superseded for the aggregate).

Blocked by [Internal Session vs BrowsingContext](01-internal-session-vs-browsing-context.md) so the ADR / Avoid notes can name which internals keep Session. Glossary stays free of implementation types.

Settled glossary draft for the aggregate (yes on Q10):

**BrowsingContext**: An isolated browsing identity, always opened by a ContextKey: cookies, optional headers, optional base URL, cookie and identity ports, default transport, Bot prevention, Chrome lifecycle. Apps may use a user id as that key; the bundle has no User. BrowsingContext is a feature of Browsing, not the product.
_Avoid_: Session (as the aggregate), SiteSession, User, account, login, client (as the aggregate)

This unblocks [Language spec](03-language-spec.md).

## Answer

Wrote [GLOSSARY.md](../../../GLOSSARY.md): **BrowsingContext** is the aggregate; **ContextKey** identifies it; **Session** is not a glossary term (HTTP / cookie-jar / Symfony / CDP sessions are not this context). Internals from [Internal Session vs BrowsingContext](01-internal-session-vs-browsing-context.md) stay out of the glossary.

Wrote [0003-browsing-context-not-session](../../../docs/adr/0003-browsing-context-not-session.md). ADRs 0001 and 0002 left as history.
