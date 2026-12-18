# Changelog

## 1.0.1 - 2026-12-18
- Fix: after you change Active Sessions Page > Enabled, the System > Permissions > Active Sessions menu item now shows or hides on the next page load. Before, Magento kept the cached admin menu until someone flushed the cache.

## 1.0.0 - 2026-12-22
- First release.
- Admin page System > Permissions > Active Sessions over Magento's own `admin_user_session` table: admin user, IP address, sign-in time, last activity and status, 50 rows per page, filters for active, ended or all sessions and for username.
- Your own session is marked "This is you". Users with active sessions from more than one IP address are flagged "Several IPs".
- End one session, end all sessions of one admin user, or end all sessions except your own. Each action asks for confirmation, needs a form key and has its own admin role resource.
- CLI: `bin/magento mconnect:admin-sessions:list [--all]` and `bin/magento mconnect:admin-sessions:end --id=N | --user=USERNAME | --all`.
- Optional email (off by default) when an admin signs in while the same admin user still has an active session from a different IP address.
- Every ended session is logged in `var/log/admin_session_manager.log` with the admin who ended it.
