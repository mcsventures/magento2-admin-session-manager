# Magento 2 Admin Session Manager

Free Magento 2 module from M-Connect Media. It shows every signed in admin session with its IP address, and you can end one session, all sessions of one admin user, or every session except your own, from the admin or from the command line.

- Product page: [mconnectmedia.com/magento-2-admin-session-manager.html](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)
- Background and manual checks: [Magento admin session management](https://www.mconnectmedia.com/blog/magento-admin-session-management/)

## The problem

A developer leaves, a contractor's laptop goes missing, or you think an admin password got out. You want to know who is signed in to the admin right now, and you want to sign them out now, not when their session times out.

Magento already writes every admin session to the `admin_user_session` table (module Magento_Security), with the admin user, IP address and last activity. It also checks that table on every admin click. What it lacks is a screen. The core "Account Activity" page shows only your own sessions, and its link appears only when Admin Account Sharing is on. To sign out another admin you have to disable the user, change the password or edit the table by hand.

## What this module does

- Adds **System > Permissions > Active Sessions**: admin user, name, IP address, sign-in time, last activity and status. 50 rows per page, newest activity first, a filter for Active, Ended or expired, or All, and a username search.
- Status labels follow Magento's own values: Active, Expired, Signed out, Ended by a new login, Ended by an admin.
- Marks your own session "This is you". Flags "Several IPs" when one admin user has active sessions from more than one IP address.
- Shows the current Admin Account Sharing setting and session lifetime at the top of the page.
- **End** one session, **End all for this user**, or **End all sessions except mine**. Each button opens a confirmation dialog and sends a POST request with the admin form key. Your own session is never ended from the page.
- Ending a session sets its row to status 3 (`LOGGED_OUT_MANUALLY`), the same value Magento's "log out all other sessions" uses. On their next click the other admin is sent to the login page with Magento's message "Your current session is terminated by another user of this account."
- Two commands for when you cannot reach the admin:
  - `bin/magento mconnect:admin-sessions:list [--all]`
  - `bin/magento mconnect:admin-sessions:end --id=N | --user=USERNAME | --all`
- Optional email, off by default: when an admin signs in while the same admin user still has an active session from a different IP address.
- Every action is written to `var/log/admin_session_manager.log` with the admin who did it (or `cli`). Ending several sessions at once writes one line with the number of sessions, not a line for each.

<!-- mcm-screenshots:start -->
## Video guide

[![Admin Session Manager for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Admin Session Manager for Magento 2: Every signed-in admin in one list](docs/active-sessions.png)
*Every signed-in admin in one list* Each active session shows the admin user, IP address, sign-in time and last activity. Users signed in from more than one IP get a Several IPs badge, and your own session is marked.

![Admin Session Manager for Magento 2: End one session after a confirm](docs/end-session-confirm.png)
*End one session after a confirm* Clicking End asks first and names the session, the user and the IP, so you do not sign out the wrong person.

![Admin Session Manager for Magento 2: Ended and expired sessions stay listed](docs/session-history.png)
*Ended and expired sessions stay listed* The All view keeps past sessions with how they ended, for example Ended by an admin, so you can check later who was signed out and when.

![Admin Session Manager for Magento 2: Three switches](docs/settings.png)
*Three switches* Turn the Active Sessions page and the command line tools on or off, and choose whether to get an email when one admin user signs in from a second IP address.

![Admin Session Manager for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- It is not a login history. It reads Magento's own table, and Magento's daily cron `security_clean_admin_expired_sessions` deletes rows that have been idle for 24 hours. For 90 days of login history, use our free Admin Login Alert module (listed below).
- It does not end REST or GraphQL admin tokens. Those do not use admin sessions. Magento revokes an admin user's tokens when that user is set to Inactive or deleted.
- It does not disable admin users, change passwords or block IP addresses. After ending a session that should not exist, change that admin's password, or the person can sign in again.
- It cannot show the browser. Magento does not store it for admin sessions.
- An ended admin is signed out on their next request. A request that is already running finishes.
- On Magento 2.4.8 and older the IP column holds 15 characters, so IPv6 addresses are cut. Magento 2.4.9 widened it to 45.
- `mconnect:admin-sessions:end --all` from the command line ends every session, including yours, because a command line run has no admin session to keep.
- Nothing is sent to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Admin Session Manager. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Active Sessions Page: Enabled | `mconnect_admin_session_manager/general/enabled` | `1` |
| Command Line: Enabled | `mconnect_admin_session_manager/cli/enabled` | `1` |
| Two IP Addresses Alert: Enabled | `mconnect_admin_session_manager/concurrent_alert/enabled` | `0` |
| Send Alerts To (comma separated) | `mconnect_admin_session_manager/concurrent_alert/recipients` | empty, uses the General Contact email (`trans_email/ident_general/email`) |
| Email Sender | `mconnect_admin_session_manager/concurrent_alert/sender` | `general` |

With the page switched off, the menu item is hidden and the end actions refuse to run. With the command line switched off, both commands print a message and exit with code 1. With the alert switched off, nothing runs at admin login.

Two admin role resources sit under System > Permissions: **Active Sessions** (see the page) and **End Admin Sessions** (use the buttons). Give the second one only to the people who should be able to sign others out.

The session lifetime comes from Magento: Stores > Configuration > Advanced > Admin > Security > Admin Session Lifetime (seconds), path `admin/security/session_lifetime`. Admin Account Sharing is in the same group (`admin/security/admin_account_sharing`).

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Security`, `Magento_Backend`, `Magento_User`, `Magento_Email`, `Magento_Config`, `Magento_Store` |

The module adds no database tables and no cron jobs.

## Install with Composer

```bash
composer config repositories.magento2-admin-session-manager vcs https://github.com/mcsventures/magento2-admin-session-manager
composer require mconnect/module-admin-session-manager:^1.0
bin/magento module:enable Mconnect_AdminSessionManager
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/AdminSessionManager`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module is on and list the sessions:

```bash
bin/magento module:status Mconnect_AdminSessionManager
bin/magento mconnect:admin-sessions:list
```

2. Sign in to the admin in two different browsers with two different admin users. Open **System > Permissions > Active Sessions** in the first one. Both sessions are listed and yours shows "This is you".

3. Click **End** on the other session and confirm. In the second browser, click any menu item. You land on the login page with the message "Your current session is terminated by another user of this account."

4. Check the database and the log:

```bash
mysql -e "SELECT s.id, u.username, s.ip, s.status, s.updated_at FROM admin_user_session s JOIN admin_user u ON u.user_id = s.user_id ORDER BY s.id DESC LIMIT 10" your_database
tail -n 5 var/log/admin_session_manager.log
```

The ended row has status `3`. Times in the table are UTC. The admin page shows them in your store time zone.

5. From the command line, end every session of one admin user:

```bash
bin/magento mconnect:admin-sessions:end --user=jane.doe
```

## Uninstall

```bash
bin/magento module:disable Mconnect_AdminSessionManager
composer remove mconnect/module-admin-session-manager
bin/magento setup:upgrade
bin/magento cache:flush
```

The module has no tables of its own, so nothing is left in the database. Sessions it ended stay ended.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-admin-session-manager/issues).

M-Connect Media builds and looks after Magento 2 stores. If you think someone got into your admin, or you want our team to check who can get in, see our [Magento security audit](https://www.mconnectmedia.com/magento-security-audit) and [Magento support services](https://www.mconnectmedia.com/magento-support-services), or [contact us](https://www.mconnectmedia.com/contact).

Need a session rule this module does not have, such as a maximum number of sessions per admin? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can build it.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)
- API Token Audit: [GitHub](https://github.com/mcsventures/magento2-api-token-audit), [product page](https://www.mconnectmedia.com/magento-2-api-token-audit.html)
- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log), [product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
