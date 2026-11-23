# Flex recipe and CI

Type: grilling
Status: resolved
Blocked by:

## Question

What Flex recipe and CI does `sabat24/browsing-bundle` ship for v1?

[Flights cutover plan](06-flights-cutover-plan.md) registers the bundle and YAML by hand; it does not wait on this. Decide recipe contents (bundle class, default config, Chrome extra), recipes vs recipes-contrib vs none, and package CI (PHPUnit, PHPStan, how Chrome extra is tested). Language: [GLOSSARY.md](../../../GLOSSARY.md).

## Answer

No Flex recipe for v1 (`symfony/recipes`, `recipes-contrib`, and a private endpoint are all out). Flex registers `sabat24\Browsing\BrowsingBundle` from `type: symfony-bundle` + PSR-4 (`src/BrowsingBundle.php`). Defaults live on the bundle Extension (cookie dir, Bot prevention 0, HTTP timeouts, `CHROME_PATH`); apps need no `browsing.yaml` unless they override. [Flights cutover plan](06-flights-cutover-plan.md) still writes bundle + YAML by hand.

Chrome is a Composer `suggest` of `chrome-php/chrome`, not a hard `require` and not a second package. Apps that need it `composer require` it (flights, logistic, translator already do). `CHROME_PATH` stays an app env. README documents the extra; Composer prints the suggest after install.

### CI

GitHub Actions on the public repo. PHPUnit, PHPStan level max, PHPCS PSR-12. Rector is local `make rector` only. Matrix: PHP 8.4 and 8.5 × Symfony 8.1; `prefer-lowest` on 8.4.

`chrome-php/chrome` is package `require-dev`. Chrome tests are `@group chrome`, `markTestSkipped` when the library or binary is missing, and never hit a live site — a GHA job launches Chromium against a local fixture. A second GHA job removes `chrome-php/chrome` and runs the non-Chrome suite so HttpClient/HttpBrowser autoload with no Chrome class on the path.
