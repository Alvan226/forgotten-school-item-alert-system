
<?php
// Start the session to access the logged-in student's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only logged-in students are allowed to access this page.
if (!isset($_SESSION["student_id"]) || $_SESSION["role"] !== "student") {
    header("Location: login.php");
    exit();
}

// Get the ID of the currently logged-in student.
$student_id = (int) $_SESSION["student_id"];

// Variables used to display success or error messages.
$message = "";
$message_type = "";

// Generate a CSRF token if one does not already exist.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Check whether the student has submitted the class selection form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify the submitted CSRF token.
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } else {

        // Get the selected timetable IDs from the submitted form.
        $selected_ids = $_POST["classes"] ?? [];

        // Ensure the submitted selections are in array format.
        if (!is_array($selected_ids)) {
            $selected_ids = [];
        }

        // Convert submitted values into positive integers and remove duplicates.
        $selected_ids = array_unique(
            array_filter(
                array_map('intval', $selected_ids),
                fn($id) => $id > 0
            )
        );

        try {
            // Start a database transaction.
            $conn->begin_transaction();

            // Store valid timetable IDs retrieved from the database.
            $valid_ids = [];

            // Check the database if at least one class was selected.
            if (!empty($selected_ids)) {

                // Create placeholders for the prepared SQL statement.
                $placeholders = implode(
                    ",",
                    array_fill(0, count($selected_ids), "?")
                );

                // Create the parameter types string.
                $types = str_repeat("i", count($selected_ids));

                // Retrieve timetable entries that exist in the database.
                $stmt = $conn->prepare(
                    "SELECT timetable_id
                     FROM TIMETABLE_ENTRY
                     WHERE timetable_id IN ($placeholders)"
                );

                // Bind the selected timetable IDs.
                $stmt->bind_param($types, ...$selected_ids);

                // Execute the query.
                $stmt->execute();

                // Retrieve the matching records.
                $result = $stmt->get_result();

                // Store valid timetable IDs.
                while ($row = $result->fetch_assoc()) {
                    $valid_ids[] = (int) $row["timetable_id"];
                }

                $stmt->close();
            }

            // Remove previous selections that are no longer selected.
            if (!empty($valid_ids)) {

                // Create placeholders for the valid selected IDs.
                $placeholders = implode(
                    ",",
                    array_fill(0, count($valid_ids), "?")
                );

                // Create the parameter types string.
                $types = "i" . str_repeat("i", count($valid_ids));

                // Delete selections that are no longer included.
                $stmt = $conn->prepare(
                    "DELETE FROM STUDENT_TIMETABLE
                     WHERE student_id = ?
                     AND timetable_id NOT IN ($placeholders)"
                );

                // Combine the student ID and selected timetable IDs.
                $params = array_merge([$student_id], $valid_ids);

                // Bind the parameters.
                $stmt->bind_param($types, ...$params);

                // Execute the deletion.
                $stmt->execute();

                $stmt->close();

            } else {

                // Remove all previous selections if no valid classes remain.
                $stmt = $conn->prepare(
                    "DELETE FROM STUDENT_TIMETABLE
                     WHERE student_id = ?"
                );

                $stmt->bind_param("i", $student_id);

                $stmt->execute();
                $stmt->close();
            }

            // Add newly selected classes to the student's timetable.
            foreach ($valid_ids as $timetable_id) {

                // Check whether the student has already selected this class.
                $stmt = $conn->prepare(
                    "SELECT assignment_id
                     FROM STUDENT_TIMETABLE
                     WHERE student_id = ?
                     AND timetable_id = ?
                     LIMIT 1"
                );

                $stmt->bind_param("ii", $student_id, $timetable_id);

                // Execute the query and check whether the assignment exists.
                $stmt->execute();
                $exists = $stmt->get_result()->num_rows > 0;

                $stmt->close();

                // Insert the class only if it has not already been selected.
                if (!$exists) {

                    // Create a new student timetable assignment.
                    $stmt = $conn->prepare(
                        "INSERT INTO STUDENT_TIMETABLE
                         (student_id, timetable_id, assigned_at)
                         VALUES (?, ?, NOW())"
                    );

                    $stmt->bind_param("ii", $student_id, $timetable_id);

                    $stmt->execute();
                    $stmt->close();
                }
            }

            // Save all database changes.
            $conn->commit();

            // Display a success message.
            $message = "Your class selections have been saved successfully!";
            $message_type = "success";

        } catch (Exception $e) {

            // Undo database changes if an error occurs.
            $conn->rollback();

            // Display a general error message.
            $message = "Unable to save your selections. Please try again.";
            $message_type = "error";
        }
    }
}

