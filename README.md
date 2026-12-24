# Accommodation-Booking-System
Relational database design and SQL implementation for an accommodation booking system, featuring ER diagram, normalized schema.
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
├── db26_080_project12.sql        # Main database schema & sample data
├── connection_connect.php        # Database connection setup (localhost default)
├── connection_close.php          # Database connection cleanup
├── components.php                # Shared UI components
├── main.css                      # Main stylesheet
├── asianGameLogo.png             # Project logo asset
└── sec1/
    ├── sql/
    │   └── sec1_migration.sql    # Migration script for Section 1 tables/updates
    └── views/
        ├── home.php              # Section 1 landing page
        ├── error.php             # Error handling view
        ├── checkin/index.php     # Check-in management view
        ├── requestForm/home.php  # Accommodation request form
        ├── slotdate/index.php    # Slot date scheduling view
        └── teamstay/index.php    # Team stay management view
