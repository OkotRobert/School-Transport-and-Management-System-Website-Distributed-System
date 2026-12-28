# School Transport Management System (STMS) – Web Portal

## Overview
The web-based administrative portal for the School Transport Management System (STMS). Built with PHP, MySQL, HTML, and CSS, this web application provides school administrators with a centralized dashboard to manage transport routes, intermediate bus stops, student enrollments, vehicle fleets, payments, and daily trip boarding logs.

## Key Features
* **User Authentication & Dashboard:** Secure login/registration (`login.php`, `register.php`) and central overview (`dashboard.php`).
* **Route & Stop Administration:** Create, edit, and manage school bus routes and intermediate stops (`manage_routes.php`, `edit_route.php`, `manage_stops.php`).
* **Student Transport Registry:** Enroll and manage students assigned to transport routes (`manage_students.php`).
* **Vehicle Fleet & Crew Assignments:** Track buses, edit vehicle details, and manage assignments (`manage_vehicles.php`, `edit_vehicle.php`, `assignments.php`).
* **Payments & Daily Trip Logs:** Record transport fee payments (`payments.php`) and track daily student boarding logs (`trip_logs.php`, `trip_process.php`).

## Technologies Used
* **Backend:** PHP
* **Frontend:** HTML5, CSS3 (`style.css`)
* **Database:** MySQL (`db.php`)

## How to Run Locally
1. Copy the `my_web_project` folder into your local server directory (`C:\xampp\htdocs\`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import the database schema in **phpMyAdmin** and verify your database connection settings in `db.php`.
4. Open `http://localhost/my_web_project/login.php` in your browser.
