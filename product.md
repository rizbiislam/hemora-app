# Hemora — Product and Delivery Specification

**Version:** 1.0 · **Status:** MVP build brief and implementation baseline  
**Product:** Hemora — community blood donation coordination  
**Framework baseline researched:** Laravel 13.x (current official docs checked 11 Dec 2026)  
**Target deployment:** ProFreeHost shared PHP/MySQL hosting, subject to account verification

## 1. Product summary

Hemora helps an approved community connect blood requests with donors who have opted in, while keeping personal contact details out of public views. It gives requesters a transparent status, coordinators a restricted donor directory and private request conversation, and administrators the control to review people and requests.

The distinctive product idea is **date-aware availability with a visible trust boundary**: a profile is not counted merely because it exists. An active donor must opt in, not be marked unavailable for today, and have passed the application's configurable reminder interval since their last recorded donation. The dashboard shows an aggregate count, not a medical decision.

Hemora is coordination software only. It must never claim a donor is medically eligible, recommend a transfusion, promise a donor will respond, or replace a blood bank, clinician, or emergency service.

## 2. Research findings and decisions

| Research finding | Product consequence |
|---|---|
| ProFreeHost publicly lists PHP up to 8.4 and MySQL 8.0 / MariaDB 11.4, as well as Apache, `.htaccess`, phpMyAdmin, cron jobs, 5 GB storage, and a 10 MB maximum file size. [1][2] These are provider-published capabilities, not a guarantee about a particular account. | Use PHP/MySQL, keep runtime dependencies modest, rely on account-specific setup checks, and package for FTP/manual upload as well as a ZIP upload. |
| Laravel 13 requires PHP 8.3+, has a 2026 release, and a published security-fix window through March 2028. [3] | Pin the project to Laravel 13 and require PHP 8.3 or later; do not select an older framework solely to match a local PHP 8.2 installation. |
| Laravel provides versioned migrations with `up` / `down` methods and an Artisan runner. [4] | Use first-party Laravel migrations, not a DLL or an unauthenticated migration URL. Back up, test, then run migrations with `--force` in the deployment workflow. |
| Laravel's web middleware provides CSRF protections; the authentication guidance includes route protection and login throttling. [5][6] | Use session authentication, CSRF-protected forms, active-account middleware, role middleware, and throttled login / signup / setup routes. |
| PHP recommends parameterized PDO statements for values; OWASP recommends strong password length and careful session/auth design. [7][8] | Keep data access in Laravel/Eloquent, use Laravel hashing and session lifecycle, and require long passphrases. Never build raw SQL from request strings. |
| WCAG 2.2 AA sets a 4.5:1 minimum contrast for normal text and 3:1 for large text. [9] | Use readable dark-on-light combinations, visible focus, and text labels/icons in addition to status colors. |

### Hosting caveats to verify before launch

- The provider's public marketing/specification pages do not establish that the account permits SSH, a PHP CLI, arbitrary cron schedules, changing the document root, or long-running requests. Verify these in the actual control panel/support forum.
- Laravel 13 needs PHP 8.3+. The provider advertises versions up to 8.4; choose 8.3+ for this app and confirm the selected runtime has PDO MySQL, OpenSSL, Mbstring, Ctype, Fileinfo, Tokenizer, XML, and Session enabled.
- A 10 MB file upload limit applies to a single file per the public features page. If the project ZIP exceeds it, upload extracted files using FTP or batches. Composer dependencies are bundled for a no-Composer production host.
- Free shared hosting is not an appropriate guarantee for emergency/clinical service availability. Plan a move to managed hosting if the service becomes operationally critical or stores a growing volume of sensitive data.

## 3. Goals, non-goals, and MVP definition

### Goals

1. Make registered donor counts reflect opt-in and recorded-date rules.
2. Keep donor identities unavailable to public users.
3. Give administrators final authority over account activation, coordinator status, and request approval.
4. Give requesters and their assigned coordinator a private, persistent conversation.
5. Make schema change and data-export operations understandable for a shared-hosting operator.
6. Deliver a fast, mobile-usable, accessible, server-rendered interface with no external font or JS dependency.

### MVP included in the ZIP

- Home, registration, login/logout, one-time first-admin setup.
- Public donor/requester, coordinator, and administrator roles.
- Pending-application admin queue; role is assigned from the applicant's restricted requested-role choice.
- Opt-in donor profiles; coordinator/admin-only donor directory and donation-date recording.
- Date-aware availability matrix with aggregate blood-group counts.
- Blood requests with administrator review, open/assigned status, coordinator claim, and a requester/coordinator conversation.
- Simple local donor-count estimate for a request using blood-group compatibility and exact city/area equality. This is informational only and never indicates clinical suitability.
- Administrator audit history and streamed JSON data export. The export excludes password hashes, but is **not** a complete database backup or restore mechanism.
- Laravel migrations and shared-host deployment instructions.
- Responsive Hemora UI using bundled CSS, no remote webfonts, no runtime Node build.

### Not in MVP

