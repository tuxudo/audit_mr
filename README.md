Audit_MR Module
==============

Unofficial module. Login, logout, failed login, and unauthorized attempts are written from core auth code. The Login Audit page is in the Admin menu and opens only for the `admin` role.

Events are kept for 365 days. The client address is `REMOTE_ADDR` when that address is public. When the peer is a private or loopback address, the address stored is the right-most valid address in `X-Forwarded-For`.


File Modifications
---

This repo already contains these hooks. On another MunkiReport install, apply the same calls. Do not also record "Login Failed" in `Auth.php`; `AuthHandler` records each failure once.

* **`app/controllers/Auth.php`**

	Add `\Audit_mr_model` to the `use` line.

	`logout()` records the event only when a session exists, and a database error must not skip `session_destroy()`:

	```
	if (! $this->authorized()) {
	    redirect('auth/login');
	}

	try {
	    $audit = new Audit_mr_model;
	    $audit->add_audit("Logout");
	} catch (\Throwable $e) {
	    error_log('audit_mr: ' . $e->getMessage());
	}
	```

* **`app/lib/munkireport/AuthHandler.php`**

	Add `\Audit_mr_model` to the `use` line.

	After `session_regenerate_id()` on success, call `recordAudit('Login')`.

	On status `failed`, call `recordAudit('Login Failed', $login)` and return.
	On status `unauthorized`, call `recordAudit('Unauthorized', $login)`, then the existing `error()`.

	If every mechanism returns false without one of those statuses (unknown user), and no alert was raised, call `recordAudit('Login Failed', $login)` once after the loop. Skip that when login or password is empty.

	`recordAudit()` catches `\Throwable` so a database error cannot block sign-in.

* **`app/lib/munkireport/AuthSaml.php`**

	SAML does not go through `AuthHandler::login()`. In `acs()`:

	- Not authenticated: `add_audit_user('Login Failed', name id)`
	- Authorized: `add_audit('Login')` after `setSessionProps()`
	- Not allowed: `add_audit_user('Unauthorized', mapped user)` before the redirect

	Catch `\Throwable` around those calls.


Table Schema
---
* username - (string) - Username of user doing action
* ip_address - (text) - IP address of action
* user_agent - (text) - User agent of user
* timestamp - (big int) - Timestamp of when action happened. Indexed.
* action - (string) - What action happened
* role - (string) - User's MunkiReport role
