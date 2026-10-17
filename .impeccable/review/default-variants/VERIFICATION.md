# Default variant and unavailable-border refinement

User requested the small/default option instead of the placeholder and grey rather
than black borders on sold-out selections. Cards now select the first active
variant in the admin's position/id order (small/standard in the catalogue). Price,
product URL and cart/notification action immediately follow that selection.
Unavailable selection uses the existing muted grey border; the radio stays checked.

Four browser smoke checks passed on Chromium desktop/mobile, including direct
addition of the default seven-piece set without selecting the dropdown first.
Production Vite build and fresh-cache Pint passed. No backend behavior changed.
The single design detector scan had 39 advisory findings and no non-advisory ones.

Captured and opened cards/option at desktop1280×800 and mobile390×844. No page
overflow; the selected sold-out border measured rgb(90,93,88) on both sizes.
The native shared preview captured an unstable page twice, so these four captures
use the project's installed Playwright runtime. Cards focus the homepage products;
mobile option focuses product information below the sticky header. Existing
Studio Supply palette, controls, layout and photography remain unchanged.

The user-configured Mailtrap sandbox was verified separately in development:
restarted server/queue/scheduler/Vite, then used admin Adjust stock to add one
Obsidian Dice Set. One active subscription became one sent delivery, first attempt,
no error, and no pending jobs. Credentials and customer addresses were not recorded.
The user verifies the sandbox inbox. No stock fixture reset or seeded-data reset
was applied to the development database.
