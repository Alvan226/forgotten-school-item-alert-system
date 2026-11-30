
<?php

// Start the session to access the currently logged-in user's information.
session_start();

// Check whether a student is logged in.
// Only accounts with a student role are allowed to access this dashboard.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {

    // Redirect users who are not authorised to the login page.
    header("Location: login.php");

    // Stop the script to prevent unauthorised access.
    exit();
}

// Retrieve the student's name from the session.
$student_name = $_SESSION["full_name"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Define the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Student Dashboard | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet for the dashboard design. -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Load the JavaScript file after the HTML has been parsed. -->
    <script src="js/script.js" defer></script>

</head>

<body>

<!-- Website header containing the system name and navigation menu. -->
<header class="site-header">

    <!-- Website logo, name and tagline. -->
    <div class="brand">
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links available to the student. -->
    <nav aria-label="Main navigation">

        <!-- Link back to the homepage. -->
        <a href="index.php">Home</a>

        <!-- Link to the student dashboard. -->
        <a href="student-dashboard.php">Student</a>

        <!-- Link to the page where students select their classes. -->
        <a href="select-classes.php">Select Classes</a>

        <!-- Link to the student's notifications page. -->
        <a href="notifications.php">Notifications</a>

        <!-- Link used to log out of the system. -->
        <a href="logout.php">Logout</a>

    </nav>

</header>

<!-- Main content area of the student dashboard. -->
<main class="container">

    <!-- Dashboard heading and personalised welcome message. -->
    <section class="page-heading">

        <!-- Small label identifying the current page. -->
        <p class="eyebrow">Student dashboard</p>

        <!-- Display the logged-in student's name.
             htmlspecialchars() helps prevent unsafe HTML output. -->
        <h1>
            Welcome, <?php echo htmlspecialchars($student_name); ?>!
        </h1>

        <!-- Brief instructions explaining the dashboard. -->
        <p>
            Use the sections below to stay organised and prepare for your classes.
        </p>

    </section>

    <!-- Grid containing the main student dashboard features. -->
    <div class="grid">

        <!-- Card linking to the class selection page. -->
        <a class="card link-card" href="select-classes.php">

            <span>Open section</span>

            <h2>Select My Classes →</h2>

            <p>
                Choose the classes you attend and personalise your timetable.
            </p>

        </a>

        <!-- Card linking to the student's timetable. -->
        <a class="card link-card" href="timetable.php">

            <span>Open section</span>

            <h2>View timetable →</h2>

            <p>
                Check your scheduled classes.
            </p>

        </a>

        <!-- Card linking to the school items page. -->
        <a class="card link-card" href="items.php">

            <span>Open section</span>

            <h2>Manage school items →</h2>

            <p>
                View and manage your school items.
            </p>

        </a>

        <!-- Card linking to the daily packing checklist. -->
        <a class="card link-card" href="checklist.php">

            <span>Open section</span>

            <h2>Daily packing checklist →</h2>

            <p>
                Check the items you need to pack.
            </p>

        </a>

        <!-- Card linking to the reminders page. -->
        <a class="card link-card" href="reminders.php">

            <span>Open section</span>

            <h2>View reminders →</h2>

            <p>
                Stay updated with your reminders.
            </p>

        </a>

        <!-- Card linking to the notifications page. -->
        <a class="card link-card" href="notifications.php">

            <span>Open section</span>

            <h2>Notifications →</h2>

            <p>
                View automatic notifications about school items you need to pack.
            </p>

        </a>

    </div>

</main>

<!-- Website footer displayed at the bottom of the dashboard. -->
<footer class="site-footer">

    <p>Forgotten School Item Alert System · Student project</p>

</footer>

</body>
</html>
