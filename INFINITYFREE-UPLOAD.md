# InfinityFree upload guide

## 1. Create the hosting database

In the InfinityFree control panel, create a MySQL database and note its host, database name, username, and password. Import `database/infinityfree-schema.sql` with phpMyAdmin. This production schema intentionally has no sample campus accounts or demo schedules.

Generate a password hash on your computer with XAMPP:

```cmd
C:\xampp\php\php.exe -r "echo password_hash('CHOOSE_A_STRONG_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
```

In phpMyAdmin, add the first administrator using that hash:

```sql
INSERT INTO users (user_id, password, full_name, role, email, department, status)
VALUES ('ADMIN001', 'PASTE_THE_HASH_HERE', 'Campus Administrator', 'admin',
        'admin@your-campus-domain.example', 'Administration', 'active');
```

Replace the example ID and email with the campus administrator's details.

The production schema includes the `app_releases` table and the initial app version. If you already imported an earlier schema, run `database/migrations/app_releases_migration.sql` from the extracted package once in phpMyAdmin.

## 2. Configure the website

The project-root `config.php` is a private, Git-ignored file prefilled with this account's database host, name, username, and website URL. Enter the database password from InfinityFree in its `DB_PASSWORD` value, save it, and upload that file separately as `htdocs/config.php`. Never upload it to a public repository or share it in chat. The deployment ZIPs intentionally exclude `config.php`; they include `htdocs/config.php.example` as a template. If you do not have the prepared local file, copy the example to `config.php` and fill in all five database settings.

SMTP settings are optional, but password recovery email will remain unavailable until a supported SMTP service is configured.

The `.htaccess` rules protect the configuration file and database helper from direct web requests. Keep those files in place.

Application dates and times use Philippine time (`Asia/Manila`, UTC+08:00). The PHP code and each database connection set this automatically; no InfinityFree server timezone setting is needed.

## 3. Upload the site

The InfinityFree File Manager has a 10 MB limit per uploaded file, so the complete deployment ZIP cannot be uploaded there. Smaller File Manager parts are in `downloads/infinityfree-file-manager/`: upload `FileManager-Upload-Part-01.zip` through `FileManager-Upload-Part-05.zip`, plus `Vendor-PHPMailer-runtime.zip`. Every archive is under 10 MB and contains files with paths relative to `htdocs`. If File Manager offers **Extract** for uploaded ZIP files, upload one part at a time into the website's `htdocs` directory, extract it there, and delete that part ZIP before uploading the next one.

If File Manager does not offer ZIP extraction, follow InfinityFree's recommended method instead: extract `downloads/ACLC-Navigation-InfinityFree.zip` on your computer, open the extracted `htdocs` folder, and upload its contents with FileZilla to the website's `htdocs` directory. Do not select the project/repository root or its `vendor` folder. The project-root `vendor` contains PHPUnit development dependencies and can show around 1,600 unnecessary failed transfers.

Show hidden files and verify that the root, `db`, and `vendor` `.htaccess` files are uploaded. The deployment package contains only the PHPMailer runtime classes in `vendor` (not PHPUnit or other development dependencies). The archive keeps SQL setup files outside `htdocs`; import `database/infinityfree-schema.sql` through phpMyAdmin and do not upload the `database` folder into the public website directory.

If you previously uploaded the project-root or larger `vendor` folder, remove only the remote website's `htdocs/vendor` folder, then extract `Vendor-PHPMailer-runtime.zip` into the website's `htdocs` folder. This archive contains only 8 PHPMailer runtime files—not the old PHPUnit development files. Do not delete the whole website's `htdocs` folder or the `uploads` folder.

InfinityFree limits individual files to 10 MB. All website files, including the 3D models, are below that per-file limit. The complete site still contains many files; FTP is more reliable for transferring them than uploading files one at a time through the File Manager.

If FileZilla reports failed transfers, open its **Failed transfers** tab and requeue them after reconnecting. If transfers fail again, set **Maximum simultaneous transfers** to `1` under **Edit → Settings → Transfers** and retry; use the status text in FileZilla to identify any persistent file-specific issue.

The ACLC Navigation APK is in `htdocs/downloads/ACLC-Navigation.apk`. Its landing-page download button will work after the website files are uploaded.

The Android app opens `https://3Dcampus.infinityfree.me/` directly, using the same responsive web pages and server-side database connection as a browser. It does not ask users to enter a URL or store database credentials. The app checks the same site for releases when it opens and every six hours while it stays open. It reads release information through the public, read-only `app_update.php` endpoint; when a newer version is published, it offers a download and Android asks the user to confirm installing it.

For an existing database, run `database/migrations/app_release_1_2_migration.sql` in phpMyAdmin to publish the version used by this APK. The production schema already includes this version for new databases.

To publish a later app version:

1. Increase `versionCode` and `versionName` in `android/app/build.gradle`. Every release must have a higher version code.
2. Build the APK and sign it with the same signing key used for the installed version. A different signing key will make Android reject an in-place update.
3. Upload the new APK to `htdocs/downloads/ACLC-Navigation.apk`.
4. Add its version to the database in phpMyAdmin, for example:

   ```sql
   INSERT INTO app_releases
     (version_code, version_name, apk_path, release_notes, is_active)
   VALUES
     (3, '1.2', 'downloads/ACLC-Navigation.apk', 'Describe the changes here.', 1)
   ON DUPLICATE KEY UPDATE
     version_name = VALUES(version_name),
     apk_path = VALUES(apk_path),
     release_notes = VALUES(release_notes),
     is_active = VALUES(is_active);
   ```

The app compares this version code to its installed version, so upload the APK and update the database together. Users must accept the Android installation prompt; updates cannot be installed silently.

## Hosting limitations

InfinityFree's free hosting does not provide WebSockets, background processes, or cron jobs. MQTT live updates are disabled automatically on the hosted site; proposal deadline reminders and escalations will not run automatically. The PHP `mail()` function is unavailable, so password recovery requires an external SMTP provider that InfinityFree can reach. The local XAMPP MQTT broker and Windows Task Scheduler configuration are not part of this upload.

References: [InfinityFree upload size limits](https://forum.infinityfree.com/t/how-to-upload-big-files-archives/49305) and [free hosting capabilities](https://forum.infinityfree.com/t/what-can-i-do-with-my-free-hosting-account/49316).