// Retrieve all available timetable entries and check which
// classes the current student has already selected.
$sql = "
    SELECT
        t.timetable_id,
        t.class_unit,
        t.day_of_week,
        t.start_time,
        t.end_time,
        ca.full_name AS admin_name,
        CASE
            WHEN st.assignment_id IS NOT NULL THEN 1
            ELSE 0
        END AS is_selected

    FROM TIMETABLE_ENTRY t

    LEFT JOIN COURSE_ADMIN ca
        ON t.course_admin_id = ca.course_admin_id

    LEFT JOIN STUDENT_TIMETABLE st
        ON t.timetable_id = st.timetable_id
        AND st.student_id = ?

    ORDER BY
        FIELD(
            t.day_of_week,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ),
        t.start_time
";

// Prepare the timetable retrieval query.
$stmt = $conn->prepare($sql);

// Attach the current student's ID to the query.
$stmt->bind_param("i", $student_id);

// Execute the query and retrieve the available classes.
$stmt->execute();
$classes = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Browser tab title. -->
    <title>Select Classes | Forgotten School Item Alert System</title>

    <!-- Load the system stylesheet and JavaScript file. -->
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>

<body>

<!-- Main header containing the system branding and navigation. -->
<header class="site-header">

    <div class="brand">

        <!-- System icon. -->
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>

    </div>

    <!-- Navigation links available to the student. -->
    <nav aria-label="Main navigation">
        <a href="student-dashboard.php">Dashboard</a>
        <a href="timetable.php">My Timetable</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main page content. -->
<main class="container">

    <!-- Page heading and explanation. -->
    <section class="page-heading">

        <p class="eyebrow">Student classes</p>

        <h1>Select My Classes</h1>

        <p>
            Choose the classes you attend. Your timetable and school
            item requirements will be based on your selections.
        </p>

    </section>

    <!-- Display a success or error message when available. -->
    <?php if ($message !== ""): ?>
        <div class="<?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Form used to select or update classes. -->
    <form method="POST" action="select-classes.php">

        <!-- Hidden field containing the CSRF security token. -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
        >

        <!-- Check whether timetable entries are available. -->
        <?php if ($classes->num_rows > 0): ?>

            <!-- Display available classes using a card layout. -->
            <div class="grid">

                <!-- Display each available timetable entry. -->
                <?php while ($class = $classes->fetch_assoc()): ?>

                    <label class="card">

                        <!-- Checkbox used to select or deselect a class. -->
                        <input
                            type="checkbox"
                            name="classes[]"
                            value="<?php echo (int) $class["timetable_id"]; ?>"
                            <?php echo $class["is_selected"] ? "checked" : ""; ?>
                        >

                        <!-- Display the class or unit name. -->
                        <strong>
                            <?php echo htmlspecialchars($class["class_unit"]); ?>
                        </strong>

                        <!-- Display the day on which the class takes place. -->
                        <p>
                            Day:
                            <?php echo htmlspecialchars($class["day_of_week"]); ?>
                        </p>

                        <!-- Display the class starting and ending times. -->
                        <p>
                            Time:
                            <?php echo htmlspecialchars(date("g:i A", strtotime($class["start_time"]))); ?>
                            -
                            <?php echo htmlspecialchars(date("g:i A", strtotime($class["end_time"]))); ?>
                        </p>

                        <!-- Display the responsible Course Admin. -->
                        <small class="muted">
                            Course Admin:
                            <?php echo htmlspecialchars($class["admin_name"] ?? "Not specified"); ?>
                        </small>

                        <!-- Show a status label for selected classes. -->
                        <?php if ($class["is_selected"]): ?>
                            <p><span class="status">Selected</span></p>
                        <?php endif; ?>

                    </label>

                <?php endwhile; ?>

            </div>

            <!-- Submit the student's class selections. -->
            <button type="submit" class="button">
                Save My Classes
            </button>

        <?php else: ?>

            <!-- Display a message when no timetable entries exist. -->
            <div class="card">

                <h2>No classes available yet</h2>

                <p>
                    Your Course Admin has not added any timetable entries.
                    Please check again later.
                </p>

            </div>

        <?php endif; ?>

    </form>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>

<?php
// Close the timetable retrieval statement.
$stmt->close();
?>
