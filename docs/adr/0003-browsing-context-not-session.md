# BrowsingContext is the aggregate, not Session

In Symfony apps, Session reads as HttpFoundation `SessionInterface` or a Chrome tab. The Browsing aggregate is a keyed site identity (cookies, headers, transport), including HTTP-only portals. The aggregate is **BrowsingContext**, identified by **ContextKey**. Session remains only for a real HTTP, cookie-jar, Symfony, or CDP session. This supersedes ADR 0002’s wording that Session is the product feature name.
