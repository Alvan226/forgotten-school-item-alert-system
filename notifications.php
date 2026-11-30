
<?php
// Start the session to access the currently logged-in student's details.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Check whether the user is logged in as a student.
// Users who are not students are redirected to the login page.
if (
    !isset($_SESSION["student_id"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

// Retrieve the ID of the currently logged-in student.
$student_id = $_SESSION["student_id"];

// SQL query to retrieve notifications belonging to the logged-in student.
// The LEFT JOIN statements retrieve the related school item name where available.
// Notifications are displayed from the newest to the oldest.
$sql = "SELECT
            n.notification_id,
            n.message,
            n.sent_at,
            n.delivery_status,
            s.item_name
        FROM NOTIFICATION n
        LEFT JOIN CLASS_ITEM_LINK cil
            ON n.link_id = cil.link_id
        LEFT JOIN SCHOOL_ITEM s
            ON cil.item_id = s.item_id
        WHERE n.student_id = ?
        ORDER BY n.sent_at DESC, n.notification_id DESC";

// Prepare the SQL statement to safely retrieve the student's notifications.
$stmt = $conn->prepare($sql);

// Stop execution if the SQL statement could not be prepared.
if (!$stmt) {
    die("Unable to load notifications.");
}

// Bind the student's ID to the query.
// The "i" indicates that the student ID is an integer.
$stmt->bind_param("i", $student_id);

// Execute the prepared SQL statement.
$stmt->execute();

// Retrieve the query results for display on the page.
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding to support different characters and symbols. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive on mobile phones and other screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the title displayed on the browser tab. -->
    <title>Notifications | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet containing the system's general styles. -->
    <link rel="stylesheet" href="css/style.css?v=4">

    <!-- Internal CSS used specifically to style the notifications page. -->
    <style>
        /* Set the page background using soft blue, purple and cyan gradients. */
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 10% 15%, rgba(59, 130, 246, 0.16), transparent 30%),
                radial-gradient(circle at 90% 85%, rgba(139, 92, 246, 0.16), transparent 30%),
                linear-gradient(135deg, #eff6ff, #f5f3ff, #ecfeff);
        }

        /* Style the main heading section of the notifications page. */
        .notification-header {
            margin: 35px 0;
            padding: 35px;
            border-radius: 22px;
            color: white;
            background: linear-gradient(120deg, #1e40af, #4f46e5, #7c3aed);
            box-shadow: 0 12px 30px rgba(49, 46, 129, 0.18);
        }

        /* Style the heading inside the notification header. */
        .notification-header h2 {
            color: white;
            font-size: 30px;
            margin: 0 0 12px;
        }

        /* Style the description inside the notification header. */
        .notification-header p {
            color: #e0e7ff;
            line-height: 1.7;
            margin: 0;
        }

        /* Style the small label above the main heading. */
        .notification-label {
            display: inline-block;
            padding: 7px 13px;
            margin-bottom: 14px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.17);
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Arrange notification cards in a two-column grid. */
        .notification-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin: 25px 0 40px;
        }

        /* Style each individual notification card. */
        .notification-card {
            padding: 25px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #ddd6fe;
            border-left: 6px solid #8b5cf6;
            box-shadow: 0 8px 22px rgba(30, 64, 175, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        /* Add a hover effect when the user moves the mouse over a card. */
        .notification-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(30, 64, 175, 0.13);
        }

        /* Style the title displaying the related school item. */
        .notification-card h3 {
            color: #312e81;
            font-size: 21px;
            margin: 0 0 15px;
        }

        /* Style the notification message text. */
        .notification-message {
            color: #475569;
            line-height: 1.8;
        }

        /* Style the date and time information. */
        .notification-date {
            color: #64748b;
            font-size: 14px;
            margin-top: 15px;
        }

        /* Style the notification delivery status label. */
        .notification-status {
            display: inline-block;
            margin-top: 12px;
            padding: 8px 13px;
            border-radius: 20px;
            background: #dcfce7;
            color: #15803d;
            font-size: 13px;
            font-weight: bold;
        }

        /* Style the section displayed when there are no notifications. */
        .empty-notifications {
            padding: 45px 25px;
            margin: 30px 0;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #ddd6fe;
            box-shadow: 0 8px 22px rgba(30, 64, 175, 0.08);
            text-align: center;
        }

        /* Increase the size of the empty notification icon. */
        .empty-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        /* Style the heading in the empty notification section. */
        .empty-notifications h3 {
            color: #3730a3;
            font-size: 24px;
        }

        /* Style the description in the empty notification section. */
        .empty-notifications p {
            color: #64748b;
            line-height: 1.7;
        }

        /* Adjust the page layout for smaller screens such as mobile phones. */
        @media (max-width: 700px) {

            /* Reduce the header spacing on smaller screens. */
            .notification-header {
                padding: 25px 20px;
                margin: 25px 0;
            }

            /* Reduce the main heading size on smaller screens. */
            .notification-header h2 {
                font-size: 24px;
            }

            /* Display notification cards in one column on smaller screens. */
            .notification-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<!-- Main header containing the system name and navigation links. -->
<header class="site-header">

    <!-- System branding section showing the logo and tagline. -->
    <div class="brand">
        <span class="brand-icon">FS</span>

        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Navigation links allowing students to move between system pages. -->
    <nav aria-label="Main navigation">
        <a href="student-dashboard.php">Dashboard</a>
        <a href="timetable.php">Timetable</a>
        <a href="items.php">School Items</a>
        <a href="checklist.php">Daily Checklist</a>
        <a href="reminders.php">Reminders</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<!-- Main content area containing the student's notifications. -->
<main class="container">

    <!-- Introduction section explaining the purpose of notifications. -->
    <section class="notification-header">

        <span class="notification-label">STAY UPDATED</span>

        <h2>🔔 My Notifications</h2>

        <p>
            Keep track of your school item reminders and updates.
            Check your notifications regularly so you are always prepared.
        </p>

    </section>

    <!-- Heading and description for the notification list. -->
    <h2>Your Recent Notifications</h2>

    <p>Here are the reminders and updates sent to your account.</p>

    <!-- Check whether the database returned any notifications. -->
    <?php if ($result->num_rows > 0): ?>

        <!-- Container holding all notification cards. -->
        <div class="notification-list">

            <!-- Loop through each notification retrieved from the database. -->
            <?php while ($row = $result->fetch_assoc()): ?>

                <!-- Display one notification inside an article card. -->
                <article class="notification-card">

                    <!-- Display the school item name associated with the notification. -->
                    <h3>
                        🔔
                        <?php echo htmlspecialchars(
                            $row["item_name"] ?? "School Item Reminder",
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </h3>

                    <!-- Display the notification message.
                         htmlspecialchars() helps prevent HTML or script injection. -->
                    <p class="notification-message">
                        <?php echo htmlspecialchars(
                            $row["message"] ?? "",
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </p>

                    <!-- Display the date and time when the notification was created. -->
                    <p class="notification-date">
                        <strong>📅 Date:</strong>

                        <?php echo htmlspecialchars(
                            $row["sent_at"] ?? "Not available",
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </p>

                    <!-- Display the delivery status of the notification. -->
                    <span class="notification-status">
                        Status:
                        <?php echo htmlspecialchars(
                            $row["delivery_status"] ?? "Pending",
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </span>

                </article>

            <!-- Continue displaying notifications until all records are processed. -->
            <?php endwhile; ?>

        </div>

    <!-- Display this section if the student has no notifications. -->
    <?php else: ?>

        <section class="empty-notifications">

            <!-- Icon indicating that the notification list is empty. -->
            <div class="empty-icon">📭</div>

            <h3>No notifications yet</h3>

            <p>
                You will see your school item reminders and updates here
                whenever new notifications are created.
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
