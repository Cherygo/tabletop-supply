# Automatic gallery ordering

User chose automatic ordering: remove the position field and append new uploads
while keeping the existing main image. The form uses native Filament controls
and helper text; editing preserves position. Creation locks the product before
reading its last slot and creating the next image. No schema change is needed.

The PostgreSQL suite passed 168 tests / 1668 assertions. Gallery coverage includes
first image at zero, append after gaps, product-scoped positions, sequential
uploads, rejected client positions, edit preservation and retained source images.
A separate real-worker check covers email preparation failure and reviewed retry.
Fresh-cache Pint passed. No frontend source or dependency changes were made.

Native T3 captures desktop.png (1280×800) and mobile.png (390×844 DPR2) were opened
and show the complete empty create form. The numeric position field is absent,
automatic-order helper text is visible, and there is no horizontal page overflow.
The one detector scan returned no findings. Existing Filament identity is retained.
No test uploads or simulated mail errors were introduced in the development data;
tests use the dedicated PostgreSQL test database and fake/array mail.
