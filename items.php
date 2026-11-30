
<?php
// Start the session to access the logged-in student's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only logged-in students can access this page.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {

    // Redirect users who are not students to the login page.
    header("Location: login.php");
    exit();
}

// Retrieve the ID of the currently logged-in student.
$student_id = $_SESSION["student_id"];

// Retrieve the school items assigned to the student's selected classes.
// The query joins the student timetable, timetable entries,
// class-item links and school item tables.
$stmt = $conn->prepare(
    "SELECT
        t.class_unit,
        t.day_of_week,
        si.item_name,
        si.description
     FROM STUDENT_TIMETABLE st
     JOIN TIMETABLE_ENTRY t
        ON st.timetable_id = t.timetable_id
     JOIN CLASS_ITEM_LINK cil
        ON t.timetable_id = cil.timetable_id
     JOIN SCHOOL_ITEM si
        ON cil.item_id = si.item_id
     WHERE st.student_id = ?
     ORDER BY FIELD(
        t.day_of_week,
        'Monday', 'Tuesday', 'Wednesday',
        'Thursday', 'Friday', 'Saturday', 'Sunday'
     ), t.start_time"
);

// Bind the current student's ID to the prepared statement.
// The "i" indicates that the parameter is an integer.
$stmt->bind_param("i", $student_id);

// Execute the database query.
$stmt->execute();

// Store the retrieved school items for display.
$items = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Set the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>School Items | Forgotten School Item Alert System</title>

    <!-- Load the system stylesheet and JavaScript file. -->
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>

<body>

<!-- Header section containing the system branding and navigation. -->
<header class="site-header">

    <!-- Display the system logo and name. -->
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
        <a href="timetable.php">Timetable</a>
        <a href="items.php">School Items</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<!-- Main content area displaying the required school items. -->
<main class="container">

    <!-- Page heading and description. -->
    <section class="page-heading">
        <p class="eyebrow">School items</p>
        <h1>My Required School Items</h1>
        <p>View the items assigned to your classes by your Course Admin.</p>
    </section>

    <!-- Card container holding the school items table. -->
    <div class="card table-wrap">

        <h2>Items for My Classes</h2>

        <!-- Table used to display the required items for each class. -->
        <table>

            <!-- Table headings describing the information displayed. -->
            <thead>
                <tr>
                    <th>Class / Unit</th>
                    <th>Lesson Day</th>
                    <th>Required Item</th>
                    <th>Description</th>
                </tr>
            </thead>

            <tbody>

            <!-- Check whether any school items were retrieved. -->
            <?php if ($items->num_rows > 0): ?>

                <!-- Loop through each school item returned by the database. -->
                <?php while ($item = $items->fetch_assoc()): ?>

                    <!-- Display one school item in a table row. -->
                    <tr>
                        <!-- Display the class or unit requiring the item. -->
                        <td>
                            <?php echo htmlspecialchars($item["class_unit"]); ?>
                        </td>

                        <!-- Display the day of the lesson. -->
                        <td>
                            <?php echo htmlspecialchars($item["day_of_week"]); ?>
                        </td>

                        <!-- Display the name of the required school item. -->
                        <td>
                            <?php echo htmlspecialchars($item["item_name"]); ?>
                        </td>

                        <!-- Display the item's description.
                             An empty string is displayed if no description exists. -->
                        <td>
                            <?php echo htmlspecialchars($item["description"] ?? ""); ?>
                        </td>
                    </tr>

                <!-- End of the school items loop. -->
                <?php endwhile; ?>

            <?php else: ?>

                <!-- Display a message if no items have been assigned yet. -->
                <tr>
                    <td colspan="4">
                        No school items have been assigned to your classes yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>

<?php
// Close the prepared statement after retrieving and displaying the records.
$stmt->close();

// Close the database connection.
$conn->close();
?>
