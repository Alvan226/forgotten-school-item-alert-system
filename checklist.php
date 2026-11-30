
<?php
// Start the session to access the logged-in student's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Allow only logged-in students to access the checklist.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {
    // Redirect users who are not logged in as students.
    header("Location: login.php");
    exit();
}

// Retrieve the ID of the currently logged-in student.
$student_id = $_SESSION["student_id"];

// Variable used to store feedback messages.
$message = "";

// Function used to retrieve the school items required for today's classes.
function getTodayItems($conn, $student_id) {

    // Retrieve items linked to the student's selected classes for today.
    // The query joins the timetable, class-item links, school items
    // and checklist status tables.
    $stmt = $conn->prepare(
        "SELECT
            cil.link_id,
            t.class_unit,
            t.start_time,
            si.item_name,
            si.description,
            cs.is_packed
         FROM STUDENT_TIMETABLE st
         JOIN TIMETABLE_ENTRY t
            ON st.timetable_id = t.timetable_id
         JOIN CLASS_ITEM_LINK cil
            ON t.timetable_id = cil.timetable_id
         JOIN SCHOOL_ITEM si
            ON cil.item_id = si.item_id
         LEFT JOIN CHECKLIST_STATUS cs
            ON cs.link_id = cil.link_id
            AND cs.student_id = st.student_id
            AND cs.checklist_date = CURDATE()
         WHERE st.student_id = ?
            AND t.day_of_week = DAYNAME(CURDATE())
         ORDER BY t.start_time, si.item_name"
    );

    // Bind the student's ID to the query.
    $stmt->bind_param("i", $student_id);

    // Execute the query.
    $stmt->execute();

    // Return the retrieved checklist records.
    return $stmt->get_result();
}

// Check whether the student has submitted the checklist form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve the IDs of the items checked by the student.
    // Use an empty array if no items were selected.
    $selected_items = $_POST["packed"] ?? [];

    // Retrieve all items assigned to this student's classes today.
    $items = getTodayItems($conn, $student_id);

    // Array used to store today's valid item-link IDs.
    $today_ids = [];

    // Loop through today's assigned items and collect their IDs.
    while ($item = $items->fetch_assoc()) {
        $today_ids[] = (int)$item["link_id"];
    }

    // First mark all of today's existing checklist records as not packed.
    // The selected items will be updated again in the next section.
    $stmt = $conn->prepare(
        "UPDATE CHECKLIST_STATUS
         SET is_packed = FALSE
         WHERE student_id = ?
         AND checklist_date = CURDATE()"
    );

    // Bind the current student's ID.
    $stmt->bind_param("i", $student_id);

    // Execute the update query.
    $stmt->execute();

    // Close the prepared statement.
    $stmt->close();

    // Process each valid item assigned to the student today.
    foreach ($today_ids as $link_id) {

        // Check whether the current item ID appears among
        // the items selected by the student.
        $is_packed = in_array(
            $link_id,
            array_map('intval', $selected_items),
            true
        );

        // Check whether a checklist status record already exists
        // for this student, item and current date.
        $stmt = $conn->prepare(
            "SELECT status_id
             FROM CHECKLIST_STATUS
             WHERE student_id = ?
             AND link_id = ?
             AND checklist_date = CURDATE()
             LIMIT 1"
        );

        // Bind the student ID and item-link ID.
        $stmt->bind_param("ii", $student_id, $link_id);

        // Execute the query.
        $stmt->execute();

        // Retrieve the existing checklist status.
        $existing = $stmt->get_result();

        // If a status record already exists, update it.
        if ($existing->num_rows > 0) {

            // Retrieve the existing status ID.
            $status = $existing->fetch_assoc();
            $status_id = $status["status_id"];

            // Close the previous statement.
            $stmt->close();

            // Update the packing status of the existing record.
            $stmt = $conn->prepare(
                "UPDATE CHECKLIST_STATUS
                 SET is_packed = ?
                 WHERE status_id = ?"
            );

            // Bind the new packing status and record ID.
            $stmt->bind_param("ii", $is_packed, $status_id);

        } else {

            // Close the previous statement before creating a new one.
            $stmt->close();

            // Create a new checklist status record if one does not exist.
            $stmt = $conn->prepare(
                "INSERT INTO CHECKLIST_STATUS
                 (student_id, link_id, checklist_date, is_packed)
                 VALUES (?, ?, CURDATE(), ?)"
            );

            // Bind the student ID, item-link ID and packing status.
            $stmt->bind_param(
                "iii",
                $student_id,
                $link_id,
                $is_packed
            );
        }

        // Execute the insert or update query.
        $stmt->execute();

        // Close the prepared statement.
        $stmt->close();
    }

    // Set a success message after saving the checklist.
    $message = "Your checklist has been saved successfully.";
}

