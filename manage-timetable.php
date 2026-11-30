
<?php
// Start the session to access the logged-in Course Admin's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only Course Admins are allowed to access this page.
if (!isset($_SESSION["course_admin_id"]) || $_SESSION["role"] !== "course_admin") {
    // Redirect unauthorized users to the login page.
    header("Location: login.php");
    exit();
}

// Store the ID of the logged-in Course Admin.
$course_admin_id = $_SESSION["course_admin_id"];

// Variables used to display success and error messages.
$message = "";
$error = "";

// Define the days that can be selected when creating a timetable entry.
$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

// Handle form submissions from the timetable management page.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Identify the action requested by the form.
    $action = $_POST["action"] ?? "";

    // Handle adding or updating a timetable entry.
    if ($action === "add" || $action === "update") {

        // Retrieve and clean the submitted timetable information.
        $class_unit = trim($_POST["class_unit"] ?? "");
        $day = $_POST["day_of_week"] ?? "";
        $start_time = $_POST["start_time"] ?? "";
        $end_time = $_POST["end_time"] ?? "";

        // Validate that all required fields have been entered correctly.
        if (
            $class_unit === "" ||
            !in_array($day, $days, true) ||
            $start_time === "" ||
            $end_time === ""
        ) {
            $error = "Please fill in all fields correctly.";

        // Ensure that the lesson ends after it starts.
        } elseif ($end_time <= $start_time) {
            $error = "The end time must be later than the start time.";

        } else {

            // Process the request to add a new timetable entry.
            if ($action === "add") {

                // Prepare an SQL query to insert a new timetable entry.
                $stmt = $conn->prepare(
                    "INSERT INTO TIMETABLE_ENTRY
                    (course_admin_id, class_unit, day_of_week, start_time, end_time)
                    VALUES (?, ?, ?, ?, ?)"
                );

                // Bind the Course Admin ID, class unit, day and lesson times.
                $stmt->bind_param(
                    "issss",
                    $course_admin_id,
                    $class_unit,
                    $day,
                    $start_time,
                    $end_time
                );

                // Execute the query to save the new timetable entry.
                if ($stmt->execute()) {
                    // Redirect to prevent the form from being submitted again on refresh.
                    header("Location: manage-timetable.php?success=added");
                    exit();
                } else {
                    $error = "Could not add the timetable entry.";
                }

                // Close the database statement.
                $stmt->close();

            } else {

                // Retrieve the ID of the timetable entry being edited.
                $timetable_id = (int)($_POST["timetable_id"] ?? 0);

                // Prepare a query to update the selected timetable entry.
                // The Course Admin ID ensures that only the admin's own entry is updated.
                $stmt = $conn->prepare(
                    "UPDATE TIMETABLE_ENTRY
                    SET class_unit = ?, day_of_week = ?,
                        start_time = ?, end_time = ?
                    WHERE timetable_id = ? AND course_admin_id = ?"
                );

                // Bind the updated information and timetable entry ID.
                $stmt->bind_param(
                    "ssssii",
                    $class_unit,
                    $day,
                    $start_time,
                    $end_time,
                    $timetable_id,
                    $course_admin_id
                );

                // Execute the update query.
                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    // Redirect after a successful update.
                    header("Location: manage-timetable.php?success=updated");
                    exit();
                } else {
                    $error = "Could not update the timetable entry.";
                }

                // Close the database statement.
                $stmt->close();
            }
        }
    }

    // Handle requests to delete a timetable entry.
    if ($action === "delete") {

        // Retrieve the ID of the timetable entry to be deleted.
        $timetable_id = (int)($_POST["timetable_id"] ?? 0);

        // Prepare a query to delete the selected entry.
        // The Course Admin ID restricts deletion to the admin's own entries.
        $stmt = $conn->prepare(
            "DELETE FROM TIMETABLE_ENTRY
            WHERE timetable_id = ? AND course_admin_id = ?"
        );

        // Bind the timetable entry ID and Course Admin ID.
        $stmt->bind_param("ii", $timetable_id, $course_admin_id);

        // Execute the deletion query.
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            // Redirect after successfully deleting the entry.
            header("Location: manage-timetable.php?success=deleted");
            exit();
        } else {
            $error = "Could not delete the timetable entry.";
        }

        // Close the database statement.
        $stmt->close();
    }
}