SMS/email delivery, password reset, patient medical records, donor photo uploads, live location, automatic donor notifications, WebSockets, camps, remote backup integrations, automatic restore, recipient-specific medical recommendations, ranking/ML, and multi-tenant blood-bank accounts.

## 4. Users and permissions

| Role | Access and responsibility | Boundaries |
|---|---|---|
| **Public — donor/requester** | Applies for an account; after approval may opt in as a donor, view aggregate availability, create and follow their own blood requests, and message the assigned coordinator on an approved request. | Cannot browse donor identities, approve users/requests, claim coordinator work, or access another user's requests/messages. |
| **Coordinator — middle client** | Admin-approved coordination role; reviews open requests, claims one, messages its requester, searches the restricted donor directory, and records donation dates. | Cannot approve accounts/requests, assign roles, export full account data, view audit history, or run migrations. |
| **Administrator — system operator/developer** | Created only through the keyed one-time setup; approves/rejects applications and requests, reviews audit history, and exports data. | No public self-registration as admin. Admin rights belong to a trusted operator; ordinary developers should use staging/test data and not retain production access. |

Roles and status are enforced at route/controller and query levels; hiding a button is never the authorization mechanism. A pending/rejected account cannot sign in.

## 5. Main user journeys

### Donor and coordinator onboarding

1. Applicant submits name, email, password, city/area, requested public/coordinator role, optional blood group, and donor opt-in.
2. Application is stored as pending; no account session is granted.
3. Admin inspects the application and approves or rejects. Approval activates the user with the requested non-admin role.
4. A donor may change their opt-in or availability in a future profile-management release; MVP opt-in is captured at application time and admin support is needed for subsequent changes.

### Request and coordination

1. An active public user enters blood group, units, urgency, city/area, and needed-by date. Patient names and clinical details are not requested.
2. Request enters `pending_review` and is visible only to its requester and admins.
3. Admin approves it to `open`. Coordinators see the minimal request summary and may claim it atomically; only one coordinator can win the claim.
4. Requester and assigned coordinator exchange plain-text messages. Admins can access request records for moderation/operations.
5. Status, donation dates, and follow-up are recorded by staff; no message is delivered by SMS/email in MVP.

### Date-aware availability

`counted` means: `account_status=active`, `role=public`, `donor_opt_in=true`, no last donation date or the configured interval has elapsed, and `unavailable_until` is before today or empty. Default `DONATION_INTERVAL_DAYS=90` is only a configurable software reminder. Confirm real-world rules with the responsible blood bank and configure accordingly; software must not label a person medically eligible.

## 6. Matching and availability principles

- The overview table counts opted-in profiles grouped by recorded blood group; it does not display names to the public.
- A request's local estimate filters for same city/area and an ABO/Rh red-cell compatibility list. Compatibility is a basic educational data filter only; it is not medical advice or a transfusion order.
- No geolocation, distance score, response-rate score, or donor-contact automation is used in MVP.
- Donors can be currently unwilling/unavailable even if the date interval has passed. Coordinator must verify present consent and qualified staff must assess suitability.
- Future improvements should show a concise “why counted” explanation and include a donor-confirmed “available until” signal.

## 7. Data model baseline

| Entity | Important fields / purpose |
|---|---|
| `users` | Identity/login, role, requested role, account status, blood group, city/area, opt-in, last donation date, temporary-unavailability date. Contact details remain protected. |
| `blood_requests` | Requester, optional assigned coordinator, group, units, urgency, city/area, needed-by date, review/open/closed status. |
| `request_messages` | Request thread, sender, plain-text body and timestamp; only requester, assigned coordinator, and admin can read/write. |
| `donation_records` | Donor, staff recorder, donation date, limited note; latest date feeds the availability calculation. |
| `audit_events` | Actor, action, subject, JSON metadata, timestamp; readable only to admin in the UI and not editable through application routes. |
| Laravel `migrations` | Framework ledger identifying applied schema changes. |

Keep data minimization intentional. Do not collect DOB, weight, diagnosis, hospital/patient name, precise home address, or uploaded ID unless a future approved requirement and privacy/legal review justify it.

## 8. Security, privacy, and operations requirements

- HTTPS required in production. Set `APP_DEBUG=false`, keep `.env` and all Laravel code outside the public web root, and set secure/HTTP-only/lax session cookies.
- Passwords use Laravel's hash implementation; minimum 15 characters and a 72-byte cap compatible with bcrypt. Throttle login, registration, and initial setup.
- Laravel CSRF middleware applies to state-changing web forms. Security headers include CSP, anti-framing, and no-sniff; authenticated pages are marked private/no-store. Blade output escapes message/user-provided text; do not render message bodies as HTML.
- Validate all inputs with allowlists for blood groups, roles, urgency, and numeric range. Use Eloquent/query-builder parameter binding.
- Every protected route checks authenticated status and role. Request access is scoped to requester, assigned coordinator, or admin.
- Admin actions are auditable. Limit donor records to opt-in profiles and authorized staff. Keep data exports private, do not email them, and store copies off-host.
- Never put actual keys, passwords, production exports, or personal donor data in the source ZIP or version control.
- Before real deployment, test backup/export, access control, HTTPS, account approval, and host privacy/data-retention policy; commission an independent security review. This MVP is not certified or audited.

