# LearnShare — Group 5 Online Learning Material Sharing Platform

## Stack
HTML5, CSS3, JavaScript, PHP 8+, MySQL, Apache/XAMPP.

## Features included
- Register/login/logout (student or instructor accounts); registration uses university ID, department list and confirm password; login with email **or** university ID
- Profile editing (name, email, department, bio, password)
- Upload learning resources (PDF, Word, PowerPoint, TXT, HTML, ZIP; maximum 10 MB)
- New uploads enter `pending` moderation status
- Admin approve/reject and rejection note
- Library (browse, view details, download) is for signed-in members only; it shows approved materials only. Visitors are sent to the login page and returned to the page they wanted after signing in
- Search and filter by department, course and file type
- Departments and courses managed by the admin (`admin_categories.php`) and used in dropdowns
- Users can edit (re-sent for review) and delete their own uploads from the dashboard
- Admin reports: uploads per department, top 10 downloads, downloads in the last 7 days (`admin_reports.php`); download history table
- Download approved materials; download counter
- User dashboard, admin dashboard, admin review queue, and admin user/material management
- Password hashing, PDO prepared statements, session regeneration, CSRF tokens, MIME/file extension validation

## New in version 2
- **Profile photo**: upload/replace/remove on the Profile page (JPG, PNG, WEBP, 2 MB; cropped to a square). Shown in the navbar, dashboard, library cards and material pages, with initials as a fallback.
- **Multiple files + preview**: upload up to 10 files at once (pick again to add more, remove any with ✕). A material can hold up to 20 files. PDF and TXT files can be previewed in the browser (also before uploading); Word/PowerPoint/ZIP are download-only. Several files can be downloaded one by one or as a single ZIP.
- **Ratings and favorites**: rate approved materials 1-5 stars (not your own), add/remove favorites with the heart, and open **Favorites** in the menu to see your saved list.
- **Department dropdown on registration**: filled from the departments the admin manages. If a department is not listed, choose **Other** and type it: the server matches it to an existing department ignoring capital letters and extra spaces (so spellings still do not differ), or adds it as a new department. The same choice is on the Profile page. The admin can rename or delete departments in `admin_categories.php`.
- **Sorting and pagination**: Library sorts by newest, oldest, title, most downloaded, top rated or most favorited, 9 resources per page, and keeps your search/filters when changing page. Admin user/material lists show 10 per page.
- **Charts** (drawn with `js/charts.js`, no internet needed): status, downloads per material (dashboard); status and downloads of the last 14 days (admin dashboard); uploads per department, status, downloads, file types, uploads per month and top 10 downloads (admin reports).

## Setup in XAMPP
1. Copy the `learning_platform` folder to `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP Control Panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`).
4. Import `database.sql` (or paste its SQL in the SQL tab).
   **Not sure which version your database is, or got an error like "Table olms_db.departments doesn't exist"?** Select `olms_db` and import `upgrade_all.sql` once. It upgrades any older database in one step and can be run again safely.
   **Already have the database from version 1 (with data)?** Do NOT re-import `database.sql`. Select `olms_db`, open the Import tab and import `update_v2.sql` **once**; it keeps all users and materials and adds profile photos, multi-file materials, ratings and favorites. (If you still have an even older database, import `update.sql` first.)
   **Already have the old database with data?** Do NOT re-import `database.sql`. Select `olms_db`, open the Import tab and import `update.sql` once instead; it keeps all users and materials and adds the new tables and columns.
5. Confirm the database credentials in `includes/db.php` match your local MySQL settings. XAMPP defaults are often user `root`, blank password.
6. Visit `http://localhost/learning_platform/` (opens `index.html`).
7. Sign in as the default administrator (created by `database.sql`):
   - Email: `admin@learnshare.com`
   - Password: `Admin@12345`
   Change this password before any real use. Other administrators can be created by registering and running:
   `UPDATE users SET role='admin' WHERE email='your-email@example.com';`
8. The Admin link appears in the navigation (dashboard, review queue, and user/material management).

## Important for demo/production
- Use a strong administrator password and never share it.
- This student project is not production-hardened. Add HTTPS, rate limiting, audit logs, server-side malware scanning, and stricter deployment file storage before real institutional use.
- The `uploads/` folder has a `.htaccess` denying PHP execution. Keep Apache configured to honor `.htaccess`.
- If uploads fail, check PHP settings in `php.ini` (XAMPP: Config > PHP): `upload_max_filesize = 10M`, `post_max_size = 64M` (several files are sent together), `max_file_uploads = 20`, then restart Apache. Also check folder write permissions for `uploads/` and `uploads/avatars/`.
- The ZIP download needs the PHP `zip` extension (enabled in XAMPP by default); the profile photo crop uses the `gd` extension (also on by default, photos still work without it).

## Suggested group task split
- Member 1: Frontend pages/style and responsive layout
- Member 2: PHP registration, login, sessions, profile
- Member 3: upload, search, download and MySQL tables
- Member 4: admin moderation, testing, documentation and presentation

## Folder structure
```
learning_platform/
|-- index.html, register.html, login.html     (static pages)
|-- css/style.css
|-- js/main.js
|-- includes/db.php                           (connection, settings, helpers, page layout)
|-- uploads/                                  (uploaded files; protected by .htaccess)
|-- browse.php, material.php, upload.php, download.php
|-- dashboard.php, profile.php
|-- register.php, login.php, logout.php
|-- edit_material.php, api_departments.php
|-- preview.php (PDF/TXT preview), react.php (rating + favorite buttons)
|-- js/charts.js                               (chart drawing)
|-- uploads/avatars/                          (profile photos)
|-- admin_dashboard.php, admin_review.php, admin_manage.php
|-- admin_categories.php, admin_reports.php
|-- database.sql (fresh install), update.sql (old -> v1), update_v2.sql (v1 -> v2)
'-- (end)
```
