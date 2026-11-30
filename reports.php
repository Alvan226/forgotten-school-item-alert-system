
<?php
// Start the session to access the logged-in administrator's details.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only Administrators can access the reports page.
// Redirect users who are not logged in as administrators.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// --------------------------------------------------
// SYSTEM STATISTICS
// --------------------------------------------------

// Count all registered student accounts.
$student_result = $conn->query(
    "SELECT COUNT(*) AS total FROM STUDENT WHERE role = 'student'"
);

// Store the total number of students.
$total_students = $student_result->fetch_assoc()["total"];

// Count all course administrator accounts.
$admin_result = $conn->query(
    "SELECT COUNT(*) AS total FROM COURSE_ADMIN"
);

// Store the total number of course administrators.
$total_course_admins = $admin_result->fetch_assoc()["total"];

// Count all timetable entries in the system.
$timetable_result = $conn->query(
    "SELECT COUNT(*) AS total FROM TIMETABLE_ENTRY"
);

// Store the total number of timetable entries.
$total_timetable = $timetable_result->fetch_assoc()["total"];

// Count all checklist records created by students.
$checklist_result = $conn->query(
    "SELECT COUNT(*) AS total FROM CHECKLIST_STATUS"
);

// Store the total number of checklist records.
$total_checklists = $checklist_result->fetch_assoc()["total"];

// Count checklist records where items have been marked as packed.
// The value 1 represents an item that has been packed.
$packed_result = $conn->query(
    "SELECT COUNT(*) AS total FROM CHECKLIST_STATUS WHERE is_packed = 1"
);

// Store the total number of packed items.
$total_packed = $packed_result->fetch_assoc()["total"];

// Count checklist records where items have not been packed.
// The value 0 represents an item that is still pending.
$pending_result = $conn->query(
    "SELECT COUNT(*) AS total FROM CHECKLIST_STATUS WHERE is_packed = 0"
);

// Store the total number of items that have not been packed.
$total_pending = $pending_result->fetch_assoc()["total"];

// --------------------------------------------------
// RECENT CHECKLIST ACTIVITY
// --------------------------------------------------

// Retrieve the ten most recent checklist records.
// The query joins several tables to obtain the student name,
// school item name, checklist date and packing status.
$activity_sql = "
    SELECT
        s.full_name,
        si.item_name,
        cs.checklist_date,
        cs.is_packed
    FROM CHECKLIST_STATUS cs
    JOIN STUDENT s
        ON cs.student_id = s.student_id
    JOIN CLASS_ITEM_LINK cil
        ON cs.link_id = cil.link_id
    JOIN SCHOOL_ITEM si
        ON cil.item_id = si.item_id
    ORDER BY cs.checklist_date DESC, cs.status_id DESC
    LIMIT 10
";

// Execute the query to retrieve recent checklist activity.
$activity_result = $conn->query($activity_sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Define the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>System Reports | Forgotten School Item Alert System</title>

    <!-- Load the stylesheet used to format the page. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Header containing the system branding and navigation links. -->
<header class="site-header">

    <div class="brand">
        <!-- Display the system's short brand icon. -->
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links available to the administrator. -->
    <nav>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area of the reports page. -->
<main class="container">

    <!-- Page heading introducing the system reports. -->
    <section class="page-heading">

        <p class="eyebrow">Administrator</p>

        <h1>System Reports</h1>

        <p>View student accounts, timetable records and checklist activity.</p>

    </section>

    <!-- Display the system statistics using metric cards. -->
    <section class="grid">

        <!-- Show the total number of registered students. -->
        <article class="card metric">
            <span>Registered Students</span>
            <strong><?php echo $total_students; ?></strong>
        </article>

        <!-- Show the total number of course administrators. -->
        <article class="card metric">
            <span>Course Administrators</span>
            <strong><?php echo $total_course_admins; ?></strong>
        </article>

        <!-- Show the total number of timetable entries. -->
        <article class="card metric">
            <span>Timetable Entries</span>
            <strong><?php echo $total_timetable; ?></strong>
        </article>

        <!-- Show the total number of checklist records. -->
        <article class="card metric">
            <span>Checklist Records</span>
            <strong><?php echo $total_checklists; ?></strong>
        </article>

        <!-- Show how many checklist records are marked as packed. -->
        <article class="card metric">
            <span>Items Packed</span>
            <strong><?php echo $total_packed; ?></strong>
        </article>

        <!-- Show how many checklist records are still pending. -->
        <article class="card metric">
            <span>Items Not Packed</span>
            <strong><?php echo $total_pending; ?></strong>
        </article>

    </section>

    <!-- Section displaying the latest checklist activity. -->
    <section class="card">

        <h2>Recent Checklist Activity</h2>

        <!-- Check whether the database query returned any records. -->
        <?php if ($activity_result && $activity_result->num_rows > 0): ?>

            <!-- Allow horizontal scrolling if the table is wider than the screen. -->
            <div style="overflow-x: auto;">

                <!-- Table containing recent student checklist activity. -->
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>School Item</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <!-- Loop through each checklist record returned by the query. -->
                        <?php while ($row = $activity_result->fetch_assoc()): ?>

                            <tr>
                                <!-- Display the student's name safely. -->
                                <td>
                                    <?php echo htmlspecialchars($row["full_name"]); ?>
                                </td>

                                <!-- Display the name of the school item safely. -->
                                <td>
                                    <?php echo htmlspecialchars($row["item_name"]); ?>
                                </td>

                                <!-- Display the date of the checklist record. -->
                                <td>
                                    <?php echo htmlspecialchars($row["checklist_date"]); ?>
                                </td>

                                <!-- Display the packing status of the item. -->
                                <td>
                                    <?php
                                    echo $row["is_packed"]
                                        ? "Packed"
                                        : "Not Packed";
                                    ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    </tbody>
                </table>

            </div>

        <!-- Display a message when there are no checklist records. -->
        <?php else: ?>

            <p>No checklist activity has been recorded yet.</p>

        <?php endif; ?>

    </section>

</main>

<!-- Footer displayed at the bottom of the reports page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student Project</p>
</footer>

</body>
</html>

<?php
// Close the database connection after completing the page operations.
$conn->close();
?>