## 9. Database migration and backup plan

### Migration

Laravel migration files are the schema version history. Add a new migration for each schema change and preserve rollback intent in `down()`. Before production change: export SQL via phpMyAdmin, test on a recent copy, deploy code and dependencies, run `php artisan migrate --force` once from a secure PHP 8.3+ CLI if the host offers one, then verify tables and core flows. If CLI/SSH is unavailable, test locally/staging and import via phpMyAdmin; do not publish a tokenless “run migrations” endpoint or run destructive schema SQL manually.

### Backup and restore

- In-app export: streams a JSON copy of application records for portability; it excludes password hashes and is not full SQL, schema history, or a tested restoration path.
- Full backup: use phpMyAdmin SQL export before migrations and on an operator-defined schedule. Download it off-host; an archive stored only on the same host is not disaster recovery.
- Restore: use phpMyAdmin import into a protected database after preserving the current state; verify relationships and sign-in afterward. Document who is authorized and how to notify affected people.
- ProFreeHost lists cron jobs publicly, but schedule limits and CLI paths must be checked in the account. No scheduled export is configured by default.

## 10. Design, accessibility, and performance

- Brand: **Hemora**, a warm, calm community service with a “living network” visual motif.
- Server-rendered, progressive enhancement, system fonts, bundled CSS, and no real-time infrastructure.
- WCAG 2.2 AA target: at least 4.5:1 normal-text contrast, visible keyboard focus, form labels, semantic tables, readable error messages, reduced-motion support, and status text/icons in addition to color.
- Keep pages light for mobile/shared hosting. Paginate donor/request/admin lists; avoid polling, background scans, image uploads, Redis, and always-on queue workers.
- See `design.md` for exact tokens and interaction rules.

## 11. Success measures and release gates

| Measure | MVP target / gate |
|---|---|
| Public can retrieve donor names/contact details or another user's request/thread | 0 successful unauthorized cases in access-control tests. |
| Pending registration can sign in or self-assign admin/coordinator | 0; verify rejection and crafted-role inputs. |
| Availability count includes an opted-out, inactive, temporarily unavailable, or too-recent donor | 0 in focused regression tests. |
| Migration rehearsal | Fresh install and rollback rehearsal on a disposable database before production release; production data export captured first. |
| Accessibility | Keyboard-only journey through registration/login/request/conversation; automated contrast checks on shipped color pairs. |
| Restore preparedness | Operator can import a recent off-host SQL backup into a clean database and complete a documented smoke test. |
| User comprehension | In usability test, requester recognizes approval/urgency/clinical-confirmation limits without interpreting count as a guarantee. |

## 12. Delivery roadmap after MVP

1. Profile preference changes with consent history and verified email reset.
2. Request close/cancel lifecycle, coordinator handoff, message notifications, and moderation controls.
3. Donation events/camps after requirements from participating blood banks are known.
4. Encrypted/off-host automated backup with tested restore drills, only after hosting policies and key management are established.
5. Separate staging/production accounts, independent security review, privacy notice/consent process, incident response, and migration rehearsal automation.
6. Reassess hosting before increasing traffic or depending on the service for time-critical coordination.

## 13. Risks

| Risk | Mitigation |
|---|---|
| Users read interval/count as clinical approval | Repeat plain-language disclaimer beside count and request flows; no “medically eligible” label. |
| Public/free host exposes app files or secrets | Keep app outside web root, HTTPS, verify `.env`/`vendor` access from browser, and never rely on `.htaccess` alone where private sibling placement is possible. |
| Admin setup key remains active or leaks | One-time setup is disabled after first admin exists; use high-entropy secret, remove it immediately, and test that setup is closed. |
| Host limits or account capability differ from marketing page | Pre-deployment checklist, staging smoke test, account-specific support confirmation, and move to managed host if required. |
| Export is mistaken for a full backup | Label as JSON data export; require phpMyAdmin SQL export and off-host storage for disaster recovery. |
| Donor consent/contact is stale | Opt-in only, coordinator verifies current willingness; future release should add donor-managed preferences and expiry. |
| Compromised admin exposes donor data | Unique long passphrase, least-privilege admin count, audit review, secure devices, and no shared admin login. |

## 14. Source references

1. [ProFreeHost — product/hosting overview](https://profreehost.com/) (provider-published PHP/MySQL claims; checked 2026-12-11).
2. [ProFreeHost — features and specifications](https://profreehost.com/features) (quota and feature claims; checked 2026-12-11).
3. [Laravel 13 release notes and support policy](https://laravel.com/docs/releases); [Laravel deployment requirements](https://laravel.com/docs/deployment).
4. [Laravel 13 database migrations](https://laravel.com/docs/13.x/migrations).
5. [Laravel 13 authentication](https://laravel.com/docs/13.x/authentication).
6. [Laravel 13 CSRF protection](https://laravel.com/docs/13.x/csrf).
7. [PHP PDO prepared statements](https://www.php.net/manual/en/pdo.prepared-statements.php).
8. [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
9. [W3C WCAG 2.2 — Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html).
