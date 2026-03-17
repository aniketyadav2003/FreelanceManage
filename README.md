<div align="center">
  <h1>🚀 FreelanceManage</h1>
  <p><strong>A Premium, White-Label Team Management & Task Collaboration SaaS Platform</strong></p>
</div>

---

## 📖 Overview

**FreelanceManage** is a modern, blazing-fast, and responsive web-based Team Management application. Built with a pristine dark-mode UI inspired by **Linear** and **Notion**, this system equips agencies, freelancers, and growing teams with a robust suite of project organization tools.

With fully customizable **White-Label Configuration**, dynamic **Role-Based Access Control (RBAC)**, Kanban task boards, and Google Meet integration, FreelanceManage is ready to be deployed instantly as an isolated team workspace or a scalable SaaS product.

---

## ✨ Features

- 🎨 **Premium Modern UI**: A sleek dark mode featuring glassmorphism, dynamic animations, and gorgeous typography (`Inter` font).
- ⚙️ **White-Label Ready**: Easily rebrand the platform! Super Admins can dynamically change the Product Name, Logos, Favicon, and global UI Primary Color directly from the settings panel.
- 📋 **Interactive Kanban Boards**: Drag-and-drop task management featuring To Do, In Progress, Review, and Completed columns.
- 💬 **Threaded Remarks (Nested Comments)**: Collaborate directly on task cards with fully recursive, hierarchical threaded commenting.
- 📅 **Integrated Calendar**: A beautiful FullCalendar integration mapping out strict deadlines alongside interactive **Click-to-Add Event** modals.
- 🎥 **Meeting Scheduler**: Book multi-participant meetings complete with agendas and instantly embeddable **Google Meet hyperlinks**.
- 🛡️ **Role-Based Access Control (RBAC)**: Comprehensive granular permission settings. Admins can limit who can assign tasks, view reports, or invite new teammates.
- 📊 **Real-Time Reports Dashboard**: Live analytics calculating pending vs. completed tasks and mapping team member productivity velocities.
- 🔔 **Activity Notifications**: Automated in-app alerts whenever tasks are assigned or meetings are scheduled.

---

## 🛠️ Tech Stack

- **Backend Logic**: PHP 8+ (PDO & Prepared Statements)
- **Database Architecture**: MySQL / MariaDB
- **Frontend Structural**: HTML5, Vanilla JavaScript
- **Styling**: Vanilla CSS (Responsive Variables, Flexbox/Grid, Glassmorphism)
- **Libraries/Integrations**: 
  - [FullCalendar.io](https://fullcalendar.io/) (Visual Timelines)
  - [FontAwesome 6](https://fontawesome.com/) (Icons)

---

## 🚀 Installation Guide

Getting FreelanceManage running locally or on a production server is incredibly straightforward.

### Prerequisites
- A web server running **PHP 8.0 or higher** (Apache, Nginx, XAMPP, Laragon, etc.)
- A **MySQL** or MariaDB driver/database.

### Step 1: Clone the Repository
```bash
git clone https://github.com/aniketyadav2003/FreelanceManage.git
cd FreelanceManage
```
Move the directory into your server's root web folder (e.g., `C:\xampp\htdocs\FreelanceManage` or `/var/www/html/FreelanceManage`).

### Step 2: Database Setup (phpMyAdmin)
1. Open **phpMyAdmin** (usually `http://localhost/phpmyadmin` if using XAMPP).
2. Go to the **Databases** tab, type `freelance_manage`, and click **Create** to make an empty database.
3. Select your newly created `freelance_manage` database from the left sidebar.
4. Click on the **Import** tab at the top.
5. Click **Choose File** and select the `database.sql` file located in the root of the project folder.
6. Scroll to the bottom and click **Import**. This script will automatically create all the essential tables (`users`, `tasks`, `meetings`, `settings`) and default permissions.

### Step 3: Configure Environment
1. Navigate to the `config/` folder.
2. Open `db.php` in your text editor.
3. Verify your database credentials matched your local/production server parameters:
   ```php
   $host = 'localhost';
   $db = 'freelance_manage';
   $user = 'root'; // UPDATE THIS
   $pass = '';     // UPDATE THIS
   ```
4. *Important Note on Base URL:* If your project lives in a subdirectory like `htdocs/FreelanceManage`, leave `define('BASE_URL', '/FreelanceManage');` as is. If you deploy it to a root domain (e.g., `app.domain.com`), update it to `define('BASE_URL', '');`.

### Step 4: Initial Setup Access
With the server running and database hooked up, navigate to:
`http://localhost/FreelanceManage/`

The system will detect there are zero registered users and will safely redirect you to **`setup.php`**. From there:
1. Create your master administrator account using a secure username, email, and password.
2. Click **Create Admin** 
3. Log in using your new credentials!

---

## 💎 White-Label Configuration

Once logged in as an Admin:
1. Expand the Sidebar and navigate to the **Administration > Settings** tab.
2. Under "White-Label Branding," dynamically update the **Product Name**, **Company**, and inject a custom Hex **Theme Primary Color**.
3. Upload custom SVG/PNG images replacing the default Rocket-Icon Logos and Favicons.
4. Hit **Save**. The entire SaaS interface globally rewrites itself to match your agency/brand requirements!

---

## 🔒 Security Best Practices

- **Password Storage**: Uses PHP's native `password_hash()` utilizing the bcrypt algorithm.
- **SQL Injection Prevention**: All queries employ strict PDO parameter binding & Prepared Statements. 
- **Role Scoping**: Access checks dynamically fire against session state identifiers (`isAdmin()`, `hasPermission()`).
- **File Upload Limits**: Ensure your `php.ini` configures `upload_max_filesize` securely (avoiding massive bulk payload attacks on the logo/favicon endpoints). Keep the `uploads/` folder execution restricted.

---

## 📜 License

Distributed under the MIT License. See `LICENSE` for more information.

---
<div align="center">
  <i>Built with ✨ & syntax for high-performing teams.</i>
</div>
