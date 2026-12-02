# E-Courses Management System (ECMS)

A college web-technology project: students browse and enrol in courses, track progress,
submit quizzes/assignments and download certificates. Instructors/Admins can add courses.

## Technology stack
| Layer | Technology |
|-------|-----------|
| Front end | HTML, CSS, JavaScript |
| Back end | PHP, MySQL |
| Server & browser | XAMPP server, Google Chrome, Microsoft Edge |

No frameworks or libraries are used.

## Project structure
```
ecms/
├── public/                 <- web root (what the server serves)
│   ├── index.html          <- front end (HTML + CSS + JS)
│   └── api/                <- PHP back end (JSON API)
│       ├── bootstrap.php   <- DB connection, sessions, helpers
│       ├── auth.php        <- register / login / logout / me
│       ├── data.php        <- everything the dashboard needs
│       ├── enroll.php  progress.php  submit.php  follow.php
│       ├── course_add.php  <- Instructor/Admin only
│       └── certificate.php <- printable certificate
├── database.sql            <- MySQL schema + sample data
├── tests/test.php          <- automated backend tests
├── .github/workflows/ci.yml<- runs the tests on every push to GitHub
├── .devcontainer/          <- one-click run in GitHub Codespaces
└── .gitignore
```

## Run locally with XAMPP
1. Copy this folder to `C:\xampp\htdocs\ecms`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` → **Import** → choose `database.sql` → Go.
4. Open `http://localhost/ecms/public/` in Chrome or Edge.

(XAMPP defaults — user `root`, empty password — are already set in `public/api/bootstrap.php`.)

## Demo logins
| Role | Email | Password |
|------|-------|----------|
| Student | student@rvu.edu.in | Student@123 |
| Instructor | instructor@rvu.edu.in | Instructor@123 |
| Admin | admin@rvu.edu.in | Admin@123 |

## Run on GitHub
GitHub Pages only hosts static files, so PHP/MySQL cannot run there. Use either:

1. **GitHub Actions (automatic test run)** – every push starts a MySQL service, imports
   `database.sql`, starts PHP and runs `tests/test.php`. See the **Actions** tab (green tick = backend works).
2. **GitHub Codespaces (live site)** – click **Code → Codespaces → Create codespace**. It installs
   PHP + MySQL automatically and opens the site on port 8000. To restart it later: `bash .devcontainer/start.sh`.

### Push to GitHub
```
git init
git add .
git commit -m "ECMS: HTML/CSS/JS front end + PHP/MySQL back end"
git branch -M main
git remote add origin https://github.com/<your-username>/ecms.git
git push -u origin main
```

## Security notes
Passwords are stored with `password_hash` (bcrypt); all SQL uses prepared statements; sessions are
HTTP-only; POST requests need an AJAX header; login is rate-limited; output is HTML-escaped.
