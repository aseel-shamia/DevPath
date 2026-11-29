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
