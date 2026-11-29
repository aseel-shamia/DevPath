# DevPath – Student Projects and Training Platform

DevPath is a web platform that helps IT students move from theory to practice.
Students register with their major and skill level, log in, and get project
recommendations that match their level. They can choose projects and follow them.

This repository is the implementation part of the Software Engineering course
(CSCI 2313) running project – Islamic University of Gaza.

**Student:** Aseel Y Shamia – 220231691
**Instructor:** Dr. Abdelkareem Alashqar

## Implemented use cases

1. **Register** – a new student creates an account (name, email, major, skill level, password).
2. **Log In** – the student logs in with email and password.
3. **Choose Project** – the student sees projects recommended for his/her level and chooses one.
4. **Track Progress** – the student opens a chosen project, marks its roadmap steps as done and sees the progress bar; when all steps are done the project becomes *Completed*.

## Technologies

- PHP 8 (plain PHP, **no framework**)
- SQLite database (created automatically on the first run)
- HTML and CSS

## Project structure

```
devpath/
├── index.php            # entry point: opens the right page (?page=...)
├── boundary/            # Interface (Boundary) classes – the pages
│   ├── Page.php
│   ├── RegisterPage.php
│   ├── LoginPage.php
│   ├── ProjectsPage.php
│   └── ProgressPage.php
├── control/             # Control (Manager) classes – the use case logic
│   ├── AccountManager.php
│   ├── ProjectManager.php
│   └── ProgressManager.php
├── entity/              # Entity classes – the data
│   ├── Student.php
│   ├── Project.php
│   ├── ProjectStep.php
│   └── StudentProject.php
├── data/
│   └── Database.php     # database connection + tables + sample projects
└── assets/
    └── style.css
```

## How to run

1. Install PHP 8 (or XAMPP, which includes PHP).
2. Open a terminal in the `devpath` folder and run:

   ```
   php -S localhost:8000
   ```

3. Open `http://localhost:8000` in the browser.
4. Click **Register**, create an account, log in, choose a project, then click it in *My projects* to follow its steps.

The database file `data/devpath.sqlite` is created automatically.
