# ACLC Fatima Campus Portal

The ACLC Fatima Campus Portal is a PHP and MySQL/MariaDB web application for campus navigation, reservations, schedules, feedback, and user management.

## System Description

The system provides these main features:

- Campus navigation with suggested assistant prompts, local answers for campus facilities and approved events, and a guided route planner.
- Campus map previews, route markers, landmark selection, zooming, panning, and facility previews.
- Teacher and student directory lookups use active database accounts and are available only to signed-in teachers and administrators.
- Interactive 3D campus navigation with clickable campus/room waypoints, room model switching, zoom, and 360-degree drag-to-orbit controls.
- Student and teacher reservation workflows.
- Student room-reservation proposals routed to a selected teacher, with required reasons for rejection, daily 1 PM reminders, and automatic administrator escalation after 3 days.
- Course-targeted campus events, student event history, personal student QR codes, event QR attendance, and host attendance tracking.
- Event hosts can authorize additional active teachers or student representatives to scan attendance QR codes.
- Teacher schedules and venue availability.
- Student, teacher, and administrator accounts.
- Administrator tools for reservations, users, feedback, and notification badges.
- Feedback submission through the landing page.
- Optional Gemini API integration for open-ended navigation questions; common campus questions work without internet access.

## Technology Stack

- PHP 8.2 or newer
- MySQL or MariaDB
- HTML, CSS, and JavaScript
- XAMPP Apache and MySQL
- Three.js and GLTFLoader for the 3D campus model
- Gemini API for the navigation assistant

## Project Structure

```text
index.php              Landing page, campus navigation, events calendar, and 3D campus model
login.php              Sign-in page with campus preview and navigation assistant
student.php            Student dashboard
teacher.php            Teacher dashboard
admin.php              Administrator dashboard
auth/                  Request handlers and API endpoints
db/                    Database connection
css/                   Page stylesheets
js/                    Page JavaScript
img/                   Images and campus media
ACLC3.glb              3D campus model
3D/Air_Conditioned_Room.glb  Air-conditioned room waypoint model
aclc_campus.sql        Database schema with retained account and venue records
```

## Local Setup

1. Install XAMPP with Apache, PHP, and MySQL/MariaDB.
2. Copy or clone this project into `C:\xampp\htdocs\capstone`.
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Create a database named `aclc_campus`.
6. Import `aclc_campus.sql` into that database.
7. Local requests to `localhost` use the XAMPP defaults (`127.0.0.1`, database `aclc_campus`, user `root`, and a blank password). If your local MySQL settings differ, configure the `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and optional `DB_PORT` environment variables for Apache/PHP.
8. Optionally add the Gemini API key to the project configuration used by `auth/nav_chatbot_handler.php`. Campus facility and event answers use the local database and do not require the Gemini key or internet access.
9. Open the application at `http://localhost/capstone/`.

## Android app

The landing page includes a download button for [ACLC-Navigation.apk](downloads/ACLC-Navigation.apk). The app opens `https://3Dcampus.infinityfree.me/` directly in a full-screen WebView, so its layout and database-backed features come from the same website as a browser. Users do not need to enter a website URL. The Android app is installed locally, but its website and database remain hosted online; the app does not connect directly to MySQL or store database credentials.

The app checks `app_update.php` at launch and every six hours while open. The endpoint reads the latest active release from the website database. When its version is newer, the app displays a download prompt; Android then asks the user to confirm installation. The app never contains database credentials.

To publish an app update, increment `versionCode` and `versionName` in `android/app/build.gradle`, build and sign the APK with the same signing key as the previously installed app, upload it to `downloads/ACLC-Navigation.apk`, and add the new version to `app_releases` as described in [INFINITYFREE-UPLOAD.md](INFINITYFREE-UPLOAD.md). The checked-in APK is a debug-signed build for installation and testing. To rebuild it, open `android` in Android Studio or run `gradlew.bat assembleDebug` from that folder with JDK 17 and Android SDK Platform 35 installed; copy `android/app/build/outputs/apk/debug/app-debug.apk` to `downloads/ACLC-Navigation.apk`. Production distribution should use an organization-managed release signing key.

## InfinityFree deployment

The hosting package and setup instructions are in [INFINITYFREE-UPLOAD.md](INFINITYFREE-UPLOAD.md). The package uses the production-only schema `db/infinityfree-schema.sql`, which omits the development sample accounts and schedules; do not import the local demo data in `aclc_campus.sql` into a public site. Create the first administrator yourself with a password hash.

Database settings belong in an ignored `config.php`, copied from [config.php.example](config.php.example); do not commit real hosting credentials. A database password was removed from the connection source, so rotate it in the hosting control panel before deployment.

