# DevPath – Student Projects and Training Platform

DevPath is a web learning platform that helps IT students move from theory to practice.
A placement quiz sets the student's level; the student then learns with **video courses**
(free and paid), gets **certificates** that anyone can verify, works on **practical projects**
divided into steps, builds a **public portfolio**, earns **points and badges**, and finds
**internship** opportunities. An **admin** manages all the content and sees statistics.

This repository is the implementation part of the Software Engineering course
(CSCI 2313) running project – Islamic University of Gaza.

**Student:** Aseel Y Shamia – 220231691
**Instructor:** Dr. Abdelkareem Alashqar

## Features (use cases)

| Student | Admin | Visitor / Company |
| --- | --- | --- |
| Register, Log In (5 wrong tries = 10 min block) | Log In | Browse Courses |
| Take Placement Quiz (sets the level) | View Statistics (dashboard) | View Portfolio |
| Edit Profile / Change Password | Manage Courses & YouTube lessons | Verify Certificate |
| Browse Courses (search & filters) | Manage Projects & steps | |
| Enroll in Course (free, or paid with coupon – demo payment) | Manage Internships | |
| Watch Lesson (YouTube video part) & track progress | View students | |
| Get Certificate (unique ID, printable) | | |
| Choose Project, Track Progress (roadmap steps) + GitHub link | | |
| View Internships (filters) | | |
| Public Portfolio, points & badges | | |

## Technologies

- PHP 8 (plain PHP, **no framework**)
- SQLite database (created automatically on the first run, old databases are upgraded automatically)
- HTML and CSS (responsive, mobile menu)
- YouTube embedded videos for the lessons

## Project structure

```
devpath/
├── index.php        # entry point: opens the right page (?page=...)
├── boundary/        # Boundary classes – the pages (20)
├── control/         # Control (Manager) classes – the use case logic (8)
├── entity/          # Entity classes – the data (11)
├── data/Database.php# database connection, tables, sample data
└── assets/style.css
```

## How to run

1. Install PHP 8 (or XAMPP, which includes PHP).
2. Open a terminal in the `devpath` folder and run:

   ```
   php -S localhost:8000
   ```

3. Open `http://localhost:8000` in the browser.

### Demo accounts and codes

- **Admin:** `admin@devpath.local` / `Admin@2026`
- **Students:** create one from the Register page.
- **Coupons:** `DEVPATH50` (50% off), `IUG100` (free).
- Payments are in **demo mode** – no real money is taken.

### Notes

- Sample courses use free videos published by **freeCodeCamp.org** on YouTube (credited on every lesson).
  The admin can add or replace lessons with any YouTube link.
- Sample internships are demo data marked "(sample)"; the admin replaces them with real opportunities.
