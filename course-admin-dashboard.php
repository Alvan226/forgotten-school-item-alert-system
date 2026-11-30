
<?php
// Start the session to access the logged-in course administrator's information.
session_start();

// Check whether the user is logged in as a course administrator.
// Users without the correct session details are redirected to the login page.
if (
    !isset($_SESSION["course_admin_id"]) ||
    $_SESSION["role"] !== "course_admin"
) {
    header("Location: login.php");
    exit();
}

// Retrieve the course administrator's name and escape it for safe output.
$admin_name = htmlspecialchars($_SESSION["full_name"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the webpage. -->
    <meta charset="UTF-8">

    <!-- Make the dashboard responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Course Admin Dashboard | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet containing the system's design. -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Load the JavaScript file after the HTML document has been parsed. -->
    <script src="js/script.js" defer></script>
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

    <!-- Navigation links available to the course administrator. -->
    <nav aria-label="Main navigation">
        <a href="course-admin-dashboard.php">Dashboard</a>
        <a href="manage-timetable.php">Timetable</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area containing the course administrator's dashboard. -->
<main class="container">

    <!-- Introduction section displaying the administrator's welcome message. -->
    <section class="page-heading">

        <p class="eyebrow">Course Admin</p>

        <!-- Display the name of the currently logged-in course administrator. -->
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h1>

        <!-- Explain the main responsibilities of the course administrator. -->
        <p>
            Manage class timetables and assign the school items
            students need for their lessons.
        </p>

    </section>

    <!-- Grid containing the main course administration functions. -->
    <div class="grid">

        <!-- Link to the timetable management page. -->
        <a class="card link-card" href="manage-timetable.php">

            <span>Timetable Management</span>

            <h2>Manage Timetable →</h2>

            <!-- Explain what the administrator can do on the timetable page. -->
            <p>
                Add and manage class units, lesson days
                and lesson times.
            </p>

        </a>

        <!-- Link to the school item management page. -->
        <a class="card link-card" href="manage-items.php">

            <span>School Item Management</span>

            <h2>Manage Class Items →</h2>

            <!-- Explain how the administrator assigns required items to classes. -->
            <p>
                Add required school items such as textbooks,
                exercise books, calculators and stationery
                for specific classes.
            </p>

        </a>

    </div>

</main>

<!-- Footer displayed at the bottom of the dashboard. -->
<footer class="site-footer">

    <p>Forgotten School Item Alert System · Student project</p>

</footer>

</body>
</html>