// Retrieve the checklist again so that the page displays
// the latest saved packing statuses.
$items = getTodayItems($conn, $student_id);

// Calculate the total number of items required today.
$total_items = $items->num_rows;

// Initialise the number of packed items.
$packed_count = 0;

// Array used to store all checklist items for display.
$checklist_items = [];

// Loop through the retrieved checklist records.
while ($item = $items->fetch_assoc()) {

    // Increase the packed count if the item is marked as packed.
    if ($item["is_packed"]) {
        $packed_count++;
    }

    // Store the current item in the display array.
    $checklist_items[] = $item;
}

// Calculate the percentage of completed checklist items.
// If there are no items, the percentage is set to zero.
$percentage = $total_items > 0
    ? round(($packed_count / $total_items) * 100)
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Daily Checklist | Forgotten School Item Alert System</title>

    <!-- Load the system stylesheet and JavaScript file. -->
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>

<body>

<!-- Header section containing the system branding and navigation links. -->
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

<!-- Main content area containing the daily packing checklist. -->
<main class="container">

    <!-- Page heading and instructions for the student. -->
    <section class="page-heading">

        <p class="eyebrow">Daily checklist</p>

        <h1>My Daily Packing Checklist</h1>

        <p>
            Tick each item after packing it for today's classes.
        </p>

    </section>

    <!-- Display a success message after the checklist is saved. -->
    <?php if (!empty($message)): ?>

        <div class="card">
            <p style="color: green;">
                <?php echo htmlspecialchars($message); ?>
            </p>
        </div>

    <?php endif; ?>

    <!-- Display the student's packing progress. -->
    <div class="card">

        <h2>Today's Packing Progress</h2>

        <!-- Show the number of packed items compared to the total required items. -->
        <p>
            <?php echo $packed_count; ?>
            out of
            <?php echo $total_items; ?>
            items packed.
        </p>

        <!-- Progress bar showing the percentage of completed items. -->
        <div style="background: #ddd; height: 15px; border-radius: 10px; overflow: hidden;">

            <!-- Adjust the progress bar width according to the calculated percentage. -->
            <div style="
                width: <?php echo $percentage; ?>%;
                background: #218838;
                height: 15px;
            "></div>

        </div>

        <!-- Display the calculated completion percentage. -->
        <p><?php echo $percentage; ?>% completed</p>

    </div>

    <!-- Form used to update the packing status of checklist items. -->
    <form method="POST" action="checklist.php">

        <div class="card checklist">

            <h2>Items to Pack Today</h2>

            <!-- Check whether any school items are required today. -->
            <?php if ($total_items > 0): ?>

                <!-- Loop through each item assigned to the student's classes. -->
                <?php foreach ($checklist_items as $item): ?>

                    <!-- Display each item with a checkbox. -->
                    <label style="display: block; margin: 15px 0;">

                        <!-- Checkbox used to mark an item as packed. -->
                        <input
                            type="checkbox"
                            name="packed[]"
                            value="<?php echo (int)$item["link_id"]; ?>"
                            <?php echo $item["is_packed"] ? "checked" : ""; ?>
                        >

                        <!-- Display the name of the required school item. -->
                        <strong>
                            <?php echo htmlspecialchars($item["item_name"]); ?>
                        </strong>

                        <!-- Display the class that requires the item. -->
                        — <?php echo htmlspecialchars($item["class_unit"]); ?>

                        <br>

                        <!-- Display the item's description, if available. -->
                        <small>
                            <?php echo htmlspecialchars($item["description"] ?? ""); ?>
                        </small>

                    </label>

                <?php endforeach; ?>

                <br>

                <!-- Submit the checklist to save the packing statuses. -->
                <button type="submit" class="button">
                    Save Checklist
                </button>

            <?php else: ?>

                <!-- Display a message when no items are assigned for today. -->
                <p>
                    No school items have been assigned to your classes today.
                </p>

            <?php endif; ?>

        </div>

    </form>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>

<?php
// Close the database connection after all operations are complete.
$conn->close();
?>
