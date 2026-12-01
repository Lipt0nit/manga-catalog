# MangaLib — manga catalog (PHP + MySQL)

A small server-rendered web app for browsing a manga catalog, keeping a personal reading list and reading chapters. Manga data comes from the public [MangaDex API](https://api.mangadex.org/docs/).

> **Honest note:** I built this project with the help of AI tools while learning web development. I am now going through the code to understand every part and rebuilding the front end myself in JavaScript (see "Roadmap").

This is a learning project. It is not affiliated with MangaDex, and all manga content belongs to MangaDex and its rightful owners. Please run it locally only.

## Features

- Sign up and sign in (passwords hashed with `password_hash`)
- Catalog page with cover cards and a "Reading" badge on bookmarked titles
- Manga page with the chapter list (loaded from the MangaDex API, filterable by language)
- Chapter reader with previous/next navigation
- Personal reading list (add and remove bookmarks)
- Admin panel: search MangaDex, pick titles to import, bulk-delete titles from the catalog
- Responsive dark UI built with Bootstrap 5

## Tech stack

PHP (PDO), MySQL, HTML, CSS, Bootstrap 5, a little vanilla JavaScript, MangaDex API

## Screenshots

<!-- Add your screenshots to docs/screenshots/ and uncomment the lines below:
![Catalog](docs/screenshots/catalog.png)
![Manga page](docs/screenshots/manga.png)
![Admin panel](docs/screenshots/admin.png)
-->

## Run locally with XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\manga-catalog`.
3. In that folder, copy `db.example.php` to `db.php` (the default XAMPP values already work).
4. Open `http://localhost/phpmyadmin`, go to the **SQL** tab, paste the contents of `database.sql` and run it. This creates the `manga_db` database and the tables.
5. Open `http://localhost/manga-catalog/login.php` and register a user.
6. To get admin rights, run this in the phpMyAdmin SQL tab (replace `your_login`):

   ```sql
   UPDATE users SET is_admin = 1 WHERE login = 'your_login';
   ```

7. Sign in again, open the **Admin Panel**, search for manga and import some titles.

PHP needs internet access (`allow_url_fopen` is on by default in XAMPP) to talk to the MangaDex API.

## Project structure

| File | Purpose |
| --- | --- |
| `login.php`, `logout.php` | sign in, sign up, sign out |
| `index.php` | catalog |
| `manga.php` | one title and its chapters |
| `cover.php` | serves MangaDex cover images through a local proxy |
| `reader.php` | chapter reader |
| `bookmarks.php` | reading list |
| `admin.php`, `parser.php` | admin panel and MangaDex import |
| `db.example.php`, `database.sql` | database connection template and schema |
| `includes/`, `assets/` | shared header/footer, CSS and JS |

## Known limitations

I know about these issues and would fix them before any real deployment:

- No CSRF protection on forms; "delete the whole catalog" is a plain GET link
- TLS certificate verification is disabled in the MangaDex requests (`verify_peer => false`)
- The "Popular" sort only sorts by id, and the genre filter is not exposed in the UI
- No password rules, no `session_regenerate_id()` after login, no rate limiting
- Error handling is basic (`die()` with a message)

## Roadmap

- [ ] Rebuild the catalog front end in plain JavaScript (`fetch`, search, favorites in `localStorage`)
- [ ] Fix the security issues listed above
- [ ] Learn React and TypeScript and port the UI
