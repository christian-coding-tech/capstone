# Update log

## 2026-12-22 — InfinityFree deployment package

- Added an upload-ready website bundle, a production schema without demo accounts, and hosting configuration instructions.
- Removed database credentials from application source and disabled local MQTT defaults on non-local hosting.

## 2026-12-22 — ACLC Navigation Android app

- Added a logo-branded Android app and a landing-page download button for the installable APK.

## 2026-12-22 — Separate dashboard 3D shortcut

- Separated the 3D navigation shortcut from the dashboard tab group while keeping the campus explorer in its previous modal format for all account types.

## 2026-12-22 — Workflow tests and operations readiness

- Added automated checks for reservation conflicts, attendance scanner permissions, account-only event posts, and password reset workflows.
- Added a checksum-tracked migration runner, MQTT and proposal-task operations helpers, and backup/restore guidance.
- Configured and verified local Mosquitto listeners and authenticated publishing; removed a publisher CLI option unsupported by Mosquitto 2.1.
- Improved 3D event location focus using mapped room coordinates and clarified when a location is shown only approximately.

## 2026-12-22 — Account recovery and authentication tests

- Added self-service password reset by email with hashed, expiring, single-use links and environment-configured SMTP delivery.
- Upgraded legacy passwords to hashes on successful sign-in and added automated authentication/reset workflow tests.

## 2026-12-22 — Dashboard 3D campus events

- Added an in-dashboard campus model and approved-event browser. Selecting an event focuses the 3D view on its room or mapped facility, with smooth modal, event-list, and location-selection animations that respect reduced-motion preferences.

## 2026-12-22 — Account-only event posts

- Added generated event-post links for approved events. Active campus accounts can open event details, while visitors only see the public calendar listing.

## 2026-12-22 — Mobile dashboard sidebar

- Kept expanded dashboard navigation in a vertical sidebar beside tab content on mobile, with wrapped labels and independent sidebar scrolling.

## 2026-12-22 — Collapsible dashboard navigation

- Added a minimize control across student, teacher, and admin dashboards. Both desktop and mobile retain an icon-only side rail when minimized.

## 2026-12-22 — Cleaner dashboard navigation

- Expanded student, teacher, and admin dashboards to use the available screen width, with sidebar navigation on desktop and a touch-friendly menu on mobile.

## 2026-12-22 — Clearer sign-in access

- Added a clearly labeled Log in button and adjusted its header position for easier access on desktop and mobile.

## 2026-10-18 — Professional visual refresh

- Applied a consistent campus-blue visual language, refined dashboard and navigation surfaces, clearer focus states, and more balanced spacing across public and signed-in pages.
- Added smoother hover, focus, card, and control transitions with reduced-motion support and touch-device adjustments. The dashboard update announcement now highlights this refresh.

## 2026-10-18 — Portal experience

- Added subtle animations and responsive transitions across dashboard navigation, cards, and controls, with support for reduced-motion preferences.
- Added a polished update announcement that appears the first time a user opens a dashboard after this release and remembers when it is dismissed.

## 2026-10-18

- Improved teacher and student dashboard navigation on mobile with horizontally scrollable status tabs, clearer touch targets, and a more compact layout for dashboard actions and filters.
- Moved the student's personal ID QR code into a dedicated dialog opened by a QR icon button. The dialog can be dismissed with its close button, by tapping outside, or with Escape.
- Improved mobile QR attendance scanning with a viewport-sized scan region, rear-camera fallback selection, and a camera/photo fallback when live camera access is unavailable.
