# Accommodation Booking System (Database Project)

A relational database design and PHP web application for managing **Asian Games accommodation booking**, team stays, room check-ins, and slot-date scheduling. Built as part of a Database Systems course project.

## Key Features (`sec1`)
- **Team Stay Management (`teamstay`):** Manage accommodation records and assignments for participating teams.
- **Check-in System (`checkin`):** Handle check-in workflows and track room/guest status.
- **Slot Date Scheduling (`slotdate`):** Manage available booking time slots and dates.
- **Request Form (`requestForm`):** Submit and process accommodation requests.
- **Error Handling & Shared UI:** Centralized error page (`error.php`) and reusable components (`components.php`).

## Tech Stack
- **Backend:** PHP
- **Database:** MySQL / MariaDB (`.sql` schema & migration scripts)
- **Frontend:** HTML, CSS (`main.css`)

## Project Structure
```text
├── db26_080_project12.sql                # Main database schema & sample data
├── connection_connect.php                # Database connection setup (localhost default)
├── connection_close.php                  # Database connection cleanup
├── components.php                        # Shared UI components
├── main.css                              # Main stylesheet
├── asianGameLogo.png                     # Project logo asset
└── sec1/
    ├── controllers/                      # Request handling & business logic (MVC)
    │   ├── checkin_controller.php
    │   ├── pages_controller.php
    │   ├── requestForm_controller.php
    │   ├── slotdate_controller.php
    │   └── teamstay_controller.php
    ├── helper/
    │   └── util.php                      # Utility & helper functions
    ├── models/                           # Database queries & data models (MVC)
    │   ├── CheckinModel.php
    │   ├── HousingModel.php
    │   ├── ReportModel.php
    │   ├── TeamStayModel.php
    │   └── requestFormModel.php
    ├── sql/
    │   └── sec1_migration.sql            # Migration script for Section 1 tables/updates
    ├── views/                            # UI templates
    │   ├── checkin/index.php
    │   ├── requestForm/home.php
    │   ├── slotdate/index.php
    │   ├── teamstay/index.php
    │   ├── error.php
    │   └── home.php
    ├── index.php                         # Section 1 entry point
    └── routes.php                        # URL/action routing
