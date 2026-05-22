# Step-by-Step Setup Guide - College Event Management System (CEMS)

This guide provides instructions to deploy and host the **College Event Management System (CEMS)** on a local Windows environment using **XAMPP** or **WAMP** for your MCA Mini Project presentation and viva.

---

## 1. Prerequisites & Software Installation

To host and run CEMS, you require a local web server with PHP and MySQL support. 

### A. Download & Install XAMPP
1. Go to the [Apache Friends Website](https://www.apachefriends.org/) and download **XAMPP for Windows** (PHP version 8.0 or higher recommended).
2. Run the installer and proceed with the default setup (ensure **Apache** and **MySQL** components are checked).
3. Finish the installation (usually saved in `C:\xampp`).

*Note: If you are using WAMP, download it from the [WampServer Website](https://www.wampserver.com/en/) and install it in `C:\wamp64`.*

---

## 2. Deploying Project Source Files

1. Open your XAMPP installation directory: `C:\xampp\htdocs`.
2. Create a new subfolder named `cems`.
3. Copy **all files and folders** from your workspace (`c:\Users\DELL\OneDrive\Desktop\project 12`) directly into `C:\xampp\htdocs\cems\`.
4. Ensure the resulting path of critical files looks like this:
   - `C:\xampp\htdocs\cems\index.php`
   - `C:\xampp\htdocs\cems\config\db.php`
   - `C:\xampp\htdocs\cems\admin\dashboard.php`
   - `C:\xampp\htdocs\cems\uploads\` (This directory is where event banner uploads are saved)

---

## 3. Database Setup (MySQL & phpMyAdmin)

1. Open the **XAMPP Control Panel** from your Windows Start Menu.
2. Click the **Start** buttons next to **Apache** and **MySQL** components. Verify that their status indicators turn green.
3. Open your web browser and navigate to: [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/).
4. Create the Database:
   - Click the **New** tab on the left-side navigation panel.
   - Enter **Database name**: `cems_db`.
   - Set the collation to `utf8mb4_general_ci`.
   - Click **Create**.
5. Import Database Schema & Dummy Records:
   - Select the newly created `cems_db` from the left menu.
   - Click the **Import** tab on the top menu bar.
   - Click the **Choose File** / **Browse** button.
   - Select the database schema file located in: `C:\xampp\htdocs\cems\database\schema.sql`.
   - Scroll to the bottom of the import window and click the **Import** / **Go** button.
   - Wait for a confirmation message stating: *"Import has been successfully finished, X queries executed."*

---

## 4. Launching CEMS in your Browser

Once files are copied and database tables are imported, open your browser and navigate to the student-facing portal:
👉 **[http://localhost/cems/index.php](http://localhost/cems/index.php)**

To access the coordinator desk, navigate to:
👉 **[http://localhost/cems/admin/login.php](http://localhost/cems/admin/login.php)**

---

## 5. Pre-Populated Testing Credentials

For your viva presentation, you can log in instantly using these pre-populated DB accounts:

### A. Staff Coordinator (Admin Panel)
- **Portal Link**: [http://localhost/cems/admin/login.php](http://localhost/cems/admin/login.php)
- **Username**: `admin`
- **Password**: `admin123`

### B. Registered Student Accounts (Student Panel)
- **Portal Link**: [http://localhost/cems/login.php](http://localhost/cems/login.php)
- **Student 1**:
  - **Email**: `abhishek@cems.edu`
  - **Password**: `student123`
- **Student 2**:
  - **Email**: `priya@cems.edu`
  - **Password**: `student123`

---

## 6. Mini-Project Viva Demonstration Guidelines

To deliver a **"WOW"** presentation, follow this interaction path in front of the evaluators:

1. **Step 1: Discover Events**: Open [http://localhost/cems/](http://localhost/cems/) and show off the gorgeous responsive dashboard, light/dark mode toggling, search/filtering, and active live countdown timers.
2. **Step 2: Student Login**: Sign in as student `abhishek@cems.edu` (password `student123`). Show the personal dashboard profile page.
3. **Step 3: Book a Ticket**: Click an active event card (e.g. *TechVeda 2026*), show the dynamic seats remaining counter, and click **Book My Ticket**. Point out the dynamic confirmation showing email/SMS alerts simulated.
4. **Step 4: Present QR Ticket**: Open the digital ticket card, and display the beautiful QR scan pass. (Note the `qrious.js` library generating vector codes dynamically).
5. **Step 5: Gate Entry Verification (Admin Panel)**:
   - Log in to the Coordinator Panel (`admin` / `admin123`).
   - Navigate to the **Gate QR Scan** tab.
   - Under the *Viva Demo Simulation panel* on the right sidebar, click the simulated booking check-in string for Abhishek.
   - Point out the camera simulation scan animation, the immediate gate ticket verification, and highlight that the **Participation Certificate** is now automatically generated since attendance is logged.
6. **Step 6: Export Reports**: Go to **Attendance Reports** in the admin sidebar. Show the Excel Exporter generating local spreadsheets instantly, and click the PDF button to show clean landscape printing.
7. **Step 7: Download Certificate**: Return to the Student Dashboard profile, switch to the **Completed Events** tab, point out the green "Present" attendance badge, click **Download Certificate**, and show off the landscape merit certificate saving as a high-fidelity PDF!
