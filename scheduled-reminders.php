
<?php

// --------------------------------------------------
// COMMAND-LINE ACCESS RESTRICTION
// --------------------------------------------------

// This script must only run through the command line.
// Windows Task Scheduler executes it automatically.
if (PHP_SAPI !== 'cli') {

    // Return HTTP status code 403 if someone tries to
    // access the script directly through a web browser.
    http_response_code(403);

    // Stop the script and display an access-denied message.
    exit("Access denied.");
}

// Include the database connection file.
// __DIR__ ensures the correct directory is used.
require_once __DIR__ . '/includes/db.php';

// --------------------------------------------------
// GENERATE DAILY REMINDERS
// --------------------------------------------------

// Generate in-app notifications for students who have
// outstanding school items required for their classes today.
$sql = "
    INSERT IGNORE INTO NOTIFICATION
        (
            student_id,
            link_id,
            reminder_date,
            message,
            sent_at,
            delivery_status
        )

    SELECT
        st.student_id,
        cil.link_id,
        CURDATE(),

        CONCAT(
            'Reminder: Pack ',
            s.item_name,
            ' for ',
            t.class_unit,
            ' today. Class starts at ',
            TIME_FORMAT(t.start_time, '%h:%i %p'),
            '.'
        ),

        NOW(),
        'sent'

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

    WHERE t.day_of_week = DAYNAME(CURDATE())
        AND COALESCE(cs.is_packed, 0) = 0
";

// --------------------------------------------------
// EXECUTE THE REMINDER GENERATION QUERY
// --------------------------------------------------

// Execute the SQL statement to create notifications.
if ($conn->query($sql)) {

    // Get the number of notification records created.
    $created = $conn->affected_rows;

    // Display a success message in the command-line output.
    echo "Automatic reminder process completed successfully.\n";

    // Display the number of new notifications generated.
    echo "New notifications created: " . $created . "\n";

} else {

    // Display an error message if reminder generation fails.
    echo "Reminder generation failed.\n";

    // Display the database error to help identify the problem.
    echo "Database error: " . $conn->error . "\n";
}

// Close the database connection after processing reminders.
$conn->close();

?>