The application uses Philippine time (`Asia/Manila`, UTC+08:00) for PHP date handling, MySQL sessions, event checks, calendars, and displayed timestamps, regardless of the hosting server or device timezone.

### Event attendance feature

- Existing databases imported from an older starter dump may run `db/clean_seed_activity_migration.sql` once to remove only the exact sample feedback, reservation, and admin-state rows. It never deletes user accounts or venue records. Fresh imports already omit sample activity.
- Existing databases should run `db/facility_schedule_migration.sql` once to add editable facility schedules, required-reason change history, CSV imports, and admin-managed event calendar links. Fresh imports from `aclc_campus.sql` include these tables and a Room 101 demonstration schedule. Schedule CSV files use `facility,title,day,start_time,end_time` columns with optional `details`.
- On an existing database, run `db/event_attendance_migration.sql` once before using the event features, followed by `db/event_qr_authorization_migration.sql` to add personal QR codes, student identity fields, and event scanner authorizations. A fresh database imported from `aclc_campus.sql` already has these tables; do not run either migration on top of that schema.
- On a database where event attendance is already installed, run `db/event_checkin_checkout_migration.sql` once to add event check-out timestamps and late-arrival reasons. Fresh imports and new installs already include these fields.
- If `db/event_attendance_migration.sql` was already run before department notifications were added, run `db/department_notifications_migration.sql` once. Do not run it after importing the updated SQL dump.
- Admins should populate student `course`, `section`, `adviser`, ID photo, and all-account `department` fields (or include the available fields in student CSV files). Reservations can target all students, one course, or a department.
- Student accounts receive a personal QR code when created. The QR itself contains only a private random token; scanning it for an approved event returns the student's full name, USN, section, program, adviser, ID photo, and the event validity period.
- Personal ID and event-pass QR codes are generated as 1024×1024 PNGs for clear screen scanning. Existing smaller personal QR images are upgraded automatically when a student dashboard loads.
- Scanners record check-in and check-out with timestamps. Arrivals after the scheduled start require a reason; check-outs do not. Students can check in from 30 minutes before the event through its end, and checked-in students can check out after the event as well. Event History and the host roster show late arrivals and early departures.
- Only the event's submitting teacher, an additional authorized active teacher, or an authorized student representative can scan QR codes. Hosts manage additional scanners on their event card. Camera scanning requires HTTPS (or localhost) and camera permission.
- Authenticated student, teacher/staff, and admin dashboards display an account notification bell for event invitations and proposal workflow updates; visitors do not receive account notifications.
- On existing databases, run `db/student_proposals_migration.sql` once before deploying student proposal workflows. Fresh imports from `aclc_campus.sql` already include the proposal and notification tables.
- Schedule `C:\xampp\htdocs\capstone\ops\run-student-proposals.ps1` every 5 minutes with the PHP/MySQL server time zone set to Asia/Manila. The wrapper sets `HTTP_HOST=localhost` and runs the CLI-only processor. It issues at most one reminder per proposal per day at or after 1 PM and escalates proposals once their 3-day review deadline passes.
- In Windows Task Scheduler, create a daily task that repeats every 5 minutes indefinitely. Set the action to `powershell.exe` with arguments `-NoProfile -ExecutionPolicy Bypass -File "C:\xampp\htdocs\capstone\ops\run-student-proposals.ps1"`. Confirm Task Scheduler reports a successful last run and check the PHP/Apache error log if the task exits unsuccessfully.
- Event hosts and their authorized scanners can review attendance rosters from the event card. Admins can review rosters from Events or an approved event on the Schedule calendar but cannot scan attendance.
- QR image generation and camera scanning use browser-loaded QR libraries; camera scanning requires HTTPS (or localhost) and camera permission. Campus assistant chatbots use local venue and reservation data when the optional Gemini API key is not configured.
- A dedicated loading indicator appears only while signing in or out; regular page navigation does not show a system-wide blocking loader.

### Mosquitto reservation updates

Reservation and proposal changes publish a generic MQTT signal. Connected dashboards use it to reload the current schedule, reservation list, and account notifications, and show an in-page notice. The message contains no reservation or user details. Student proposal lists and teacher/admin proposal badges also poll quietly every five seconds, so proposal updates still appear if MQTT publishing is unavailable; this fetches data in the background without reloading the page.

