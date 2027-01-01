# Nepal Foreign Employment Recruitment Management System

A complete web-based Foreign Employment Recruitment Management System built with
**PHP, MySQL, Bootstrap 5, HTML5, CSS3 and JavaScript** — designed to run locally on **XAMPP**.

It connects Nepali job seekers (Applicants) with foreign employment vacancies posted by
Recruiters, with full Administrator oversight, and tracks every applicant's recruitment
journey from **Application → Medical → Selection / Reject → Contract Paper → Work Permit
→ Orientation → SHRAM → E-Visa → Flight**.

---

## 1. Requirements

- XAMPP (Apache + MySQL + PHP 8.0 or higher recommended)
- A web browser
- Visual Studio Code (optional, for editing)

---

## 2. Installation Steps

1. **Copy the project folder**
   Copy the entire `foreign-employment-system` folder into your XAMPP `htdocs` directory, e.g.:
   ```
   C:\xampp\htdocs\foreign-employment-system
   ```
   (On Mac: `/Applications/XAMPP/htdocs/foreign-employment-system`)

2. **Start Apache and MySQL**
   Open the XAMPP Control Panel and start both **Apache** and **MySQL**.

3. **Create the database**
   - Open `http://localhost/phpmyadmin`
   - Click **Import**
   - Choose the file `database/schema.sql` from this project
   - Click **Go**

   This will automatically:
   - Create the `foreign_employment_system` database
   - Create all required tables (users, applicants, recruiters, employers, vacancies,
     applications, skills, application_stages, flights, documents, notifications)
   - Insert a default Administrator account, a sample Recruiter account, 6 Gulf-country
     employers, and 6 sample published vacancies so you can test the system immediately.

   **If you already have an existing project database**, do not import the full schema again.
   Instead, open phpMyAdmin, select `foreign_employment_system`, open the **Import** tab,
   and run `database/migrations/2026_12_15_job_specific_matching.sql` once.

4. **Check database configuration**
   Open `config/db.php` and confirm the credentials match your MySQL setup
   (defaults `root` / empty password work for a standard XAMPP install).

5. **Set the Base URL**
   Open `config/constants.php` and confirm `BASE_URL` matches your folder name:
   ```php
   define('BASE_URL', '/foreign-employment-system/');
   ```

6. **Run the system**
   Visit:
   ```
   http://localhost/foreign-employment-system/
   ```

---

## 3. Demo Login Credentials

| Role       | Email                              | Password        |
|------------|-------------------------------------|-----------------|
| Admin      | admin@nepalforeignjobs.com          | Admin@123       |
| Recruiter  | recruiter@nepalforeignjobs.com      | Recruiter@123   |
| Applicant  | Register your own via **Register**  | (your choice)   |

> Recruiter and Administrator accounts are only created by an Administrator
> (via **Admin → Add Recruiter/Admin**), matching the required business rule that
> public registration is applicant-only.

---

## 4. Folder Structure

```
/foreign-employment-system
│
├── /admin              → Admin dashboard, user/vacancy/application management, reports
├── /applicant           → Applicant dashboard, profile, applications, tracking, documents
├── /recruiter            → Recruiter dashboard, vacancy CRUD, application management
├── /assets
│   ├── /css/style.css   → Main stylesheet
│   ├── /js/script.js    → Main JS (sidebar toggle, alerts, etc.)
│   └── /images
├── /auth
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── /config
│   ├── db.php           → PDO database connection
│   └── constants.php    → Base URL, upload rules, recruitment stages
├── /includes            → Shared header/footer/sidebars/functions/CSRF/notifications
├── /database
│   └── schema.sql        → Full database creation + seed data script
├── /uploads              → Applicant documents, profile photos & vacancy images (protected)
├── index.php             → Homepage
├── jobs.php              → Vacancy search & filtering
├── job-details.php       → Vacancy detail page
├── apply.php             → Online application + document upload
└── README.md
```

---

## 5. Key Features Implemented

- **Authentication**: registration, login, logout, `password_hash()`, session-based
  role authorization (applicant / recruiter / admin), CSRF-protected forms.
- **Applicant module**: profile (personal info, education, general skills, experience, passport,
  photo), job search & multi-field filtering, online application with document upload,
  duplicate-application prevention.
- **Application Tracking**: a full visual timeline covering Application Submitted → Medical
  → Selection / Reject → Contract Paper → Work Permit → Orientation → SHRAM → E-Visa → Flight, with
  per-stage status, date, remarks and document, and a live progress bar.
- **Recruiter module**: vacancy CRUD (create/edit/publish/close/delete), selectable qualifications, experience bands and reusable skills, applicant review,
  recruitment-stage updates, dashboard statistics.
- **Admin module**: manage all users (applicants/recruiters/admins), employers, vacancies
  (approve/reject/close/delete), all applications, full recruitment-stage & flight
  management, and a Reports page with Chart.js visualizations (by country, status, month,
  job position).
- **Candidate matching**: job-specific applicant skills and experience, reusable recruiter-managed skills, and weighted candidate ranking (experience 50%, skills 35%, education 15%).
- **Notifications**: an in-app notification bell that fires whenever an application status
  or recruitment stage changes.
- **Security**: PDO prepared statements throughout, CSRF tokens on every form, secure file
  upload validation (type & 5MB size limits), `.htaccess` rules blocking script execution
  and browsing inside `/uploads`, `/config`, `/includes` and `/database`, and
  ownership checks so recruiters can only manage their own vacancies/applications.

---

## 6. Notes

- All recruitment stage dropdowns follow the exact status options specified in the brief
  (e.g. Medical: Pending/Scheduled/Processing/Passed/Failed/Completed).
- Expired vacancies are automatically flagged `expired` and stop accepting new applications.
- This is a functional teaching/demo build — for a production deployment you should also
  add HTTPS, rate limiting, email/SMS notification delivery, and a proper CSRF/session
  hardening review.

Enjoy building on top of it!
