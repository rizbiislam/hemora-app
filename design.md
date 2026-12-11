# Hemora — Design System

**Version:** 1.0 · **Product:** Hemora  
**Design goal:** calm coordination, clear trust boundaries, quick mobile use  
**Accessibility target:** WCAG 2.2 AA

## 1. Creative direction

Hemora should feel like a thoughtful community service—not an emergency siren, hospital chart, or generic admin template. The interface uses an organic “living network” motif: orbit lines, small blood-group markers, soft botanical neutrals, and a deep teal anchor. Motion and decoration remain secondary to the request, availability, and approval task.

### Design principles

1. **Calm is useful.** Reserve rose/red for real urgency, errors, or destructive actions; don't turn the whole product red.
2. **Trust is visible.** Show role, review status, data visibility, and why an action is available.
3. **Counts are honest.** Pair count with explicit caveats. “Interval passed” is not “medically eligible” and never promises response.
4. **Color is not the only signal.** Include text and, where useful, a symbol for each status.
5. **Fast on shared hosting.** Server-rendered HTML, CSS-first, system type, no external fonts, animations, or third-party JS.
6. **Private in the interface.** Public screens show totals, while donor identity screens are restricted to approved coordinators/admins.

## 2. Brand identity

- **Name:** Hemora
- **Wordmark:** lowercase name and a rounded-square “H” mark.
- **Signature visual:** small community nodes orbiting one shared centre; reuse as a static decorative motif, not a live availability map.
- **Voice:** clear, grounded, reassuring, never clinical or overpromising.
- **Example product language:** “Donors who opted in and passed the app's date interval.”
- **Avoid:** “guaranteed donor,” “medically eligible,” “safe match,” “instant help,” and unqualified emergency claims.

## 3. Color tokens

The shipped palette uses warm white, soft green, dark teal, and understated amber. Values below align with `public/css/app.css`.

| Token | Hex | Primary use |
|---|---|---|
| `--canvas` | `#F5F7F5` | Main page background |
| `--surface` | `#FFFFFF` | Cards, forms, tables |
| `--surface-soft` | `#EDF3F1` | Secondary panels, conversation backdrop |
| `--ink` | `#1D2B2A` | Main text and headings |
| `--muted` | `#526461` | Supporting text, captions |
| `--brand` | `#0B6E63` | Primary button, brand mark |
| `--brand-dark` | `#07564F` | Links and dark brand text |
| `--navy` | `#183E49` | Secondary trust accent |
| `--line` | `#D7E2DE` | Quiet dividers |
| `--line-strong` | `#9DB5AE` | Form and data boundaries |
| `--mint` | `#E3F4ED` | Positive/approved background |
| `--mint-ink` | `#145A3C` | Positive text |
| `--amber` | `#FFF1D9` | Pending/limited background |
| `--amber-ink` | `#754500` | Pending/limited text |
| `--rose` | `#FDE9E8` | Error/destructive background |
| `--rose-ink` | `#8E2929` | Error/destructive text |
| `--focus` | `#754500` | Keyboard focus indicator on light surfaces |

### Contrast and color-use rules

- WCAG 2.2 AA minimum: 4.5:1 for normal text and 3:1 for large text. Recheck every foreground/background combination after palette changes; do not round a failing value up.
- White text appears only on the primary teal (`#0B6E63`) or dark brand surfaces. Don't put white text on amber or light mint.
- Status labels include words: **Several opted in**, **Limited pool**, **No matches recorded**, **Pending**, **Approved**, **Rejected**, or **Urgent**.
- Rose is not the Hemora brand color. An emergency urgency badge can use rose plus the text “Emergency”; never signal only by a red fill.
- Focus uses a 3 px dark-amber outline on light surfaces. Primary teal buttons use a dual white/teal ring so focus remains visible on both the button and surrounding canvas.
- Current interface colors are a design target; run a contrast checker against actual rendered states before production release.

## 4. Typography

- System stack only: `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif`.
- Base text: 16 px / 1.55 line height. Supporting copy remains comfortably readable; captions are not the only source of instructions.
- Headings use a compact line height and modest negative tracking; avoid ultra-light weights.
- Buttons and labels use a firm medium/bold weight so interactive elements scan clearly.
- Message bodies preserve user-entered line breaks, wrap long text, and render as escaped plain text.

| Level | Size guideline | Usage |
|---|---:|---|
| Display | `clamp(3rem, 6vw, 5rem)` | Landing hero only |
| H1 | `clamp(2rem, 4vw, 3rem)` | Authenticated page title |
| H2 | `1.35–1.8rem` | Panel / section headings |
| H3 | `1.1rem` | Cards / approval entries |
| Body | `1rem` | Primary copy and forms |
| Supporting | `.85–.92rem` | Labels, secondary metadata |
| Eyebrow | `.76rem`, uppercase | Short section context only |

## 5. Layout and responsive behavior

