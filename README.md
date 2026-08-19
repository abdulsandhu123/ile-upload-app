# File / Image Upload — PHP + MySQL

A drag-and-drop file/image upload component connected to a PHP backend
that stores files on disk and records metadata in MySQL.

## Features
- Styled drag-and-drop zone (click-to-browse fallback), supports
  **multiple files at once**
- A queue of selected files, each with its own thumbnail/icon preview
  and its **own progress bar** (uploaded sequentially, one request per
  file, so each has real per-file progress)
- Frontend validation: file type + size (5MB max) — bad files are
  skipped with an inline message, good ones still queue up
- Backend validation: re-checks size, real MIME type (via `finfo`, not
  the browser-supplied type), and extension — never trusts the client
- Pluggable storage: **local disk** by default, or **Cloudinary CDN**
  by flipping one config constant (no SDK/Composer required — plain
  cURL multipart upload)
- Saves a row per file in MySQL (`uploaded_files` table)
- Gallery of previously uploaded files, loaded from the database, with
  view/delete actions
- Skeleton loading placeholders while the gallery fetches, staggered
  fade-in animation for gallery items, hover polish throughout

## File structure
```
file-upload-app/
├── index.php          # Main page (drop zone + gallery)
├── upload.php          # Handles the AJAX upload request
├── fetch_files.php     # Returns uploaded files as JSON (for the gallery)
├── delete_file.php     # Deletes a file (disk + DB row)
├── config.php          # DB connection + upload settings
├── schema.sql           # MySQL table definition
├── uploads/             # Where files are physically stored
└── assets/
    ├── style.css
    └── script.js
```

## Setup

1. **Create the database**
   ```bash
   mysql -u root -p < schema.sql
   ```

2. **Configure the connection**
   Edit `config.php` and set your DB credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'file_upload_app');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

3. **Make sure `uploads/` is writable**
   ```bash
   chmod 755 uploads
   ```

4. **Run with PHP's built-in server** (for local testing)
   ```bash
   php -S localhost:8000
   ```
   Then open http://localhost:8000 in your browser.

   Or drop the folder into your XAMPP/MAMP/WAMP `htdocs` and open it
   through Apache — either works, no framework required.

## How it works

1. User drags a file onto the drop zone (or clicks to pick one).
2. `script.js` validates type/size on the frontend and shows a preview.
3. On "Upload File", the file is sent via `FormData` + `XMLHttpRequest`
   to `upload.php`, with progress events driving the progress bar.
4. `upload.php` re-validates the file server-side, moves it into
   `uploads/` with a random filename, and inserts a row into
   `uploaded_files`.
5. The response is used to prepend the new file to the gallery
   immediately, without a page reload.
6. On page load, `fetch_files.php` returns all previously uploaded
   files from MySQL so the gallery persists across visits.

## Switching to Cloudinary storage

1. Create a free account at https://cloudinary.com
2. Go to Settings → Upload → Upload presets → Add upload preset →
   set **Signing Mode** to **Unsigned** → save, note the preset name
3. In `config.php`:
   ```php
   define('STORAGE_DRIVER', 'cloudinary');
   define('CLOUDINARY_CLOUD_NAME', 'your-cloud-name');
   define('CLOUDINARY_UPLOAD_PRESET', 'your-unsigned-preset');
   ```
4. That's it — `upload.php` will now push files to Cloudinary's CDN
   via a plain cURL multipart request and store the returned
   `secure_url` in MySQL instead of a local path. No local `uploads/`
   writes happen in this mode.

## Notes
- Max upload size (5MB) is enforced in both `script.js` and
  `config.php` — keep them in sync if you change it. Also check your
  server's `upload_max_filesize` / `post_max_size` in `php.ini` if you
  raise the limit (needed if you allow multiple large files at once).
- Uploads happen sequentially, not in parallel, specifically so each
  file's progress bar reflects that file alone rather than a blended
  total.
