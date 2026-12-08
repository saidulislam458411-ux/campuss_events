-- Campus Events database (MySQL / MariaDB, XAMPP)
-- File name = database name, as in the lab references.
-- Import: http://localhost/phpmyadmin > Import > choose this file > Go
-- WARNING: importing again drops the tables below and restores the sample data.

CREATE DATABASE IF NOT EXISTS campus_events CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE campus_events;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL,
    student_id    VARCHAR(20)  NULL UNIQUE,            -- empty for the organizer
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,               -- never store plain passwords
    department    VARCHAR(60)  NULL,
    phone         VARCHAR(20)  NULL,
    role          ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    status        ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    failed_logins TINYINT NOT NULL DEFAULT 0,          -- 5 wrong passwords lock the account for 10 minutes
    locked_until  DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(40) NOT NULL UNIQUE,
    color CHAR(7)     NOT NULL DEFAULT '#4f46e5'       -- badge colour on event cards
) ENGINE=InnoDB;

CREATE TABLE events (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(100)  NOT NULL,
    description VARCHAR(1000) NOT NULL,
    category_id INT           NOT NULL,
    venue       VARCHAR(100)  NOT NULL,
    organizer   VARCHAR(100)  NOT NULL,
    starts_at   DATETIME      NOT NULL,
    ends_at     DATETIME      NOT NULL,
    deadline    DATETIME      NOT NULL,                -- last time to register
    capacity    INT           NOT NULL,
    status      ENUM('scheduled', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (capacity > 0),
    CHECK (ends_at > starts_at),
    CHECK (deadline <= starts_at),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Links students to events (many-to-many). One row per student per event.
CREATE TABLE registrations (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    event_id      INT NOT NULL,
    status        ENUM('confirmed', 'waitlisted', 'cancelled') NOT NULL,
    ticket_code   CHAR(8)     NOT NULL UNIQUE,
    registered_at DATETIME(6) NOT NULL,                -- decides waitlist order
    checked_in_at DATETIME    NULL,                    -- set by the organizer at the entrance
    UNIQUE KEY one_per_student (user_id, event_id),    -- no duplicate registration
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Rating and comment from a student who attended the event
CREATE TABLE feedback (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    event_id   INT NOT NULL,
    rating     TINYINT NOT NULL,
    comment    VARCHAR(500) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_review (user_id, event_id),
    CHECK (rating BETWEEN 1 AND 5),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- In-app messages: seat confirmed, moved up from the waitlist, event changed or cancelled
CREATE TABLE notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(100) NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Sample data ----------
-- Organizer: admin@campus.test / admin123      Students: student123
INSERT INTO users (id, name, student_id, email, password_hash, department, phone, role) VALUES
(1, 'Campus Organizer', NULL, 'admin@campus.test', '$2y$10$VbUvf/q8608WmxP.tOAjleHA7QLQkpopdDPKtsPaLsjpnEzpJBb9O', 'Student Affairs', NULL, 'admin'),
(2, 'Demo Student', 'S2024001', 'student@campus.test', '$2y$10$s07bY60Szxj/yCb5mLxFZe0Ci10..j4R4phRmud4wuVWz0DuNwRIy', 'Computer Science', '01700000001', 'student'),
(3, 'Rafi Ahmed', 'S2024002', 'rafi@campus.test', '$2y$10$s07bY60Szxj/yCb5mLxFZe0Ci10..j4R4phRmud4wuVWz0DuNwRIy', 'Electrical Engineering', NULL, 'student'),
(4, 'Nusrat Jahan', 'S2024003', 'nusrat@campus.test', '$2y$10$s07bY60Szxj/yCb5mLxFZe0Ci10..j4R4phRmud4wuVWz0DuNwRIy', 'Business Administration', NULL, 'student'),
(5, 'Tanvir Hasan', 'S2024004', 'tanvir@campus.test', '$2y$10$s07bY60Szxj/yCb5mLxFZe0Ci10..j4R4phRmud4wuVWz0DuNwRIy', 'Computer Science', NULL, 'student');

INSERT INTO categories (id, name, color) VALUES
(1, 'Academic', '#2563eb'), (2, 'Career', '#0d9488'), (3, 'Club', '#7c3aed'),
(4, 'Cultural', '#db2777'), (5, 'Sports', '#ea580c'), (6, 'Workshop', '#ca8a04');

-- Dates are relative to the day you import this file, so the events are always upcoming
INSERT INTO events (id, title, description, category_id, venue, organizer, starts_at, ends_at, deadline, capacity, status) VALUES
(1, 'Intro to Web Development Workshop', 'A hands-on session on building your first database-driven web page with HTML, CSS and PHP. Bring a laptop with XAMPP installed.', 6, 'Computer Lab 3', 'Computer Club', TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '14:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '17:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '23:59:00'), 30, 'scheduled'),
(2, 'Career Talk: Landing Your First Tech Job', 'Alumni and recruiters share advice on CVs, interviews and internships, followed by an open question session.', 2, 'Main Auditorium', 'Career Services Office', TIMESTAMP(CURDATE() + INTERVAL 6 DAY, '11:00:00'), TIMESTAMP(CURDATE() + INTERVAL 6 DAY, '13:00:00'), TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '23:59:00'), 120, 'scheduled'),
(3, 'Inter-Department Football Cup', 'Eight departments, one trophy. Join a team or come to cheer. Matches run through the afternoon.', 5, 'Campus Field', 'Sports Club', TIMESTAMP(CURDATE() + INTERVAL 9 DAY, '15:00:00'), TIMESTAMP(CURDATE() + INTERVAL 9 DAY, '18:00:00'), TIMESTAMP(CURDATE() + INTERVAL 8 DAY, '23:59:00'), 40, 'scheduled'),
(4, 'Campus Chess Tournament', 'A friendly knockout tournament for all levels. Boards and clocks are provided.', 3, 'Student Lounge', 'Chess Society', TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '13:00:00'), TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '17:00:00'), TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '23:59:00'), 3, 'scheduled'),
(5, 'Winter Cultural Evening', 'Music, recitation, dance and food stalls run by student clubs. Open to all students and one guest each.', 4, 'Open Courtyard', 'Cultural Society', TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '17:00:00'), TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '21:00:00'), TIMESTAMP(CURDATE() + INTERVAL 13 DAY, '23:59:00'), 200, 'scheduled'),
(6, 'Research Paper Writing Seminar', 'How to structure, write and cite a research paper. Ideal for final-year students starting their thesis.', 1, 'Seminar Room 2', 'Department of CSE', TIMESTAMP(CURDATE() + INTERVAL 11 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL 11 DAY, '12:00:00'), TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '23:59:00'), 50, 'scheduled'),
(7, 'Sunrise Photography Walk', 'A guided walk around the campus lake at sunrise. Phone cameras are welcome.', 3, 'Main Gate', 'Photography Club', TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '07:00:00'), TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '09:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '20:00:00'), 15, 'scheduled'),
(8, 'Campus Hackathon', 'Build a working prototype in one day. Teams of up to four. Snacks and prizes included.', 6, 'Innovation Hub', 'Computer Club', TIMESTAMP(CURDATE() + INTERVAL 20 DAY, '09:00:00'), TIMESTAMP(CURDATE() + INTERVAL 20 DAY, '21:00:00'), TIMESTAMP(CURDATE() + INTERVAL 18 DAY, '23:59:00'), 60, 'scheduled'),
(9, 'New Student Orientation', 'Welcome talk for new students: campus tour, clubs and student services.', 1, 'Main Auditorium', 'Student Affairs', TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '12:00:00'), TIMESTAMP(CURDATE() + INTERVAL -11 DAY, '23:59:00'), 150, 'scheduled'),
(10, 'Blood Donation Drive', 'Donate blood and help local hospitals. Medical staff will be on site.', 3, 'Health Center', 'Red Crescent Youth', TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '10:00:00'), TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '16:00:00'), TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '23:59:00'), 60, 'scheduled'),
(11, 'Guest Lecture on AI Ethics', 'This lecture was cancelled because the speaker is unavailable. A new date will be announced.', 1, 'Seminar Room 1', 'Department of CSE', TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '15:00:00'), TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '16:30:00'), TIMESTAMP(CURDATE() + INTERVAL 6 DAY, '23:59:00'), 40, 'cancelled');

