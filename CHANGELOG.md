<!-- Copyright © 2016-2026 Localzet Group. All rights reserved. -->

# Changelog

## Unreleased

- Declare the Console configuration key nullable explicitly to avoid PHP 8.4+ deprecations under strict error handlers.

- Register Symfony Console's hidden-options switch when the installed version supports it, keeping help compatible with Symfony Console 8.1 and 8.2.
