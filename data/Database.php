<?php
/**
 * Database (Data package)
 * Opens one connection to the SQLite database file and creates
 * the tables and sample projects the first time the app runs.
 * Author: Aseel Y Shamia - 220231691
 */
class Database
{
    private static ?PDO $connection = null;

    /** Returns the shared PDO connection (created only once). */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $file = __DIR__ . '/devpath.sqlite';
            self::$connection = new PDO('sqlite:' . $file);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$connection->exec('PRAGMA foreign_keys = ON');
            self::createTables(self::$connection);
        }
        return self::$connection;
    }

    /** Creates the tables if they do not exist and adds sample projects. */
    private static function createTables(PDO $db): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            major TEXT NOT NULL,
            skill_level TEXT NOT NULL,
            created_at TEXT NOT NULL
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            level TEXT NOT NULL,
            technologies TEXT NOT NULL,
            steps_count INTEGER NOT NULL
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS student_projects (
            student_id INTEGER NOT NULL REFERENCES students(id),
            project_id INTEGER NOT NULL REFERENCES projects(id),
            status TEXT NOT NULL DEFAULT "In Progress",
            chosen_at TEXT NOT NULL,
            PRIMARY KEY (student_id, project_id)
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS project_steps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL REFERENCES projects(id),
            step_order INTEGER NOT NULL,
            title TEXT NOT NULL,
            details TEXT NOT NULL
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS student_steps (
            student_id INTEGER NOT NULL REFERENCES students(id),
            step_id INTEGER NOT NULL REFERENCES project_steps(id),
            done_at TEXT NOT NULL,
            PRIMARY KEY (student_id, step_id)
        )');

        // ---- added in sprint 2: courses, internships, admin, security ----
        self::addColumn($db, 'students', 'bio', "TEXT NOT NULL DEFAULT ''");
        self::addColumn($db, 'students', 'github', "TEXT NOT NULL DEFAULT ''");
        self::addColumn($db, 'students', 'skills', "TEXT NOT NULL DEFAULT ''");
        self::addColumn($db, 'students', 'quiz_score', 'INTEGER');
        self::addColumn($db, 'student_projects', 'github_link', "TEXT NOT NULL DEFAULT ''");
        self::addColumn($db, 'projects', 'category', "TEXT NOT NULL DEFAULT 'Web'");

        $db->exec('CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS courses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            category TEXT NOT NULL,
            level TEXT NOT NULL,
            instructor TEXT NOT NULL,
            price REAL NOT NULL DEFAULT 0,
            published INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS lessons (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            course_id INTEGER NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
            lesson_order INTEGER NOT NULL,
            title TEXT NOT NULL,
            youtube_id TEXT NOT NULL,
            start_sec INTEGER NOT NULL DEFAULT 0,
            end_sec INTEGER NOT NULL DEFAULT 0
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS enrollments (
            student_id INTEGER NOT NULL REFERENCES students(id),
            course_id INTEGER NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
            paid_amount REAL NOT NULL DEFAULT 0,
            coupon TEXT NOT NULL DEFAULT \'\',
            enrolled_at TEXT NOT NULL,
            completed_at TEXT,
            certificate_code TEXT,
            PRIMARY KEY (student_id, course_id)
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS lesson_progress (
            student_id INTEGER NOT NULL REFERENCES students(id),
            lesson_id INTEGER NOT NULL REFERENCES lessons(id) ON DELETE CASCADE,
            done_at TEXT NOT NULL,
            PRIMARY KEY (student_id, lesson_id)
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS coupons (
            code TEXT PRIMARY KEY,
            discount INTEGER NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS internships (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            company TEXT NOT NULL,
            field TEXT NOT NULL,
            work_type TEXT NOT NULL,
            city TEXT NOT NULL,
            paid INTEGER NOT NULL DEFAULT 0,
            deadline TEXT NOT NULL,
            apply_link TEXT NOT NULL,
            description TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS login_attempts (
            email TEXT NOT NULL,
            ip TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        )');

        $count = (int) $db->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($count === 0) {
            $sample = [
                ['Personal Portfolio Website', 'Build a responsive page that shows your skills and projects.', 'Beginner', 'HTML, CSS', 5],
                ['To-Do List App', 'Create a task list where users add, edit and delete tasks.', 'Beginner', 'HTML, CSS, JavaScript', 6],
                ['Student Grades Calculator', 'Read student marks and calculate averages and letter grades.', 'Beginner', 'Java', 4],
                ['Library Management System', 'Manage books, members and borrowing with a database.', 'Intermediate', 'PHP, SQL', 8],
                ['Weather App', 'Show the weather of any city using a public API.', 'Intermediate', 'JavaScript, API', 6],
                ['Online Store Backend', 'Build products, cart and orders logic with user accounts.', 'Advanced', 'PHP, SQL, REST', 10],
                ['Chat Application', 'Real-time chat between users with message history.', 'Advanced', 'JavaScript, WebSocket', 9],
            ];
            $stmt = $db->prepare('INSERT INTO projects (title, description, level, technologies, steps_count)
                                  VALUES (?, ?, ?, ?, ?)');
            foreach ($sample as $row) {
                $stmt->execute($row);
            }
        }

        $stepsCount = (int) $db->query('SELECT COUNT(*) FROM project_steps')->fetchColumn();
        if ($stepsCount === 0) {
            self::addSampleSteps($db);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
            // default admin account (change the password after the first login)
            $stmt = $db->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute(['DevPath Admin', 'admin@devpath.local', password_hash('Admin@2026', PASSWORD_DEFAULT)]);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM courses')->fetchColumn() === 0) {
            self::addSampleCourses($db);
        }
        if ((int) $db->query('SELECT COUNT(*) FROM coupons')->fetchColumn() === 0) {
            $db->exec("INSERT INTO coupons (code, discount) VALUES ('DEVPATH50', 50), ('IUG100', 100)");
        }
        if ((int) $db->query('SELECT COUNT(*) FROM internships')->fetchColumn() === 0) {
            self::addSampleInternships($db);
        }
        // project categories for the search filter
        $db->exec("UPDATE projects SET category = 'Desktop' WHERE title = 'Student Grades Calculator'");
        $db->exec("UPDATE projects SET category = 'Backend' WHERE title IN ('Library Management System', 'Online Store Backend')");
    }

    /** Adds a column to an old table if it is missing (keeps old data). */
    private static function addColumn(PDO $db, string $table, string $column, string $definition): void
    {
        $cols = array_column($db->query("PRAGMA table_info($table)")->fetchAll(), 'name');
        if (!in_array($column, $cols, true)) {
            $db->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        }
    }

    /**
     * Sample video courses. The videos are free courses published by freeCodeCamp.org on YouTube.
     * Each lesson plays one part of the video (start and end seconds).
     */
    private static function addSampleCourses(PDO $db): void
    {
        $courses = [
            ['HTML for Beginners', 'Learn the structure of web pages: tags, links, images, lists, tables and forms.',
             'Web', 'Beginner', 'freeCodeCamp.org', 0, 'pQN-pnXPaVg', 7320, 30],
            ['JavaScript Basics', 'Variables, data types, functions, arrays, objects and loops - everything to start with JavaScript.',
             'Web', 'Beginner', 'freeCodeCamp.org', 0, 'PkZNo7MFNFg', 12480, 30],
            ['Git and GitHub Crash Course', 'Save your code history, work with branches and publish your projects on GitHub.',
             'Tools', 'Beginner', 'freeCodeCamp.org', 0, 'RGOj5yH7evk', 4110, 23],
            ['Python Programming', 'A complete Python course from the first line of code to building small programs.',
             'Programming', 'Beginner', 'freeCodeCamp.org', 15, 'rfscVS0vtbw', 16012, 30],
            ['SQL and Databases', 'Design tables and keys, write queries, joins and nested queries.',
             'Databases', 'Intermediate', 'freeCodeCamp.org', 10, 'HXV3zeQKqGY', 15639, 30],
            ['PHP Programming', 'Learn PHP to build dynamic web pages: variables, forms, functions, classes and objects.',
             'Backend', 'Intermediate', 'freeCodeCamp.org', 12, 'OK_JCtrrv-c', 16599, 30],
        ];
        $sqlTitles = [[0, 'Introduction'], [156, 'What is a Database?'], [1390, 'Tables and Keys'],
                      [2611, 'SQL Basics'], [3146, 'Installing MySQL on Windows']];
        $addCourse = $db->prepare('INSERT INTO courses (title, description, category, level, instructor, price, published, created_at)
                                   VALUES (?, ?, ?, ?, ?, ?, 1, ?)');
        $addLesson = $db->prepare('INSERT INTO lessons (course_id, lesson_order, title, youtube_id, start_sec, end_sec)
                                   VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($courses as [$title, $desc, $cat, $level, $by, $price, $video, $length, $partMin]) {
            $addCourse->execute([$title, $desc, $cat, $level, $by, $price, date('Y-m-d H:i:s')]);
            $courseId = (int) $db->lastInsertId();
            $order = 1;
            if ($title === 'SQL and Databases') {          // real chapter names of this video
                foreach ($sqlTitles as $i => [$start, $name]) {
                    $end = $sqlTitles[$i + 1][0] ?? 3600;
                    $addLesson->execute([$courseId, $order++, $name, $video, $start, $end]);
                }
                $from = 3600;
            } else {
                $from = 0;
            }
            for ($start = $from; $start < $length; $start += $partMin * 60) {
                $end = min($start + $partMin * 60, $length);
                $label = sprintf('Part %d (%s - %s)', $order, self::clock($start), self::clock($end));
                $addLesson->execute([$courseId, $order++, $label, $video, $start, $end]);
            }
        }
    }

    private static function clock(int $sec): string
    {
        return sprintf('%d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60);
    }

    /** Sample internships (demo data - the admin replaces them with real opportunities). */
    private static function addSampleInternships(PDO $db): void
    {
        $items = [
            ['Junior Web Developer Intern', 'TechNova Solutions (sample)', 'Web', 'Remote', 'Online', 1, '+30 days',
             'Build pages with HTML, CSS and JavaScript with a mentor.'],
            ['Mobile App Trainee (Flutter)', 'AppCraft Studio (sample)', 'Mobile', 'Hybrid', 'Gaza', 0, '+20 days',
             'Join a team that builds Flutter apps for local clients.'],
            ['Backend Intern (PHP & SQL)', 'DataBridge (sample)', 'Backend', 'On-site', 'Gaza', 1, '+45 days',
             'Write APIs and database queries for a web platform.'],
            ['UI/UX Design Trainee', 'PixelHouse (sample)', 'Design', 'Remote', 'Online', 0, '+15 days',
             'Design screens in Figma and test them with users.'],
            ['QA Testing Intern', 'BugFree Labs (sample)', 'Testing', 'Remote', 'Online', 0, '+25 days',
             'Write test cases and report bugs for web and mobile apps.'],
        ];
        $stmt = $db->prepare('INSERT INTO internships (title, company, field, work_type, city, paid, deadline, apply_link, description)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($items as [$t, $c, $f, $w, $city, $paid, $deadline, $d]) {
            $stmt->execute([$t, $c, $f, $w, $city, $paid, date('Y-m-d', strtotime($deadline)), 'https://example.com/apply', $d]);
        }
    }

    /** Adds the roadmap steps of every sample project (matched by title). */
    private static function addSampleSteps(PDO $db): void
    {
        $steps = [
            'Personal Portfolio Website' => [
                ['Plan your page', 'Write the sections you want: about me, skills, projects and contact.'],
                ['Build the HTML structure', 'Create index.html with a header, the sections and a footer.'],
                ['Style it with CSS', 'Add colors, fonts and spacing in a separate style.css file.'],
                ['Make it responsive', 'Use media queries so the page looks good on mobile screens.'],
                ['Publish it', 'Upload the page to GitHub Pages and add the link to your CV.'],
            ],
            'To-Do List App' => [
                ['Design the screen', 'Draw an input box, an Add button and a list of tasks.'],
                ['Write the HTML and CSS', 'Build the layout and style the list items.'],
                ['Add tasks with JavaScript', 'When the user clicks Add, create a new item in the list.'],
                ['Mark and delete tasks', 'Let the user mark a task as done and delete it.'],
                ['Edit tasks', 'Let the user change the text of a task.'],
                ['Save in the browser', 'Use localStorage so the tasks stay after refresh.'],
            ],
            'Student Grades Calculator' => [
                ['Read the input', 'Read the student names and marks using Scanner.'],
                ['Store the data', 'Keep the marks in arrays or an ArrayList.'],
                ['Calculate the results', 'Find the average and the letter grade of each student.'],
                ['Print a report', 'Print a clear table with the highest and lowest marks.'],
            ],
            'Library Management System' => [
                ['Write the requirements', 'List what librarians and members need to do.'],
                ['Design the database', 'Create tables for books, members and loans.'],
                ['Build the books page', 'Add, edit, delete and search books.'],
                ['Build the members page', 'Add and edit members.'],
                ['Borrow and return', 'Save loans with dates and return books.'],
                ['Late books report', 'Show the books that are not returned on time.'],
                ['Add a login page', 'Only librarians can change the data.'],
                ['Test and document', 'Test every page and write a short user guide.'],
            ],
            'Weather App' => [
                ['Get an API key', 'Create a free account on a weather API website.'],
                ['Build the search box', 'Let the user type a city name.'],
                ['Call the API', 'Use fetch() to get the weather data as JSON.'],
                ['Show the results', 'Display the temperature, humidity and an icon.'],
                ['Handle errors', 'Show a message when the city is not found.'],
                ['Polish the design', 'Make the page clean and responsive.'],
            ],
            'Online Store Backend' => [
                ['Design the database', 'Tables for users, products, carts and orders.'],
                ['User accounts', 'Register and log in with hashed passwords.'],
                ['Products', 'List, add and edit products.'],
                ['Shopping cart', 'Add and remove products from the cart.'],
                ['Checkout', 'Turn the cart into an order.'],
                ['Order history', 'Show the past orders of each user.'],
                ['Admin panel', 'Let the admin manage products and orders.'],
                ['REST endpoints', 'Return the data as JSON for a mobile app.'],
                ['Security', 'Validate input and use prepared statements.'],
                ['Testing', 'Write test cases for every function.'],
            ],
            'Chat Application' => [
                ['Plan the features', 'Users, rooms, messages and online status.'],
                ['Build the chat screen', 'Message list, input box and Send button.'],
                ['Set up a WebSocket server', 'Create a simple server that receives messages.'],
                ['Send and receive', 'Show new messages instantly for all users.'],
                ['Usernames', 'Ask each user for a name before joining.'],
                ['Save the history', 'Store the messages so old ones appear on join.'],
                ['Rooms', 'Let users join different chat rooms.'],
                ['Online users list', 'Show who is online now.'],
                ['Test with friends', 'Test the chat on different devices.'],
            ],
        ];
        $find = $db->prepare('SELECT id FROM projects WHERE title = ?');
        $add = $db->prepare('INSERT INTO project_steps (project_id, step_order, title, details) VALUES (?, ?, ?, ?)');
        foreach ($steps as $title => $list) {
            $find->execute([$title]);
            $projectId = $find->fetchColumn();
            if ($projectId === false) {
                continue;
            }
            foreach ($list as $i => [$stepTitle, $details]) {
                $add->execute([$projectId, $i + 1, $stepTitle, $details]);
            }
        }
    }
}