// Check whether a success message was passed through the URL.
if (isset($_GET["success"])) {

    // Retrieve the success status from the URL.
    $success = $_GET["success"];

    // Display the appropriate message depending on the completed action.
    if ($success === "added") {
        $message = "Timetable entry added successfully.";
    } elseif ($success === "updated") {
        $message = "Timetable entry updated successfully.";
    } elseif ($success === "deleted") {
        $message = "Timetable entry deleted successfully.";
    }
}

// Initialize the variable used to store a timetable entry being edited.
$edit_entry = null;

// Check whether the user selected an entry for editing.
if (isset($_GET["edit"])) {

    // Retrieve the selected timetable entry ID.
    $timetable_id = (int)$_GET["edit"];

    // Prepare a query to retrieve the selected entry.
    // The Course Admin ID ensures the entry belongs to the logged-in admin.
    $stmt = $conn->prepare(
        "SELECT * FROM TIMETABLE_ENTRY
        WHERE timetable_id = ? AND course_admin_id = ?"
    );

    // Bind the timetable entry ID and Course Admin ID.
    $stmt->bind_param("ii", $timetable_id, $course_admin_id);
    $stmt->execute();

    // Retrieve the matching timetable record.
    $result = $stmt->get_result();
    $edit_entry = $result->fetch_assoc();

    // Close the database statement.
    $stmt->close();
}

// Retrieve all timetable entries belonging to the logged-in Course Admin.
$stmt = $conn->prepare(
    "SELECT * FROM TIMETABLE_ENTRY
    WHERE course_admin_id = ?
    ORDER BY FIELD(day_of_week,
    'Monday', 'Tuesday', 'Wednesday', 'Thursday',
    'Friday', 'Saturday', 'Sunday'), start_time"
);

// Bind the Course Admin ID to the query.
$stmt->bind_param("i", $course_admin_id);
$stmt->execute();

// Store the timetable records for display on the page.
$timetable_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Define the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Manage Timetable | Forgotten School Item Alert System</title>

    <!-- Load the system stylesheet. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Header containing the system branding and navigation links. -->
<header class="site-header">

    <div class="brand">
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation menu for Course Admin activities. -->
    <nav>
        <a href="course-admin-dashboard.php">Dashboard</a>
        <a href="manage-timetable.php">Manage Timetable</a>
        <a href="manage-items.php">Manage Items</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main page content. -->