1. Install Mosquitto 2.x on the XAMPP computer. PHP must be allowed to run `proc_open`, and `mosquitto_pub` must be installed.
2. Use [ops/mosquitto.conf.example](./ops/mosquitto.conf.example) and [ops/mosquitto.acl.example](./ops/mosquitto.acl.example) as templates. Replace paths for your installation, create the password file using the next step, and never put broker credentials in these templates.
3. Create `C:\ProgramData\mosquitto` if it does not exist. Create a dedicated publisher account and password file from an elevated terminal (run `mosquitto_passwd.exe` from its install folder or use its full path):

   ```text
   mosquitto_passwd -c C:\ProgramData\mosquitto\passwords campus-publisher
   ```

   Enter the password when prompted; do not put it in this repository.
4. Create `C:\ProgramData\mosquitto\aclfile` from the ACL example. The example grants anonymous browser clients read access only to the update topic and gives the publisher account write access:

   ```text
   topic read campus/reservations/changed
   user campus-publisher
   topic write campus/reservations/changed
   ```

   Anonymous browser clients can only read the update topic; the publisher account can only write to it.
5. Add the listener settings from the Mosquitto configuration example (update file paths if Mosquitto is installed elsewhere):

   ```text
   per_listener_settings true
   listener 1883 127.0.0.1
   protocol mqtt
   listener_allow_anonymous false
   password_file C:\ProgramData\mosquitto\passwords
   acl_file C:\ProgramData\mosquitto\aclfile

   listener 9001 0.0.0.0
   protocol websockets
   listener_allow_anonymous true
   acl_file C:\ProgramData\mosquitto\aclfile
   ```

   Keep port 1883 loopback-only. For a single-computer XAMPP setup, bind the WebSocket listener to `127.0.0.1` as well. For users on other computers, bind port 9001 to the XAMPP computer's LAN interface, allow it only from the campus network in the firewall, and set the WebSocket URL below to the XAMPP computer's LAN address. For an HTTPS website, configure TLS and use `wss://`; do not expose an unencrypted WebSocket listener to the public internet.
6. Set these as Windows system environment variables so the Apache service can read them, then restart Mosquitto and Apache. For the standard local Mosquitto WebSocket listener, `MQTT_WS_URL` defaults to `ws://localhost:9001`; set it explicitly when users connect from other devices or use TLS:

   ```text
   MQTT_WS_URL=ws://localhost:9001
   MQTT_HOST=127.0.0.1
   MQTT_PORT=1883
   MQTT_USERNAME=campus-publisher
   MQTT_PASSWORD=<the password entered above>
   MQTT_PUBLISHER_BIN=C:\Program Files\mosquitto\mosquitto_pub.exe
   MQTT_TOPIC=campus/reservations/changed
   ```

   Keep the password in the machine's environment configuration, never in PHP or JavaScript files. The browser receives only the WebSocket URL and topic; no publish credentials are sent to it. The browser MQTT.js client is loaded from jsDelivr, so clients need access to that CDN. `MQTT_WS_URL` is used by browser subscribers; PHP publishes over the local TCP listener and does not require that variable.

Without these settings, reservation changes still save to the database. Proposal updates continue to appear through their background refresh, while other reservation views require MQTT or a manual reload. Proposal submission and forwarding do not show transport errors; publish failures are recorded in the Apache error log.

To diagnose the local WebSocket listener, run:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File C:\xampp\htdocs\capstone\ops\check-mqtt.ps1
```

The check confirms that the Mosquitto service exists, is running, and has a listener on port 9001. A listener check does not replace testing a browser WebSocket connection. Restrict port 9001 to the campus network; use TLS and `wss://` for HTTPS deployments.

### Tracked database migrations

- The dated SQL files in `db/migrations/` are the tracked forward-migration stream. Add one SQL statement per new file, use a unique timestamped filename, and do not edit a migration after it has been applied; the runner records and verifies SHA-256 checksums.
- Teacher and student dashboards support profile images (JPG, PNG, or WebP, up to 5 MB). Fresh imports include the `users.profile_image` field; existing databases should apply the tracked profile-image migration with the migration runner after recording a verified baseline.
- The older `db/*_migration.sql` files remain manual legacy migrations because their prerequisites overlap and some are data cleanup. Review the matching instructions above and take a backup before applying any legacy file. `clean_seed_activity_migration.sql` is intentionally never run by the migration runner.
- After importing the current schema or completing the required legacy migrations, initialize the ledger and apply tracked migrations:

  ```powershell
  php db\migrate.php baseline
  php db\migrate.php status
  php db\migrate.php apply
  ```

