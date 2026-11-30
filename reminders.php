
<?php
// Start the session to access the logged-in student's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only logged-in students can access the reminders page.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {

    // Redirect unauthorised users to the login page.
    header("Location: login.php");
    exit();
}

// Retrieve the ID of the currently logged-in student.
$student_id = $_SESSION["student_id"];

// SQL query to retrieve school items that the student has not packed today.
// The query joins the student's timetable, class-item links,
// school items and checklist status tables.
$sql = "SELECT
            t.class_unit,
            t.start_time,
            s.item_name,
            s.description
        FROM STUDENT_TIMETABLE st
        JOIN TIMETABLE_ENTRY t
            ON st.timetable_id = t.timetable_id
        JOIN CLASS_ITEM_LINK cil
            ON t.timetable_id = cil.timetable_id
        JOIN SCHOOL_ITEM s
            ON cil.item_id = s.item_id
        LEFT JOIN CHECKLIST_STATUS cs
            ON cs.link_id = cil.link_id
            AND cs.student_id = st.student_id
            AND cs.checklist_date = CURDATE()
        WHERE st.student_id = ?
            AND t.day_of_week = DAYNAME(CURDATE())
            AND COALESCE(cs.is_packed, 0) = 0
        ORDER BY t.start_time";

// Prepare the SQL query to prevent SQL injection.
$stmt = $conn->prepare($sql);

// Bind the logged-in student's ID to the query.
$stmt->bind_param("i", $student_id);

// Execute the query.
$stmt->execute();

// Retrieve the outstanding school items.
$result = $stmt->get_result();
?>

<!DOCTYPE html>

<html lang="en">
<head>
    <!-- Set the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Reminders | Forgotten School Item Alert System</title>

    <!-- Load the main stylesheet. The version number helps with browser caching. -->
    <link rel="stylesheet" href="css/style.css?v=3">

<style>
    /* Set the page background using gradients and soft colours. */
    body {
        min-height: 100vh;
        background:
            radial-gradient(circle at 10% 15%, rgba(59, 130, 246, 0.16), transparent 30%),
            radial-gradient(circle at 90% 85%, rgba(139, 92, 246, 0.16), transparent 30%),
            linear-gradient(135deg, #eff6ff, #f5f3ff, #ecfeff);
    }

    /* Style the main reminder page heading section. */
    .reminder-header {
        margin: 35px 0;
        padding: 35px;
        border-radius: 22px;
        color: white;
        background: linear-gradient(120deg, #1e40af, #4f46e5, #7c3aed);
        box-shadow: 0 12px 30px rgba(49, 46, 129, 0.18);
    }

    /* Style the heading inside the reminder header. */
    .reminder-header h2 {
        color: white;
        font-size: 30px;
        margin: 0 0 12px;
    }

    /* Style the explanatory text inside the reminder header. */
    .reminder-header p {
        color: #e0e7ff;
        margin: 0;
        line-height: 1.7;
    }

    /* Style the small label displayed above the reminder heading. */
    .reminder-label {
        display: inline-block;
        padding: 7px 13px;
        margin-bottom: 14px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.17);
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
    }

    /* Arrange reminder cards in a two-column grid. */
    .reminder-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
        margin: 25px 0 40px;
    }

    /* Style each individual outstanding item reminder card. */
    .reminder-card {
        padding: 25px;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid #dbeafe;
        border-left: 6px solid #f97316;
        box-shadow: 0 8px 22px rgba(30, 64, 175, 0.08);
        transition: transform 0.2s, box-shadow 0.2s;
    }

    /* Add a hover effect when the user moves over a reminder card. */
    .reminder-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(30, 64, 175, 0.13);
    }

    /* Style the school item name displayed on each card. */
    .reminder-card h3 {
        color: #1e3a8a;
        font-size: 21px;
        margin: 0 0 18px;
    }

    /* Style the class, time and description information. */
    .reminder-info {
        color: #475569;
        line-height: 1.8;
        margin: 9px 0;
    }

    /* Style the warning label showing that an item is not packed. */
    .reminder-status {
        display: inline-block;
        margin-top: 12px;
        padding: 8px 13px;
        border-radius: 20px;
        background: #ffedd5;
        color: #c2410c;
        font-size: 13px;
        font-weight: bold;
    }

    /* Style the section displayed when there are no outstanding items. */
    .empty-state {
        padding: 45px 25px;
        margin: 30px 0;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.95);
        border: 1px solid #bbf7d0;
        box-shadow: 0 8px 22px rgba(22, 163, 74, 0.08);
        text-align: center;
    }

    /* Set the size of the completion icon. */
    .empty-icon {
        font-size: 48px;
        margin-bottom: 12px;
    }

    /* Style the heading in the empty state section. */
    .empty-state h3 {
        color: #15803d;
        font-size: 24px;
    }

    /* Style the explanatory text in the empty state section. */
    .empty-state p {
        color: #64748b;
        line-height: 1.7;
    }

    /* Responsive design adjustments for smaller screens. */
    @media (max-width: 700px) {

        /* Reduce the header spacing on smaller screens. */
        .reminder-header {
            padding: 25px 20px;
            margin: 25px 0;
        }

        /* Reduce the heading size on smaller screens. */
        .reminder-header h2 {
            font-size: 24px;
        }

        /* Change the reminder cards from two columns to one column. */
        .reminder-list {
            grid-template-columns: 1fr;
        }
    }
