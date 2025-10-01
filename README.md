# Dialy-Flow-To-Do-App-
Daily Flow is a lightweight and user-friendly to-do app designed to make task management more engaging. Instead of just plain checklists, you can organize tasks with colors, helping you prioritize and visualize your day better. Whether it’s personal projects, study schedules, or work tasks, it keeps everything neat, simple, and colorful.

Database Setup Instructions
 Prerequisites
 • XAMPP installed (or any local server with MySQL/MariaDB)
 • phpMyAdmin access
 • The 
cl_db.sql file from this repository
 Method 1: Using phpMyAdmin (Recommended for Beginners)
 Step 1: Start XAMPP
 1. Open XAMPP Control Panel
 2. Start Apache and MySQL modules
 3. Wait until both show green "Running" status
 Step 2: Access phpMyAdmin
 1. Open your web browser
 2. Go to: 
http://localhost/phpmyadmin
 3. You should see the phpMyAdmin interface
 Step 3: Create the Database
 1. Click on "New" in the left sidebar
 2. Enter database name: 
cl_db
 3. Select collation: 
utf8_general_ci (or leave as default)
 4. Click "Create"
 Step 4: Import the SQL File
 1. Click on the 
cl_db database you just created (in left sidebar)
 2. Click the "Import" tab at the top
 3. Click "Choose File" button
 4. Navigate to and select the 
cl_db.sql file from this repository
 5. Scroll down and click "Go" button
 6. Wait for the import to complete
 7. You should see a success message: "Import has been successfully finished"
Step 5: Verify the Import
 1. Click on the 
cl_db database in the left sidebar
 2. You should see your tables listed:
 • lists
 • 
list_items
 • users
 3. Click on any table name to view its structure and data
 Method 2: Using Command Line (For Advanced Users)
 Step 1: Start MySQL
 bash
 # On Windows (XAMPP)
 cd C:\xampp\mysql\bin
 
 # On Mac/Linux
 # MySQL should already be in your PATH
 Step 2: Import the Database
 bash

 # Navigate to the directory containing the SQL file
 cd path/to/your/project/database

 # Import the SQL file
 mysql -u root -p < cl_db.sql
 When prompted, enter your MySQL root password (leave blank if no password is set).
 Alternative Command (Create database first):
bash

 # Login to MySQL
 mysql -u root -p

 # Inside MySQL prompt:
 CREATE DATABASE cl_db;
 USE cl_db;
 SOURCE path/to/cl_db.sql;
 EXIT;
 Method 3: Using MySQL Workbench
 Step 1: Open MySQL Workbench
 1. Launch MySQL Workbench
 2. Connect to your local MySQL server (usually 
Step 2: Create Database
 1. Click on "Create a new schema" button
 2. Name it: 
cl_db
 3. Click "Apply"
 Step 3: Import SQL File
 1. Go to Server → Data Import
 2. Select "Import from Self-Contained File"
 3. Browse and select the 
cl_db.sql file
 4. Under "Default Target Schema", select 
5. Click "Start Import"
 localhost:3306 )
 cl_db
 Configuration
 Update Database Connection in Your Code
 After importing the database, update your database connection settings in your PHP files:
php

 <?php
 $servername = "localhost";
 $username = "root";
 $password = ""; // Leave blank if no password
 $dbname = "cl_db";
 // Create connection
 $conn = new mysqli($servername, $username, $password, $dbname);
 // Check connection
 if ($conn->connect_error) {
 die("Connection failed: " . $conn->connect_error);
 }
 ?>


 Troubleshooting
 Error: "MySQL server has gone away"
 • Solution: The SQL file might be too large. Increase 
1. Open 
max_allowed_packet in MySQL configuration
 C:\xampp\mysql\bin\my.ini (Windows) or 
/etc/mysql/my.cnf (Linux/Mac)

 2. Add or modify: 
max_allowed_packet = 64M

 3. Restart MySQL in XAMPP

 Error: "Access denied for user 'root'@'localhost'"
 • Solution: Your MySQL root user might have a password
 • Try using password 
root or check your XAMPP MySQL password
 • Or reset MySQL password through XAMPP

 Error: "Table already exists"
 • Solution: The database already has tables with the same names
 • Drop the existing database: 
DROP DATABASE cl_db;
 • Then recreate and import again

 Import Stuck or Takes Too Long
• Solution:
 • Check your internet connection isn't interfering
 • Close other applications
 • Try command line method instead

 Error: "Unknown database 'cl_db'"
 • Solution: You need to create the database first before importing
 • Follow Step 3 in Method 1 to create the database
 Verifying Everything Works
 Test Database Connection
 Create a test PHP file (
 test_connection.php ) in your project root:
 php

 <?php
 $conn = new mysqli("localhost", "root", "", "cl_db");
 if ($conn->connect_error) {
 die("Connection failed: " . $conn->connect_error);
 }
 echo "Connected successfully to cl_db database!";
 // Test query
 $result = $conn->query("SHOW TABLES");
 echo "<br><br>Tables in database:<br>";
 while($row = $result->fetch_array()) {
 echo "- " . $row[0] . "<br>";
 }
 $conn->close();
 ?>

 Access it at: 
http://localhost/your-project-folder/test_connection.php
 Database Information
• Database Name: 
cl_db
 • Tables: 3
 • lists (3 rows)
 • 
list_items (4 rows)
 • users (3 rows)
 • Storage Engine: InnoDB
 • Character Set: utf8_general_ci
 • Total Size: ~112 KB
 Security Notes
 For Production/Live Servers:
 1. Create a new MySQL user (don't use root)
 2. Set a strong password
 3. Grant only necessary privileges
 4. Update your connection credentials in your application
 5. Never commit database credentials to GitHub
 
Additional Resources
  phpMyAdmin Documentation
  MySQL Documentation
  XAMPP FAQ