<main class="container">

    <!-- Heading describing the timetable management page. -->
    <section class="page-heading">
        <p class="eyebrow">Course Administration</p>

        <h1>Manage Timetable Entries</h1>

        <p>Add, edit or delete class units and lesson times.</p>
    </section>

    <!-- Display a success message when an operation is completed. -->
    <?php if ($message !== ""): ?>
        <div class="card">
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
    <?php endif; ?>

    <!-- Display an error message when an operation fails. -->
    <?php if ($error !== ""): ?>
        <div class="card">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <!-- Form section used to add or edit timetable entries. -->
    <section class="card form-card">

        <h2>
            <!-- Change the heading depending on whether an entry is being edited. -->
            <?php echo $edit_entry ? "Edit Timetable Entry" : "Add Timetable Entry"; ?>
        </h2>

        <!-- Submit the timetable information to this page using POST. -->
        <form method="POST" action="manage-timetable.php">

            <!-- Hidden field identifies whether the form is adding or updating. -->
            <input
                type="hidden"
                name="action"
                value="<?php echo $edit_entry ? "update" : "add"; ?>"
            >

            <!-- Include the timetable ID when editing an existing entry. -->
            <?php if ($edit_entry): ?>
                <input
                    type="hidden"
                    name="timetable_id"
                    value="<?php echo (int)$edit_entry["timetable_id"]; ?>"
                >
            <?php endif; ?>

            <!-- Input field for the class unit name. -->
            <label for="class_unit">Class Unit</label>

            <input
                type="text"
                id="class_unit"
                name="class_unit"
                placeholder="Enter class unit"
                value="<?php echo htmlspecialchars($edit_entry["class_unit"] ?? ""); ?>"
                required
            >

            <!-- Dropdown menu for selecting the day of the week. -->
            <label for="day_of_week">Day of Week</label>

            <select id="day_of_week" name="day_of_week" required>

                <!-- Generate an option for each day in the days array. -->
                <?php foreach ($days as $day): ?>

                    <option
                        value="<?php echo $day; ?>"
                        <?php
                        // Select the existing day when editing an entry.
                        if (($edit_entry["day_of_week"] ?? "Monday") === $day) {
                            echo "selected";
                        }
                        ?>
                    >
                        <?php echo $day; ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <!-- Input field for the lesson starting time. -->
            <label for="start_time">Start Time</label>

            <input
                type="time"
                id="start_time"
                name="start_time"
                value="<?php echo htmlspecialchars($edit_entry["start_time"] ?? ""); ?>"
                required
            >

            <!-- Input field for the lesson ending time. -->
            <label for="end_time">End Time</label>

            <input
                type="time"
                id="end_time"
                name="end_time"
                value="<?php echo htmlspecialchars($edit_entry["end_time"] ?? ""); ?>"
                required
            >

            <!-- Button text changes depending on the current form action. -->
            <button class="button" type="submit">
                <?php echo $edit_entry ? "Update Timetable Entry" : "Add Timetable Entry"; ?>
            </button>

            <!-- Provide an option to cancel editing and return to the main page. -->
            <?php if ($edit_entry): ?>
                <a href="manage-timetable.php">Cancel Editing</a>
            <?php endif; ?>

        </form>

    </section>

    <!-- Section displaying all existing timetable entries. -->
    <section class="card">

        <h2>Existing Timetable Entries</h2>

        <!-- Check whether the Course Admin has any timetable entries. -->
        <?php if ($timetable_result->num_rows > 0): ?>

            <!-- Loop through and display each timetable entry. -->
            <?php while ($row = $timetable_result->fetch_assoc()): ?>

                <div class="card">

                    <!-- Display the class unit name. -->
                    <h3>
                        <?php echo htmlspecialchars($row["class_unit"]); ?>
                    </h3>

                    <!-- Display the day on which the class takes place. -->
                    <p>
                        <strong>Day:</strong>
                        <?php echo htmlspecialchars($row["day_of_week"]); ?>
                    </p>

                    <!-- Display the formatted lesson starting and ending times. -->
                    <p>
                        <strong>Time:</strong>
                        <?php echo htmlspecialchars(date("H:i", strtotime($row["start_time"]))); ?>
                        -
                        <?php echo htmlspecialchars(date("H:i", strtotime($row["end_time"]))); ?>
                    </p>

                    <!-- Link to open the selected timetable entry in edit mode. -->
                    <a
                        class="button"
                        href="manage-timetable.php?edit=<?php echo (int)$row["timetable_id"]; ?>"
                    >
                        Edit
                    </a>

                    <!-- Form used to delete the selected timetable entry. -->
                    <!-- The confirmation message helps prevent accidental deletion. -->
                    <form method="POST" action="manage-timetable.php"
                          onsubmit="return confirm('Are you sure you want to delete this timetable entry?');">

                        <!-- Hidden field identifies the delete action. -->
                        <input type="hidden" name="action" value="delete">

                        <!-- Hidden field identifies the timetable entry to delete. -->
                        <input
                            type="hidden"
                            name="timetable_id"
                            value="<?php echo (int)$row["timetable_id"]; ?>"
                        >

                        <!-- Button that submits the deletion request. -->
                        <button class="button" type="submit">
                            Delete
                        </button>

                    </form>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <!-- Message displayed when no timetable entries exist. -->
            <p>No timetable entries have been added yet.</p>

        <?php endif; ?>

    </section>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student Project</p>
</footer>

</body>
</html>

<?php
// Close the final database statement.
$stmt->close();

// Close the database connection.
$conn->close();
?>
