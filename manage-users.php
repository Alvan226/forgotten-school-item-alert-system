
<?php
// Start the session to access the logged-in administrator's information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Only users with the Administrator role can access this page.
if (!isset($_SESSION["student_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

// Generate a CSRF protection token if one does not already exist.
// This token helps prevent unauthorized form submissions.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Variables used to display success messages and errors.
$message = "";
$error = "";

// Check whether a form has been submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve the CSRF token submitted with the form.
    $token = $_POST["csrf_token"] ?? "";

    // Compare the submitted token with the one stored in the session.
    // This helps verify that the request came from the system's own form.
    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        // Retrieve the action the administrator wants to perform.
        $action = $_POST["action"] ?? "";

        // ==========================================
        // CREATE COURSE ADMIN ACCOUNT
        // ==========================================

        if ($action === "create_course_admin") {

            // Retrieve and clean the information entered in the form.
            $full_name = trim($_POST["full_name"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $password = $_POST["password"] ?? "";
            $confirm_password = $_POST["confirm_password"] ?? "";

            // Ensure that all required fields have been completed.
            if ($full_name === "" || $email === "" ||
                $password === "" || $confirm_password === "") {

                $error = "Please fill in all the fields.";

            // Ensure the administrator's name does not exceed 100 characters.
            } elseif (strlen($full_name) > 100) {

                $error = "The full name is too long.";

            // Validate the email address and check its maximum length.
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                      strlen($email) > 100) {

                $error = "Please enter a valid email address.";

            // Require passwords to contain at least 8 characters.
            } elseif (strlen($password) < 8) {

                $error = "The password must contain at least 8 characters.";

            // Ensure that the password and confirmation match.
            } elseif ($password !== $confirm_password) {

                $error = "The passwords do not match.";

            } else {

                // Check whether the email already exists in either account table.
                // UNION combines matching results from both tables.
                $stmt = $conn->prepare(
                    "SELECT email FROM COURSE_ADMIN WHERE email = ?
                     UNION
                     SELECT email FROM STUDENT WHERE email = ?"
                );

                // Bind the email address to both parts of the query.
                $stmt->bind_param("ss", $email, $email);

                // Execute the query.
                $stmt->execute();

                // Retrieve any existing account with the same email.
                $existing_account = $stmt->get_result()->fetch_assoc();

                // Close the prepared statement.
                $stmt->close();

                // Prevent registration if the email is already being used.
                if ($existing_account) {

                    $error = "An account with this email address already exists.";

                } else {

                    // Hash the password securely before storing it in the database.
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Prepare an SQL statement to create the Course Admin account.
                    $stmt = $conn->prepare(
                        "INSERT INTO COURSE_ADMIN
                         (full_name, email, password_hash)
                         VALUES (?, ?, ?)"
                    );

                    // Bind the administrator's name, email and password hash.
                    $stmt->bind_param(
                        "sss",
                        $full_name,
                        $email,
                        $password_hash
                    );

                    // Execute the query and check whether the account was created.
                    if ($stmt->execute()) {

                        $message = "Course Admin account created successfully.";

                    } else {

                        $error = "Could not create the Course Admin account.";

                    }

                    // Close the prepared statement.
                    $stmt->close();
                }
            }

        // ==========================================
        // HANDLE ACCOUNT DELETION
        // ==========================================

        } elseif ($action === "delete_user") {

            // Retrieve the type and ID of the account selected for deletion.
            $user_type = $_POST["user_type"] ?? "";
            $user_id = (int)($_POST["user_id"] ?? 0);

            // Check whether a valid account ID was provided.
            if ($user_id <= 0) {

                $error = "Invalid account selected.";

            // ==========================================
            // DELETE STUDENT ACCOUNT
            // ==========================================

            } elseif ($user_type === "student") {

                // Retrieve the email address of the selected student.
                // The role condition ensures that only student accounts are selected.
                $stmt = $conn->prepare(
                    "SELECT email FROM STUDENT
                     WHERE student_id = ? AND role = 'student'"
                );

                // Bind the student ID to the query.
                $stmt->bind_param("i", $user_id);

                // Execute the query.
                $stmt->execute();

                // Retrieve the student's account information.
                $student = $stmt->get_result()->fetch_assoc();

                // Close the prepared statement.
                $stmt->close();

                // Check whether the selected student exists.
                if (!$student) {

                    $error = "Student account not found.";

                } else {

                    // Use a database transaction to group the deletion operations.
                    // This allows all changes to be reversed if an operation fails.
                    try {

                        // Start the database transaction.
                        $conn->begin_transaction();

                        // Delete checklist records belonging to the student.
                        $stmt = $conn->prepare(
                            "DELETE FROM CHECKLIST_STATUS WHERE student_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete the student's timetable assignments.
                        $stmt = $conn->prepare(
                            "DELETE FROM STUDENT_TIMETABLE WHERE student_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete session records associated with the student.
                        $stmt = $conn->prepare(
                            "DELETE FROM SESSION WHERE student_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete notifications belonging to the student.
                        $stmt = $conn->prepare(
                            "DELETE FROM NOTIFICATION WHERE student_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete password reset records associated with the student's email.
                        $stmt = $conn->prepare(
                            "DELETE FROM PASSWORD_RESET WHERE email = ?"
                        );
                        $stmt->bind_param("s", $student["email"]);
                        $stmt->execute();
                        $stmt->close();

                        // Finally, delete the student's main account record.
                        $stmt = $conn->prepare(
                            "DELETE FROM STUDENT
                             WHERE student_id = ? AND role = 'student'"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Save all the deletion operations permanently.
                        $conn->commit();

                        // Display a success message.
                        $message = "Student account deleted successfully.";

                    } catch (Throwable $e) {

                        // Reverse all database changes if an error occurs.
                        $conn->rollback();

                        // Display an error message.
                        $error = "Could not delete the student account.";

                    }
                }

            // ==========================================
            // DELETE COURSE ADMIN ACCOUNT
            // ==========================================

            } elseif ($user_type === "course_admin") {

                // Retrieve the email address of the selected Course Admin.
                $stmt = $conn->prepare(
                    "SELECT email FROM COURSE_ADMIN
                     WHERE course_admin_id = ?"
                );

                // Bind the Course Admin ID to the query.
                $stmt->bind_param("i", $user_id);

                // Execute the query.
                $stmt->execute();

                // Retrieve the administrator's account information.
                $admin = $stmt->get_result()->fetch_assoc();

                // Close the prepared statement.
                $stmt->close();

                // Check whether the selected Course Admin exists.
                if (!$admin) {

                    $error = "Course Admin account not found.";

                } else {

                    // Use a transaction to ensure related records are deleted together.
                    try {

                        // Start the database transaction.
                        $conn->begin_transaction();

                        // Delete checklist records linked to classes managed by this Course Admin.
                        $stmt = $conn->prepare(
                            "DELETE cs FROM CHECKLIST_STATUS cs
                             JOIN CLASS_ITEM_LINK cil
                                ON cs.link_id = cil.link_id
                             JOIN TIMETABLE_ENTRY t
                                ON cil.timetable_id = t.timetable_id
                             WHERE t.course_admin_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete student timetable assignments linked to the administrator's classes.
                        $stmt = $conn->prepare(
                            "DELETE st FROM STUDENT_TIMETABLE st
                             JOIN TIMETABLE_ENTRY t
                                ON st.timetable_id = t.timetable_id
                             WHERE t.course_admin_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete class-item links associated with the administrator's timetable entries.
                        $stmt = $conn->prepare(
                            "DELETE cil FROM CLASS_ITEM_LINK cil
                             JOIN TIMETABLE_ENTRY t
                                ON cil.timetable_id = t.timetable_id
                             WHERE t.course_admin_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete timetable entries created by the Course Admin.
                        $stmt = $conn->prepare(
                            "DELETE FROM TIMETABLE_ENTRY
                             WHERE course_admin_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Delete password reset records linked to the administrator's email.
                        $stmt = $conn->prepare(
                            "DELETE FROM PASSWORD_RESET WHERE email = ?"
                        );
                        $stmt->bind_param("s", $admin["email"]);
                        $stmt->execute();
                        $stmt->close();

                        // Finally, delete the Course Admin's account.
                        $stmt = $conn->prepare(
                            "DELETE FROM COURSE_ADMIN
                             WHERE course_admin_id = ?"
                        );
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $stmt->close();

                        // Save all the deletion operations permanently.
                        $conn->commit();

                        // Display a success message.
                        $message = "Course Admin account and associated timetable records deleted successfully.";

                    } catch (Throwable $e) {

                        // Reverse all database changes if an error occurs.
                        $conn->rollback();

                        // Display an error message.
                        $error = "Could not delete the Course Admin account.";

                    }
                }

            } else {

                // Reject requests containing an unsupported account type.
                $error = "Invalid account type.";

            }

        } else {

            // Display an error if an unsupported action was submitted.
            $error = "Invalid request.";

        }
    }
}

// ==========================================
// RETRIEVE REGISTERED USERS
// ==========================================

// Retrieve all registered students and arrange them alphabetically by name.
$students = $conn->query(
    "SELECT student_id, full_name, email
     FROM STUDENT
     WHERE role = 'student'
     ORDER BY full_name"
);

// Retrieve all registered Course Administrators and arrange them alphabetically.
$course_admins = $conn->query(
    "SELECT course_admin_id, full_name, email
     FROM COURSE_ADMIN
     ORDER BY full_name"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the webpage. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Manage Users | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet for the page design. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Main header containing the system branding and navigation links. -->
<header class="site-header">

    <!-- Display the system logo, name and tagline. -->
    <div class="brand">
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation menu available to the Administrator. -->
    <nav>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="reports.php">Reports</a>
        <a href="manage-users.php">Manage Users</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area containing the user management functions. -->
<main class="container">

    <!-- Introduction section explaining the purpose of this page. -->
    <section class="page-heading">

        <p class="eyebrow">Administrator</p>

        <h1>User Management</h1>

        <p>View, create and manage Students and Course Administrators.</p>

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


    <!-- ==========================================
         ADD COURSE ADMIN FORM
         ========================================== -->

    <section class="card">

        <h2>Add Course Administrator</h2>

        <p>Create a Course Admin account using the form below.</p>

        <!-- Form used by the Administrator to register a Course Admin. -->
        <form method="POST" action="manage-users.php">

            <!-- Hidden field containing the CSRF protection token. -->
            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <!-- Hidden field identifying the requested action. -->
            <input type="hidden" name="action"
                   value="create_course_admin">

            <!-- Input section for the Course Admin's full name. -->
            <div class="form-group">
                <label for="full_name">Full Name</label>

                <input type="text"
                       id="full_name"
                       name="full_name"
                       maxlength="100"
                       required>
            </div>

            <!-- Input section for the Course Admin's email address. -->
            <div class="form-group">
                <label for="email">Email Address</label>

                <input type="email"
                       id="email"
                       name="email"
                       maxlength="100"
                       required>
            </div>

            <!-- Input section for the new account password. -->
            <div class="form-group">
                <label for="password">Password</label>

                <input type="password"
                       id="password"
                       name="password"
                       minlength="8"
                       required>
            </div>

            <!-- Input section for confirming the password. -->
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>

                <input type="password"
                       id="confirm_password"
                       name="confirm_password"
                       minlength="8"
                       required>
            </div>

            <!-- Submit the form to create the Course Admin account. -->
            <button type="submit" class="button">
                Create Course Admin
            </button>

        </form>

    </section>


    <!-- ==========================================
         REGISTERED STUDENTS
         ========================================== -->

    <section class="card">

        <h2>Registered Students</h2>

        <!-- Check whether any student records were retrieved. -->
        <?php if ($students && $students->num_rows > 0): ?>

            <!-- Allow horizontal scrolling if the table is wider than the screen. -->
            <div style="overflow-x:auto;">

                <!-- Table displaying registered student information. -->
                <table>

                    <!-- Table column headings. -->
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <!-- Table body containing student records. -->
                    <tbody>

                        <!-- Loop through every registered student. -->
                        <?php while ($student = $students->fetch_assoc()): ?>

                            <tr>

                                <!-- Display the student's ID as an integer. -->
                                <td>
                                    <?php echo (int)$student["student_id"]; ?>
                                </td>

                                <!-- Display the student's name safely. -->
                                <td>
                                    <?php echo htmlspecialchars($student["full_name"]); ?>
                                </td>

                                <!-- Display the student's email safely. -->
                                <td>
                                    <?php echo htmlspecialchars($student["email"]); ?>
                                </td>

                                <td>

                                    <!-- Form used to delete the selected student account. -->
                                    <!-- The confirmation message helps prevent accidental deletion. -->
                                    <form method="POST"
                                          action="manage-users.php"
                                          onsubmit="return confirm('Are you sure you want to delete this student account and its related records?');">

                                        <!-- Include the CSRF protection token. -->
                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                        <!-- Identify the submitted operation as account deletion. -->
                                        <input type="hidden"
                                               name="action"
                                               value="delete_user">

                                        <!-- Specify that the selected account belongs to a student. -->
                                        <input type="hidden"
                                               name="user_type"
                                               value="student">

                                        <!-- Pass the ID of the student selected for deletion. -->
                                        <input type="hidden"
                                               name="user_id"
                                               value="<?php echo (int)$student["student_id"]; ?>">

                                        <!-- Button used to submit the student deletion request. -->
                                        <button type="submit" class="button">
                                            Delete Student
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <!-- Continue until all registered students have been displayed. -->
                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <!-- Display this message if no student accounts exist. -->
        <?php else: ?>

            <p>No students have registered yet.</p>

        <?php endif; ?>

    </section>


    <!-- ==========================================
         COURSE ADMINISTRATORS
         ========================================== -->

    <section class="card">

        <h2>Course Administrators</h2>

        <!-- Check whether any Course Admin records were retrieved. -->
        <?php if ($course_admins && $course_admins->num_rows > 0): ?>

            <!-- Allow horizontal scrolling if the table is wider than the screen. -->
            <div style="overflow-x:auto;">

                <!-- Table displaying registered Course Administrator information. -->
                <table>

                    <!-- Table column headings. -->
                    <thead>
                        <tr>
                            <th>Admin ID</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <!-- Table body containing Course Admin records. -->
                    <tbody>

                        <!-- Loop through every registered Course Administrator. -->
                        <?php while ($admin = $course_admins->fetch_assoc()): ?>

                            <tr>

                                <!-- Display the Course Admin's ID as an integer. -->
                                <td>
                                    <?php echo (int)$admin["course_admin_id"]; ?>
                                </td>

                                <!-- Display the administrator's name safely. -->
                                <td>
                                    <?php echo htmlspecialchars($admin["full_name"]); ?>
                                </td>

                                <!-- Display the administrator's email safely. -->
                                <td>
                                    <?php echo htmlspecialchars($admin["email"]); ?>
                                </td>

                                <td>

                                    <!-- Form used to delete the selected Course Admin account. -->
                                    <!-- The confirmation message explains which related records will also be removed. -->
                                    <form method="POST"
                                          action="manage-users.php"
                                          onsubmit="return confirm('Deleting this Course Admin will also remove their timetable entries and associated class-item and checklist records. Continue?');">

                                        <!-- Include the CSRF protection token. -->
                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                        <!-- Identify the submitted operation as account deletion. -->
                                        <input type="hidden"
                                               name="action"
                                               value="delete_user">

                                        <!-- Specify that the selected account is a Course Admin. -->
                                        <input type="hidden"
                                               name="user_type"
                                               value="course_admin">

                                        <!-- Pass the ID of the Course Admin selected for deletion. -->
                                        <input type="hidden"
                                               name="user_id"
                                               value="<?php echo (int)$admin["course_admin_id"]; ?>">

                                        <!-- Button used to submit the Course Admin deletion request. -->
                                        <button type="submit" class="button">
                                            Delete Course Admin
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <!-- Continue until all Course Administrators have been displayed. -->
                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <!-- Display this message if no Course Admin accounts exist. -->
        <?php else: ?>

            <p>No Course Administrators have been registered yet.</p>

        <?php endif; ?>

    </section>

</main>

<!-- Footer displayed at the bottom of the user management page. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student Project</p>
</footer>

</body>
</html>

<?php
// Close the database connection after completing the page operations.
$conn->close();
?>