</style>

</head>

<body>

<!-- Main header containing the system branding and navigation links. -->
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
        <a href="checklist.php">Daily Checklist</a>
        <a href="notifications.php">Notifications</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main page content displaying the student's reminders. -->
<main class="container">

<!-- Introduction section explaining the purpose of the reminders page. -->
<section class="reminder-header">

    <!-- Small label above the main heading. -->
    <span class="reminder-label">DAILY PREPARATION</span>

    <!-- Main reminders heading. -->
    <h2>🔔 Your School Item Reminders</h2>

    <!-- Instructions encouraging students to prepare for their lessons. -->
    <p>
        Stay prepared for your lessons. Review the items below
        and make sure everything you need is packed before class.
    </p>

</section>

<!-- Heading introducing the outstanding school items. -->
<h2>Items You Still Need to Pack</h2>

<p>Here are the outstanding items for your classes today.</p>

<!-- Check whether the database returned any outstanding items. -->
<?php if ($result->num_rows > 0): ?>

    <!-- Display outstanding items in a responsive card grid. -->
    <div class="reminder-list">

        <!-- Loop through each outstanding school item. -->
        <?php while ($row = $result->fetch_assoc()): ?>

            <!-- Individual reminder card for one required school item. -->
            <article class="reminder-card">

                <!-- Display the name of the item that still needs packing. -->
                <h3>📚 <?php echo htmlspecialchars($row["item_name"]); ?></h3>

                <!-- Display the class requiring the school item. -->
                <p class="reminder-info">
                    <strong>📖 Class:</strong>
                    <?php echo htmlspecialchars($row["class_unit"]); ?>
                </p>

                <!-- Display the scheduled starting time of the class. -->
                <p class="reminder-info">
                    <strong>🕒 Class starts:</strong>
                    <?php echo htmlspecialchars($row["start_time"]); ?>
                </p>

                <!-- Display the item description or a default message. -->
                <p class="reminder-info">
                    <strong>📝 Description:</strong>
                    <?php echo htmlspecialchars($row["description"] ?? "No description provided."); ?>
                </p>

                <!-- Warning label indicating that the item has not been packed. -->
                <span class="reminder-status">
                    ⚠ Not yet packed
                </span>

            </article>

        <!-- End of the outstanding items loop. -->
        <?php endwhile; ?>

    </div>

<?php else: ?>

    <!-- Display a positive message when there are no outstanding items. -->
    <section class="empty-state">

        <!-- Completion icon. -->
        <div class="empty-icon">🎉</div>

        <h3>You're all caught up!</h3>

        <p>
            There are no outstanding school items for today's classes.
            You're ready for your school day!
        </p>

    </section>

<?php endif; ?>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student Project</p>
</footer>

</body>
</html>

<?php
// Close the prepared SQL statement.
$stmt->close();

// Close the database connection.
$conn->close();
?>