- `baseline` verifies the required current tables and columns before recording the existing schema. The CLI runner defaults to the local XAMPP database; use the `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, and optional `DB_PORT` environment variables to select a different database. Review `status` and ensure a backup exists before `apply`.

### Backup and restore

- Back up both the MySQL database and user-uploaded files (`uploads`, including ID photos and proposal documents). Store backups outside the web root on access-controlled storage; keep an encrypted off-site copy. A practical starting schedule is daily backups with at least 14 daily and 8 weekly restore points, plus a restore test each month.
- Create the backup directory first, then use the XAMPP tools. `-p` prompts for the database password instead of putting it in the command line:

  ```powershell
  New-Item -ItemType Directory -Force C:\xampp\backups\capstone
  & 'C:\xampp\mysql\bin\mysqldump.exe' --single-transaction --routines --triggers --default-character-set=utf8mb4 -u root -p --result-file='C:\xampp\backups\capstone\aclc_campus_20261222.sql' aclc_campus
  robocopy 'C:\xampp\htdocs\capstone\uploads' 'C:\xampp\backups\capstone\uploads_20261222' /E /COPY:DAT /R:2 /W:2
  ```

- Test a restore into a separate empty database before relying on a backup. Create `aclc_campus_restore_test`, then run this from Command Prompt (not a PowerShell prompt) to import the dump into that test database:

  ```text
  "C:\xampp\mysql\bin\mysql.exe" -u root -p aclc_campus_restore_test < "C:\xampp\backups\capstone\aclc_campus_20261222.sql"
  ```

  Restore uploads into a separate test directory and verify the site can read the referenced files.
- For a production restore, put the site in maintenance mode, take a fresh backup of the current database and uploads, restore the database and matching uploads, then run `php db\migrate.php status`. Never restore over the live database until the dump has been tested and the target database name has been checked.

Do not copy SQL statements into a database without reviewing them first. The SQL dump contains retained user accounts and campus venue records; activity tables start empty.

## Configuration and Secrets

Never commit API keys, passwords, or private environment values. Keep local configuration files out of Git, for example:

```gitignore
config.php
imo_config.php
```

If a configuration file is ignored, create it locally after cloning and add the required constants, such as `GEMINI_API_KEY`.

### Password reset email

- Install the application dependencies with `composer install`; PHPMailer is used to deliver reset links.
- Configure these environment variables for the Apache/PHP process. Restart Apache after changing Windows system variables:

  ```text
  APP_BASE_URL=https://your-campus-domain.example/capstone
  SMTP_HOST=your-smtp-host
  SMTP_PORT=587
  SMTP_ENCRYPTION=tls
  SMTP_USERNAME=your-smtp-username
  SMTP_PASSWORD=<stored outside the repository>
  SMTP_FROM_EMAIL=no-reply@your-campus-domain.example
  SMTP_FROM_NAME=ACLC Fatima Campus
  ```

- `APP_BASE_URL` must be HTTPS in production; plain HTTP is accepted only for localhost development. Password reset messages are sent only when the submitted user ID and email match an active account.
- The reset link expires after one hour, is single-use, and is stored in the database only as a SHA-256 token hash. Requests are limited to three per account per hour. New passwords must contain at least 12 characters and no more than 72 bytes. Users without a registered email must contact an administrator.
- The tracked migration runner detects the token index in fresh schema imports and records it in the migration ledger. For existing databases, run the legacy migrations documented above, record the verified baseline, then run `php db\migrate.php apply`.
- Run the automated authentication and password-reset tests with `composer test`. The tests use an isolated in-memory SQLite database and do not touch the live campus database.

## Git Workflow

### Check the current state

```bash
git status
git branch --show-current
git remote -v
```

### Pull the latest changes

Save or commit your local work first, then update your branch:

```bash
git pull --rebase origin main
```

If Git reports conflicts, resolve the marked files, stage the resolutions, and continue:

```bash
git add <resolved-file>
git rebase --continue
```

To cancel the rebase:

```bash
git rebase --abort
```

### Push your changes

```bash
git status
git add .
git commit -m "Describe the change"
git pull --rebase origin main
git push origin main
```

Only use `git add .` after checking `git status` to make sure private files, uploads, logs, and unrelated changes are not included.

### First-time remote setup

If no remote exists yet:

```bash
git remote add origin <repository-url>
git branch -M main
git push -u origin main
```

## Troubleshooting

- **Database connection failed:** confirm MySQL is running, the database exists, and `db/connection.php` matches your credentials.
- **Navigation assistant:** facility, event, and demo-profile prompts use local data. Gemini is optional and is only used for questions that need an open-ended answer.
- **3D model missing:** confirm `3D/ACLC_Tacloban(fixed).glb` is present and Apache serves it. This web-ready export corresponds to `3D/ACLC_Tacloban(fixed).blend`.
- **PHP changes do not appear:** refresh the browser and confirm Apache is serving the current XAMPP directory.
- **Git rejects a push:** pull with `git pull --rebase origin main`, resolve conflicts, then push again.
