
<?php
// Start the session to access the logged-in Course Admin's details.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only Course Admins are allowed to access this page.
if (
    !isset($_SESSION["course_admin_id"]) ||
    ($_SESSION["role"] ?? "") !== "course_admin"
) {
    // Redirect users who are not Course Admins to the login page.
    header("Location: login.php");
    exit();
}

// Store the ID of the currently logged-in Course Admin.
$admin_id = $_SESSION["course_admin_id"];

// Variables used to display success and error messages.
$message = "";
$error = "";

// Check whether the form has been submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve and clean the submitted form information.
    $timetable_id = (int)($_POST["timetable_id"] ?? 0);
    $item_name = trim($_POST["item_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    // Check that a class and item name have been provided.
    if ($timetable_id <= 0 || $item_name === "") {

        $error = "Please select a class and enter an item name.";

    } else {

        // Confirm that the selected class belongs to this Course Admin.
        $check = $conn->prepare(
            "SELECT timetable_id
             FROM TIMETABLE_ENTRY
             WHERE timetable_id = ? AND course_admin_id = ?"
        );

        // Supply the class ID and Course Admin ID to the query.
        $check->bind_param("ii", $timetable_id, $admin_id);
        $check->execute();

        // Retrieve the result of the class ownership check.
        $class_result = $check->get_result();

        // Reject the selection if the class does not belong to this admin.
        if ($class_result->num_rows !== 1) {

            $error = "Invalid class selection.";

        } else {

            // Insert the new school item into the SCHOOL_ITEM table.
            $stmt = $conn->prepare(
                "INSERT INTO SCHOOL_ITEM (item_name, description)
                 VALUES (?, ?)"
            );

            // Bind the item name and description to the query.
            $stmt->bind_param("ss", $item_name, $description);

            // Execute the query to create the school item.
            if ($stmt->execute()) {

                // Get the ID of the newly created item.
                $item_id = $conn->insert_id;

                // Prepare a query to associate the item with the selected class.
                $link = $conn->prepare(
                    "INSERT INTO CLASS_ITEM_LINK (timetable_id, item_id)
                     VALUES (?, ?)"
                );

                // Bind the class ID and item ID to the query.
                $link->bind_param("ii", $timetable_id, $item_id);

                // Execute the query to assign the item to the class.
                if ($link->execute()) {
                    $message = "Required item added successfully!";
                } else {
                    $error = "The item was created but could not be assigned.";
                }

                // Close the class-item linking statement.
                $link->close();

            } else {
                // Display an error if the school item could not be created.
                $error = "Unable to add the item.";
            }

            // Close the school item insertion statement.
            $stmt->close();
        }

        // Close the class ownership verification statement.
        $check->close();
    }
}

// Retrieve all classes belonging to the logged-in Course Admin.
$class_stmt = $conn->prepare(
    "SELECT timetable_id, class_unit, day_of_week, start_time
     FROM TIMETABLE_ENTRY
     WHERE course_admin_id = ?
     ORDER BY class_unit, day_of_week"
);

// Bind the Course Admin ID to the query.
$class_stmt->bind_param("i", $admin_id);
$class_stmt->execute();

// Store the retrieved classes for display in the form.
$classes = $class_stmt->get_result();

// Retrieve the school items assigned to this Course Admin's classes.
$item_stmt = $conn->prepare(
    "SELECT
        s.item_name,
        s.description,
        t.class_unit,
        t.day_of_week
     FROM CLASS_ITEM_LINK l
     JOIN SCHOOL_ITEM s ON l.item_id = s.item_id
     JOIN TIMETABLE_ENTRY t ON l.timetable_id = t.timetable_id
     WHERE t.course_admin_id = ?
     ORDER BY t.class_unit, s.item_name"
);

// Bind the Course Admin ID to the query.
$item_stmt->bind_param("i", $admin_id);
$item_stmt->execute();

// Store the retrieved items for display in the table.
$items = $item_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Define the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Manage Class Items</title>

    <!-- Load the system's CSS and JavaScript files. -->
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
</head>

<body>

<!-- Header containing the system name and navigation links. -->
<header class="site-header">

    <div class="brand">
        <span class="brand-icon">FS</span>
        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links for the Course Admin. -->
    <nav>
        <a href="course-admin-dashboard.php">Dashboard</a>
        <a href="manage-timetable.php">Timetable</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main section containing the page content. -->
<main class="container">

    <!-- Page heading and a short explanation of the page's purpose. -->
    <section class="page-heading">
        <p class="eyebrow">Course Admin</p>
        <h1>Manage Required Class Items</h1>

        <p>
            Add the school items students need to bring
            for their respective classes.
        </p>
    </section>

    <!-- Display a success message after an item is added successfully. -->
    <?php if ($message !== ""): ?>
        <p style="color: green;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <!-- Display an error message if an operation fails. -->
    <?php if ($error !== ""): ?>
        <p style="color: red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <!-- Form section for adding a required school item. -->
    <section class="card">

        <h2>Add Required Item</h2>

        <!-- Submit the item details to this same page using POST. -->
        <form method="POST" action="manage-items.php">

            <label for="timetable_id">Select Class:</label>

            <!-- Display classes belonging to the logged-in Course Admin. -->
            <select name="timetable_id" id="timetable_id" required>

                <option value="">Choose a class</option>

                <!-- Loop through the available classes and create dropdown options. -->
                <?php while ($class = $classes->fetch_assoc()): ?>

                    <option value="<?php echo $class["timetable_id"]; ?>">
                        <?php
                        // Display the class unit, day and starting time.
                        echo htmlspecialchars(
                            $class["class_unit"] . " - " .
                            $class["day_of_week"] . " - " .
                            $class["start_time"]
                        );
                        ?>
                    </option>

                <?php endwhile; ?>

            </select>

            <br><br>

            <!-- Input field for the name of the required item. -->
            <label for="item_name">Item Name:</label>

            <input
                type="text"
                name="item_name"
                id="item_name"
                placeholder="e.g. Mathematics Textbook"
                required
            >

            <br><br>

            <!-- Text area for providing additional item information. -->
            <label for="description">Description:</label>

            <textarea
                name="description"
                id="description"
                placeholder="Describe the required item"
            ></textarea>

            <br><br>

            <!-- Button used to submit the new required item. -->
            <button type="submit">Add Required Item</button>

        </form>

    </section>

    <!-- Section displaying items already assigned to classes. -->
    <section class="card">

        <h2>Items Assigned to Classes</h2>

        <!-- Check whether any assigned items were retrieved. -->
        <?php if ($items->num_rows > 0): ?>

            <!-- Table displaying the assigned class items. -->
            <table>

                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Day</th>
                        <th>Required Item</th>
                        <th>Description</th>
                    </tr>
                </thead>

                <tbody>

                    <!-- Loop through the assigned items and display each record. -->
                    <?php while ($item = $items->fetch_assoc()): ?>

                        <tr>
                            <!-- Display the class unit. -->
                            <td>
                                <?php echo htmlspecialchars($item["class_unit"]); ?>
                            </td>

                            <!-- Display the day of the class. -->
                            <td>
                                <?php echo htmlspecialchars($item["day_of_week"]); ?>
                            </td>

                            <!-- Display the required school item. -->
                            <td>
                                <?php echo htmlspecialchars($item["item_name"]); ?>
                            </td>

                            <!-- Display the item description, or an empty value if unavailable. -->
                            <td>
                                <?php echo htmlspecialchars($item["description"] ?? ""); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <!-- Display this message when no items have been assigned. -->
            <p>No required items have been assigned yet.</p>

        <?php endif; ?>

    </section>

    <!-- Link for returning to the Course Admin dashboard. -->
    <p>
        <a href="course-admin-dashboard.php">← Back to Dashboard</a>
    </p>

</main>

<!-- Footer displayed at the bottom of the page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>

<?php
// Close the database statements after displaying the page.
$class_stmt->close();
$item_stmt->close();

// Close the database connection.
$conn->close();
?>
