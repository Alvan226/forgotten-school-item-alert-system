
<?php
// Start the session to access the currently logged-in user's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Check whether the user is logged in and has the Administrator role.
// Unauthorized users are redirected to the login page.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// Function used to count the number of records in a specified database table.
function getCount($conn, $table) {

    // List of database tables that are allowed to be counted.
    // This prevents unauthorized table names from being used in the query.
    $allowed_tables = [
        "STUDENT",
        "COURSE_ADMIN",
        "TIMETABLE_ENTRY",
        "SCHOOL_ITEM",
        "NOTIFICATION"
    ];

    // Check whether the requested table exists in the allowed list.
    // Return zero if the table name is not permitted.
    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    // Execute an SQL query to count all records in the selected table.
    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    // Check whether the query was successful.
    if ($result) {

        // Retrieve the total number of records from the query result.
        $row = $result->fetch_assoc();

        // Return the calculated record count.
        return $row["total"];
    }

    // Return zero if the query fails.
    return 0;
}

// Retrieve the total number of registered students.
$student_result = $conn->query(
    "SELECT COUNT(*) AS total FROM STUDENT WHERE role = 'student'"
);

$total_students = $student_result->fetch_assoc()["total"];

// Retrieve the total number of course administrators.
$total_admins = getCount($conn, "COURSE_ADMIN");

// Retrieve the total number of timetable entries.
$total_timetable = getCount($conn, "TIMETABLE_ENTRY");

// Retrieve the total number of registered school items.
$total_items = getCount($conn, "SCHOOL_ITEM");

// Retrieve the total number of notifications created by the system.
$total_notifications = getCount($conn, "NOTIFICATION");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the webpage. -->
    <meta charset="UTF-8">

    <!-- Make the dashboard responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Administrator Dashboard | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet containing the dashboard design. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Main header containing the system branding and navigation menu. -->
<header class="site-header">

    <!-- Display the system logo, name and tagline. -->
    <div class="brand">
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links available to the Administrator. -->
    <nav>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="reports.php">Reports</a>
        <a href="manage-users.php">Manage Users</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area containing dashboard information. -->
<main class="container">

    <!-- Introduction section displaying the dashboard heading. -->
    <section class="page-heading">

        <p class="eyebrow">Administrator</p>

        <h1>Administrator Dashboard</h1>

        <p>Monitor system activity and view important statistics.</p>

    </section>

    <!-- Statistics section displaying the system record counts. -->
    <section class="grid">

        <!-- Display the total number of registered students. -->
        <div class="card">
            <h2><?php echo $total_students; ?></h2>
            <p>Registered Students</p>
        </div>

        <!-- Display the total number of course administrators. -->
        <div class="card">
            <h2><?php echo $total_admins; ?></h2>
            <p>Course Administrators</p>
        </div>

        <!-- Display the total number of timetable entries. -->
        <div class="card">
            <h2><?php echo $total_timetable; ?></h2>
            <p>Timetable Entries</p>
        </div>

        <!-- Display the total number of school items. -->
        <div class="card">
            <h2><?php echo $total_items; ?></h2>
            <p>School Items</p>
        </div>

        <!-- Display the total number of notifications. -->
        <div class="card">
            <h2><?php echo $total_notifications; ?></h2>
            <p>Notifications</p>
        </div>

    </section>

    <!-- Section containing links to the main administration functions. -->
    <section class="grid">

        <!-- Link to the system reports page. -->
        <a class="card link-card" href="reports.php">
            <span>System Administration</span>
            <h2>View System Reports →</h2>
            <p>View information about system activity.</p>
        </a>

        <!-- Link to the user management page. -->
        <a class="card link-card" href="manage-users.php">
            <span>User Administration</span>
            <h2>Manage Users →</h2>
            <p>View and manage registered Students and Course Administrators.</p>
        </a>

    </section>

</main>

<!-- Footer displayed at the bottom of the dashboard. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student Project</p>
</footer>

</body>
</html>

<?php
// Close the database connection after the page has finished executing.
$conn->close();
?>
