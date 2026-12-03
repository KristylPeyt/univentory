# UniVentory

### University Event and Activity Management System

UniVentory is a web-based campus management system designed to simplify the organization, publication, monitoring, and participation of university events and activities.

The system provides a centralized platform where students, faculty members, and administrators can manage campus activities through an organized, secure, and user-friendly interface.

## System Objectives

- Centralize university events, activities, and announcements.
- Simplify event registration and attendance monitoring.
- Streamline venue requests and administrative approvals.
- Improve communication within the university community.
- Provide data-driven insights into campus participation.
- Enhance the overall campus experience through digital solutions.

## System Features

### Student Portal

- Account registration with school ID verification
- Secure login and password recovery
- Events and activities exploration
- Interactive campus calendar
- Event-specific registration
- Personal digital student ID and QR code
- QR-based attendance monitoring
- Payment receipt submission
- Attendance history
- Event feedback and reviews
- Event reporting
- Campus announcements and notifications
- Campus Help assistant

### Faculty Portal

- Event and activity management
- Venue request submission
- Event poster management
- Event registration monitoring
- QR code attendance scanner
- Manual student check-in
- Payment receipt verification
- Event analytics and attendance reports
- Student feedback monitoring
- Faculty profile management
- Notifications and reminders

### Administrator Portal

- Student and faculty account verification
- Faculty account management
- Event and venue request approvals
- Event and activity management
- Campus announcement publishing
- Audience and department-based publication
- Event post moderation
- Payment verification
- Feedback and report management
- Campus-wide data analytics
- Administrative monitoring

## System Workflow

1. Students and faculty members register their accounts.
2. Administrators verify account information and assign appropriate access.
3. Faculty members submit event or activity requests.
4. Administrators review and approve eligible requests.
5. Approved events become available to their intended audience.
6. Students register for specific events.
7. For paid events, students submit payment receipts for verification.
8. Faculty members scan the personal QR codes of registered students to record attendance.
9. Students can review their attendance history and provide event feedback.
10. Faculty members and administrators monitor participation through analytics.

## Technologies Used

| Technology | Purpose |
|---|---|
| CodeIgniter 4 | Backend framework |
| PHP | Server-side programming |
| MySQL / MariaDB | Database management |
| HTML5 | Web page structure |
| CSS3 | User interface design |
| JavaScript | Interactive functionality |
| jsQR | QR code scanning |
| Composer | PHP dependency management |
| Gmail SMTP | Email-based password recovery |
| XAMPP | Local development environment |
| Git and GitHub | Version control |

## User Interface Design

UniVentory follows a modern, professional steel blue design system focused on usability, accessibility, consistency, and learnability.

| Color | Hex Code |
|---|---|
| Primary Steel Blue | `#4A7796` |
| Deep Steel Blue | `#34566F` |
| Dark Slate Blue | `#263D50` |
| Soft Steel Blue | `#E8F0F5` |
| Ice Gray | `#F4F7FA` |
| Powder Blue | `#A9C0D1` |
| White | `#FFFFFF` |
| Primary Text | `#111111` |

The interface includes responsive layouts, consistent buttons, readable typography, organized forms, interactive calendars, and accessible navigation.

## Installation and Setup

### Requirements

- PHP 8.3 or a compatible version
- Composer
- MySQL or MariaDB
- XAMPP or an equivalent local server
- Git

### Installation

1. Clone this repository using its GitHub repository URL.

2. Open the project directory.

3. Install the required dependencies:

   ```bash
   composer install
   ```

4. Copy the provided `env` file and rename the copy to `.env`.

5. Configure the application environment:

   ```ini
   CI_ENVIRONMENT = development

   app.baseURL = 'http://localhost:8080/'
   ```

6. Create a local database named `univentory_db` and configure the database connection:

   ```ini
   database.default.hostname = localhost
   database.default.database = univentory_db
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   database.default.port = 3307
   ```

   Adjust the database credentials and port according to your local environment.

7. Run the database migrations:

   ```bash
   php spark migrate
   ```

8. Configure the required application secrets and SMTP credentials in your local `.env` file.

9. Start the development server:

   ```bash
   php spark serve
   ```

10. Open the application in your browser:

    `http://localhost:8080`

## Project Structure

```text
UniVentory/
├── app/
│   ├── Config/
│   ├── Controllers/
│   ├── Database/
│   │   ├── Migrations/
│   │   └── Seeds/
│   ├── Filters/
│   ├── Models/
│   └── Views/
├── public/
│   ├── assets/
│   ├── css/
│   ├── js/
│   └── index.php
├── writable/
├── composer.json
├── env
├── spark
└── README.md
```

## Security and Data Privacy

The system incorporates account verification, role-based access control, CSRF protection, password hashing, input validation, and event-specific attendance validation.

Sensitive information, including database credentials, SMTP credentials, school ID images, payment receipts, and application secrets, must not be committed to the repository.

## Project Status

Under active development and testing.

UniVentory continues to improve its functionality, database integration, user experience, accessibility, and overall system reliability.

## Acknowledgments

Developed as an academic project to support efficient university event management and improve communication, participation, and engagement within the campus community.

---

**UniVentory — Connecting the Campus, One Event at a Time.**