INSERT INTO registrations (user_id, event_id, status, ticket_code, registered_at, checked_in_at) VALUES
(2, 1, 'confirmed', 'K7M2QX9A', NOW() - INTERVAL 30 HOUR, NULL),
(3, 1, 'confirmed', 'B4N8TR2C', NOW() - INTERVAL 29 HOUR, NULL),
(4, 1, 'confirmed', 'Z9P3LW6D', NOW() - INTERVAL 20 HOUR, NULL),
(3, 4, 'confirmed', 'H2V6YD4E', NOW() - INTERVAL 28 HOUR, NULL),
(4, 4, 'confirmed', 'R8C5JF1G', NOW() - INTERVAL 27 HOUR, NULL),
(5, 4, 'confirmed', 'M3X7BK5H', NOW() - INTERVAL 26 HOUR, NULL),
(2, 4, 'waitlisted', 'T6D9WQ8J', NOW() - INTERVAL 25 HOUR, NULL),
(2, 2, 'confirmed', 'F1S4NE7K', NOW() - INTERVAL 10 HOUR, NULL),
(4, 11, 'confirmed', 'W5G8HA3L', NOW() - INTERVAL 40 HOUR, NULL),
(2, 9, 'confirmed', 'C9L2PM6N', NOW() - INTERVAL 15 DAY, TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '09:52:00')),
(3, 9, 'confirmed', 'D3Q7ZV1P', NOW() - INTERVAL 15 DAY, TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '09:58:00')),
(4, 9, 'confirmed', 'Y8B4KT5R', NOW() - INTERVAL 15 DAY, TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '10:05:00')),
(2, 10, 'confirmed', 'J6X1MC9S', NOW() - INTERVAL 8 DAY, TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '10:20:00')),
(5, 10, 'confirmed', 'N2R5FD8T', NOW() - INTERVAL 8 DAY, TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '11:10:00'));

INSERT INTO feedback (user_id, event_id, rating, comment) VALUES
(2, 9, 5, 'Very helpful tour and a friendly welcome. I learned about three clubs I want to join.'),
(3, 9, 4, 'Good talk, but the auditorium was a little crowded.'),
(4, 9, 5, 'Great start to the semester.'),
(2, 10, 5, 'Well organized and quick. The staff were kind.'),
(5, 10, 4, 'Smooth process. More water stations would help.');

INSERT INTO notifications (user_id, message, link, is_read) VALUES
(2, 'You are on the waitlist for Campus Chess Tournament. We will tell you if a seat opens.', 'event.php?id=4', 0),
(2, 'Seat confirmed for Intro to Web Development Workshop.', 'event.php?id=1', 0),
(2, 'Thanks for attending Blood Donation Drive. Please rate the event.', 'event.php?id=10', 1);
