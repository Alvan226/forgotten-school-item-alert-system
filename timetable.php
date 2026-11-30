
<?php
// Start the session to access the logged-in student's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Ensure that only logged-in students can access this page.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {
    // Redirect unauthorised users to the login page.
    header("Location: login.php");
    exit();
}

// Retrieve the ID of the currently logged-in student.
$student_id = $_SESSION["student_id"];

// SQL query to retrieve the classes selected by the student.
// The query joins STUDENT_TIMETABLE with TIMETABLE_ENTRY
// to obtain the actual class names, days and times.
$sql = "SELECT 
            t.class_unit,
            t.day_of_week,
            t.start_time,
            t.end_time
        FROM STUDENT_TIMETABLE st
        JOIN TIMETABLE_ENTRY t
            ON st.timetable_id = t.timetable_id
        WHERE st.student_id = ?
        ORDER BY 
            FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday',
            'Thursday', 'Friday', 'Saturday', 'Sunday'),
            t.start_time";

// Prepare the SQL query to prevent SQL injection.
$stmt = $conn->prepare($sql);

// Bind the logged-in student's ID to the query.
// The "i" indicates that the parameter is an integer.
$stmt->bind_param("i", $student_id);

// Execute the query.
$stmt->execute();

// Retrieve the timetable records returned by the database.
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding and make the page responsive. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the title displayed in the browser tab. -->
    <title>Timetable | Forgotten School Item Alert System</title>

    <!-- Load the system's CSS stylesheet and JavaScript file. -->
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>

<body>

<!-- Header section containing the system name and navigation. -->
<header class="site-header">

    <!-- System branding. -->
    <div class="brand">
        <span class="brand-icon">FS</span>
        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links available to the student. -->
    <nav aria-label="Main navigation">
        <a href="student-dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area displaying the student's timetable. -->
<main class="container">

    <!-- Page heading and a short description of the timetable feature. -->
    <section class="page-heading">
        <p class="eyebrow">Timetable</p>
        <h1>My class timetable</h1>
        <p>Check the lessons and class times assigned to you.</p>
    </section>

    <!-- Card container used to display the timetable table. -->
    <div class="card table-wrap">

        <table>

            <!-- Table headings describing the information displayed. -->
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Class unit</th>
                    <th>Start time</th>
                    <th>End time</th>
                </tr>
            </thead>

            <tbody>

                <!-- Check whether the student has any assigned classes. -->
                <?php if ($result->num_rows > 0): ?>

                    <!-- Loop through each timetable record retrieved from the database. -->
                    <?php while ($row = $result->fetch_assoc()): ?>

                        <!-- Display one timetable record in a table row. -->
                        <tr>
                            <!-- Display the day of the lesson. -->
                            <td><?php echo htmlspecialchars($row["day_of_week"]); ?></td>

                            <!-- Display the name of the class unit. -->
                            <td><?php echo htmlspecialchars($row["class_unit"]); ?></td>

                            <!-- Convert the starting time into a readable 12-hour format. -->
                            <td><?php echo date("h:i A", strtotime($row["start_time"])); ?></td>

                            <!-- Convert the ending time into a readable 12-hour format. -->
                            <td><?php echo date("h:i A", strtotime($row["end_time"])); ?></td>
                        </tr>

                    <!-- End of the timetable records loop. -->
                    <?php endwhile; ?>

                <?php else: ?>

                    <!-- Display a message if the student has no assigned classes. -->
                    <tr>
                        <td colspan="4">
                            No timetable entries have been assigned to you yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

<!-- Footer section displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>

<?php
// Close the prepared database statement after displaying the timetable.
$stmt->close();
?>
