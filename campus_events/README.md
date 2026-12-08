# Campus Events

A database-driven web application where students discover campus events, register,
join waitlists and get digital tickets, and where the organizer manages events and
attendance.

**Tools:** HTML, CSS, PHP (PDO), MySQL / MariaDB, XAMPP. No JavaScript is used at all.

## Run it with XAMPP

1. Copy the `campus_events` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and **Start** Apache and MySQL.
3. Open http://localhost/phpmyadmin, click **Import**, choose `campus_events.sql`, click **Go**.
   (Do not create a database first. The file creates `campus_events` itself.)
4. Open http://localhost/campus_events

The SQL file name, the database name and `$dbname` in `includes/db.php` are all `campus_events`.
Importing again resets everything to the sample data.

| Role | Email | Password |
|------|-------|----------|
| Organizer | admin@campus.test | admin123 |
| Demo student | student@campus.test | student123 |

## Home page picture

Save your picture as `images/home-bg.jpg` (landscape, 1920 x 1080 or larger, under 500 KB is best).
A dark blue layer is placed over it so the text stays readable. Without a picture the banner is a blue gradient.

## Features

**Students**
- Browse, search and filter events (category, seats available, soonest or most seats), upcoming and past, with pages
- Sign up and log in; edit profile, change password, delete own account and data
- Register in one click; a full event puts the student on a waitlist and shows their position
- Cancelling gives the seat to the first waitlisted student automatically
- Clash check: a student cannot book two events that overlap in time
- Digital ticket with code (print with Ctrl+P) and "Add to calendar" (.ics)
- In-app notifications: seat confirmed, moved up from the waitlist, event changed or cancelled
- Rating and review after attending an event

**Organizer**
- Dashboard: key numbers, next events with seat meters, seats by category, recent registrations
- Create, edit, cancel and delete events; changing time or venue notifies registered students
- Attendee list with search, check-in at the entrance, and CSV download
- Manage categories (add, rename, recolour, delete) and block or unblock students

**Rules:** one registration per student per event; registration closes at the deadline; cancelling closes when
the event starts; seats cannot be reduced below confirmed seats; an event with registrations is cancelled,
not deleted; only students who were checked in can review.

## Database (campus_events)

    users ──< registrations >── events >── categories
      │              (events ──< feedback >── users)
      └──< notifications

| Table | Purpose |
|-------|---------|
| `users` | students and organizer (role, status, hashed password, login lock) |
| `categories` | event categories and colours |
| `events` | title, venue, times, deadline, capacity, status |
| `registrations` | student + event, status (confirmed/waitlisted/cancelled), ticket code, check-in time |
| `feedback` | rating 1-5 and comment |
| `notifications` | in-app messages |

CRUD: Create accounts, events, registrations, categories, reviews · Read lists, details, reports ·
Update events, profile, registration status · Delete events, categories, accounts.

## Security and privacy (ethics)

- Passwords hashed (`password_hash`); 5 wrong logins lock an account for 10 minutes
- Prepared statements (no SQL injection), escaped output (no script injection), CSRF token on every form
- Redirects limited to known pages; CSV export neutralises spreadsheet formulas
- Seat allocation locks the event row in a transaction, so seats are never overbooked
- Only the data needed is collected; students can delete their account and all personal data
- Attendee data is visible only to the organizer

## Before putting it online

Change the organizer password, remove the demo students, give MySQL a password and set it in
`includes/db.php`, use HTTPS, and disable `display_errors` in PHP. Not included: email verification,
password reset by email and email reminders.

## Files

    index.php, events.php, event.php      home, event list, event details
    signup.php, login.php, logout.php, profile.php
    register.php, cancel.php, my_registrations.php, ticket.php, notifications.php, calendar.php
    admin.php, manage_events.php, event_form.php, attendees.php, export.php, categories.php, students.php
    includes/    db.php (connection), init.php, functions.php, events.php, registrations.php, accounts.php, header/footer
    css/style.css    design        images/    your home picture        campus_events.sql    database
