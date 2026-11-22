# Flights cutover plan

Type: grilling
Status: open
Blocked by: 03, 04, 05

## Question

How does flights adopt this package in one cutover: Composer require (path vs hosted), what is deleted or wrapped (`src/Crawler`, `ChromeBrowserSession`), and what stays in flights (`WizzairTimetableResponseParser`, Search planner, Messenger, alerts)?

Blocked by [Package identity](03-package-identity.md), [v1 capability set](04-v1-capability-set.md), and [Public API façades](05-public-api-facades.md). The answer is the adoption plan the spec needs, not the cutover itself.