- Main content max width: 1120 px; landing header max width: 1240 px.
- Desktop workspace: sticky white top bar, role-aware horizontal nav, centered content panels.
- Tablet: nav wraps; content uses one main column and a request detail sidebar may move above the conversation.
- Mobile (`≤640px`): one-column content, form rows stack, navigation scrolls horizontally, tables scroll within their own container, buttons remain touchable.
- Page spacing is generous on public and registration flows; coordinator/admin data views use denser tables but keep row padding and labels.
- No fixed bottom actions that obscure content; navigation stays available at the top.

### Spacing and shape

- Base spacing rhythm: 4 px; common steps 8, 12, 16, 20, 24, 32, 48, 64 px.
- Cards: 14 px radius, quiet border, minimal shadow.
- Inputs/buttons: 8–9 px radius.
- Blood group markers: short, high-contrast badges; use text (A+, O−) rather than icon-only codes.
- Avoid decorative gradients behind text; the landing background motif must remain low contrast.

## 6. Component behavior

### Navigation

- Public landing: “How it works” and “Sign in”; prominent “Join the community” CTA.
- Authenticated header: Overview and Requests; Coordinators/Admins additionally see Donors; Admin additionally sees Approvals, Audit, and Export.
- Active role is shown next to the user's name. Never display a hidden/disabled admin control as if a public user could use it.
- Sign out uses a POST form with CSRF protection.

### Availability table

- Semantic table with caption and scoped row/column headers.
- Columns: group, count of opted-in profiles with date interval passed, text status.
- Status changes have both a symbol and words; no hover is required to understand.
- Explain the interval and clinical limitations adjacent to the table.
- Public screens show only aggregate counts; only approved coordinator/admin routes can render donor profiles.
- Avoid “green means safe” language. Counts can be zero or out of date.

### Forms and errors

- Every control has a persistent visible label. Placeholder is optional guidance, never the label.
- Validation errors appear at the top in plain language and should be announced using `role="alert"`.
- Success messages use `role="status"`.
- Required fields are indicated in labels or browser-required state; don't rely on color alone.
- Password guidance is visible before submit. Registration explains that approval is required.
- Emergency request flow tells the user to contact local emergency services/blood bank now; Hemora is not dispatch.
- Keep request forms data-minimized: group, units, urgency, area, needed-by date. No patient name/medical details.

### Request rows and approval cards

- Every request row exposes blood group, area, units, date, urgency, and status—not requester email.
- Admin approval cards show applicant identity and requested role only in the admin space; approve/reject are explicit POST actions.
- Rejection remains visually secondary/destructive with a clear label; future iterations should add reason capture.
- Pending and open requests use text states and have an audit trail.

### Conversations

- Desktop: readable thread under the request context; mobile: same single-column flow without a two-pane squeeze.
- Own/other messages vary by surface, not by color alone; author and timestamp remain visible.
- Plain text only, escaped output; no HTML, attachments, read receipts, or live typing in MVP.
- Access reminder explains that only requester, assigned coordinator, and admin can see the thread.
- No real-time polling; users refresh/revisit the page to see updates.

### Donor directory

- Coordinator/admin only. Explain why profiles appear (approved + opted in) and that date interval is not a clinical decision.
- Search by blood group and area; paginate.
- Show minimum necessary fields. MVP shows name, group, area, last recorded date, interval reminder, and donation-date entry. It does not expose a donor email/phone.
- Record donation dates with staff attribution; a date in the future is rejected.

### Administrator and export

- Approval queue is the primary admin landing action.
- Audit history is a compact, semantic table.
- Export is labelled as a **JSON data export**, not a backup/restore control. Full SQL backup uses phpMyAdmin and must be copied off-host.
- Destructive or sensitive actions should receive a distinct confirmation experience before adding restore, user removal, or bulk actions.

## 7. Accessibility checklist

- Keyboard-only operation: all links/buttons reachable, logical order, visible focus, no trap.
- Screen reader: `lang="en"`, landmark regions, semantic heading hierarchy, table captions/headers, descriptive form labels, useful error announcements.
- Text: WCAG 2.2 AA contrast; don't use color alone; preserve zoom/reflow at 200% without horizontal page scroll.
- Touch: target practical minimum 44×44 CSS px for primary buttons and controls.
- Motion: no autoplay animation; respect `prefers-reduced-motion`.
- Forms: clear instructions, error summary, field-level label, avoid timeouts that erase text.
- Conversation: plain text is escaped and readable at high zoom; timestamps don't replace message context.

## 8. Asset and performance rules

- No remote webfonts, stock photos, icon fonts, CDN JavaScript, or third-party runtime dependencies.
- Static CSS is served from `public/css/app.css`; landing illustration is CSS-only.
- Prefer server rendering and pagination over large client-side bundles.
- Keep donor/request information out of public HTML, page source, and unauthenticated API responses.
- Use local synthetic data for screenshots and design review.

## 9. Reference standards

- [W3C WCAG 2.2 — Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
- [W3C WCAG 2.2 — Focus Visible](https://www.w3.org/WAI/WCAG22/Understanding/focus-visible.html)
- [Laravel 13 Blade templates](https://laravel.com/docs/13.x/blade)
- [Laravel 13 CSRF protection](https://laravel.com/docs/13.x/csrf)
- [ProFreeHost Features](https://profreehost.com/features) — account-level features must still be verified directly.
