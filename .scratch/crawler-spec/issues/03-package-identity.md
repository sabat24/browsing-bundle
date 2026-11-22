# Package identity

Type: grilling
Status: resolved
Blocked by: 02

## Question

What are the Composer vendor and package name, PHP namespace, and license for this Crawler package?

Blocked until [Package hosting options](02-package-hosting-options.md) is resolved, because public vs private hosting changes license and whether the vendor is a public Packagist name. Repo path is already `/home/sabat/projects/symfony/crawler`; product name is Crawler. This unblocks [Flights cutover plan](06-flights-cutover-plan.md) (how flights requires the package).

## Answer

Public MIT on Packagist.org so the five apps need no private registry or Docker Composer tokens. Composer name **`sabat24/browsing-bundle`** (`type: symfony-bundle`). PHP namespace **`sabat24\Browsing\`**; bundle class `BrowsingBundle` in that namespace. Product name **Browsing** (not Crawler, not SiteSession). GitHub under `sabat24` so Packagist can crawl a public HTTPS repo; local path may stay `symfony/crawler` until implementation.

Hosting choice locked here: Packagist.org, not Satis/Bitbucket VCS/Private Packagist.
