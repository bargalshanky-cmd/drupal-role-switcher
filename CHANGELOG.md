# Changelog

All notable changes to this project will be documented in this file.

## [1.0.2] - 2026-12-27

### Added
- Admin toolbar item (`#toolbar-item-role_switcher_session`): Devel-style tab and tray with links for each switchable role and "All my original roles".
- Routes `/user/role-switch/set/{role}` and `/user/role-switch/clear` for toolbar switching.
- `ToolbarHandler`, `RoleSwitcherLazyBuilders`, and `RoleSwitchController`.
- Toolbar icon library with Gin-compatible CSS load order (`hook_css_alter`).

### Changed
- Header block is hidden for users with the "access toolbar" permission when the Toolbar module is enabled (toolbar is the primary UI).
- Toolbar module is optional; the admin toolbar item is registered only when Toolbar is enabled.

### Fixed
- Permission checks on the user entity of the current user now respect the switched role. Code that relied on them using all roles of the account gets a different result.
- A switched role no longer affects permission checks on other users, and such checks no longer reset the switch.
- Users are no longer logged out right after login.
- Reading the active role after the response is sent no longer tries to restart the session, which threw a "headers have already been sent" exception (for example during Search API post-request indexing).

## [1.0.1] - 2026-07-15

### Changed
- Roles in the dropdown are now sorted by weight, configurable via Admin → People → Roles (drag-drop order).
- After switching roles, the page now reloads in place (current page) instead of redirecting to the homepage.

### Fixed
- Block plugin ID corrected in `hook_install()` — was `role_switcher_session_block`, now correctly `role_switcher_block` (matching the `@Block` annotation).

## [1.0.0] - 2026-06-30

### Added
- Initial release.
- Session-based role switching for users with multiple custom roles.
- "Acting as" dropdown block auto-placed in header region on install.
- Revert to full role set via "- All my original roles -" option.
- Fresh login always resets to original roles.
- Administrator role lockout prevention.
- Drupal 10 and 11 compatibility.
