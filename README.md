
# Forgotten School Item Alert System

### Plan your day. Pack with confidence.

## 1. Project Overview

The Forgotten School Item Alert System is a web-based application developed to help students remember the school items they need for their daily classes.

The system uses students' timetables and the items required for each class to generate packing checklists and reminders. This helps students prepare for their lessons and reduces the chances of forgetting important school materials.

The application also provides administrative features for managing students, school items and timetable information.

## 2. Main Objectives

- Help students remember the school items required for their classes.
- Generate daily packing checklists based on students' timetables.
- Provide reminders for items that have not been packed.
- Allow students to monitor their packing progress.
- Allow administrators to manage system information.
- Improve students' daily preparation and organisation.

## 3. System Features

### Student Features
- Student registration and login.
- Student dashboard.
- Class selection and timetable access.
- Daily packing checklist.
- Ability to mark school items as packed.
- View required items for each class.
- View reminders and notifications.
- Password recovery.

### Administrator Features
- Administrator login.
- View system statistics.
- Manage student accounts.
- Manage school items.
- View system reports.

### Course Administrator Features
- Course administrator login.
- Manage timetable entries.
- Manage school items required for different classes.
- View relevant timetable information.

### Reminder and Notification Features
- Generate reminders for outstanding school items.
- Create in-app notifications.
- Display notifications to students.
- Automatically generate reminders using Windows Task Scheduler.

## 4. Technologies Used

The system was developed using the following technologies:

| Technology | Purpose |
|---|---|
| HTML | Structures the web pages. |
| CSS | Styles the user interface. |
| JavaScript | Adds client-side interactivity. |
| PHP | Handles server-side processing and system functionality. |
| MySQL | Stores and manages system data. |
| XAMPP | Provides the local development environment. |
| phpMyAdmin | Used to manage the MySQL database. |
| Git and GitHub | Used for version control and source code management. |

## 5. System Requirements

To run the system locally, you need:

- Windows operating system.
- XAMPP installed.
- Apache web server.
- MySQL database server.
- PHP 8.2 or a compatible version.
- A modern web browser.

## 6. Installation and Setup

Follow these steps to run the application locally.

### Step 1: Install XAMPP

Download and install XAMPP.

Start the Apache and MySQL services from the XAMPP Control Panel.

### Step 2: Copy the Project

Copy the project folder into the XAMPP `htdocs` directory.

Example:

`C:\xampp\htdocs\forgotten-school-item-alert`

### Step 3: Create the Database

1. Open your browser.
2. Visit `http://localhost/phpmyadmin`.
3. Create a database named:

   `forgotten_school_item_alert`

4. Import the project's database SQL file if one is provided.

### Step 4: Configure the Database Connection

Open:

`includes/db.php`

Check that the database connection settings match your local MySQL configuration.

The default XAMPP settings used by the project are:

- Host: localhost
- Username: root
- Password: Empty
- Database: forgotten_school_item_alert

### Step 5: Run the Application

Open your browser and visit:

`http://localhost/forgotten-school-item-alert/`

You can now access the system.

## 7. Automatic Reminder Setup

The system uses a PHP script to generate daily in-app reminders for outstanding school items.

The script is:

`scheduled-reminders.php`

Windows Task Scheduler can be configured to execute this script automatically once a day.

The PHP executable used by the local XAMPP installation is:

`C:\xampp\php\php.exe`

The script must be executed through the command line rather than directly through a web browser.

## 8. Database

The system uses a MySQL database named:

`forgotten_school_item_alert`

The database stores information relating to:

- Student accounts.
- Course administrators.
- Timetable entries.
- Student timetable selections.
- School items.
- Items required for each class.
- Checklist records.
- Notifications and reminders.

## 9. Security Features

The system includes several security measures:

- Password hashing during account registration.
- Session-based authentication.
- Role-based access control.
- Restricted access to administrator pages.
- Input handling and output escaping.
- Password recovery functionality.

## 10. Project Purpose

This project was developed as part of the Diploma in Business Information Technology (DBIT) programme.

It demonstrates the application of web development, database management, system analysis and software development concepts to solve a practical student organisation problem.

## 11. Developer

**Project:** Forgotten School Item Alert System

**Programme:** Diploma in Business Information Technology (DBIT)

**Development Environment:** XAMPP

**Database:** MySQL
