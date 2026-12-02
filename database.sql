-- E-Courses Management System (ECMS) - MySQL schema + sample data
-- Import in phpMyAdmin (XAMPP) or run:  mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS ecms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecms_db;

DROP TABLE IF EXISTS follows, certificates, submissions, enrollments, books, tasks, courses, instructors, users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(150)  NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('Student','Instructor','Admin') NOT NULL DEFAULT 'Student',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE instructors (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  designation VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(150) NOT NULL,
  category      ENUM('Frontend','Backend','Database','AI/ML') NOT NULL,
  instructor_id INT UNSIGNED NOT NULL,
  icon          VARCHAR(6)   NOT NULL DEFAULT 'C',
  gradient      VARCHAR(30)  NOT NULL DEFAULT '#7c3aed,#4c1d95',
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (instructor_id) REFERENCES instructors(id)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  course_id   INT UNSIGNED NOT NULL,
  progress    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_course (user_id, course_id),
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tasks (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title    VARCHAR(150) NOT NULL,
  subject  VARCHAR(50)  NOT NULL,
  type     ENUM('Quiz','Assignment') NOT NULL,
  detail   VARCHAR(100) NOT NULL,
  due_date DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE submissions (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_task_user (task_id, user_id),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE books (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title  VARCHAR(150) NOT NULL,
  format VARCHAR(10)  NOT NULL DEFAULT 'PDF'
) ENGINE=InnoDB;

CREATE TABLE certificates (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  cert_code VARCHAR(30) NOT NULL UNIQUE,
  issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cert (user_id, course_id),
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE follows (
  user_id       INT UNSIGNED NOT NULL,
  instructor_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, instructor_id),
  FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (instructor_id) REFERENCES instructors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Sample data ----------
-- Demo logins (passwords are bcrypt-hashed):
--   student@rvu.edu.in     / Student@123     (Student)
--   instructor@rvu.edu.in  / Instructor@123  (Instructor)
--   admin@rvu.edu.in       / Admin@123       (Admin)
INSERT INTO users (name, email, password_hash, role) VALUES
 ('Demo Student',     'student@rvu.edu.in',    '$2y$10$zXSPFY4b5iqCSmA01LMAjuN.3w6mBlkavUShBpQfuFJAg.oTspUHm', 'Student'),
 ('Dr. Kruthika S G', 'instructor@rvu.edu.in', '$2y$10$yu4G2Pp8vwQsnrbBJxSjVut/XpnmZEJtgQuXOdjOJ13uIkNP/r9gW', 'Instructor'),
 ('Admin',            'admin@rvu.edu.in',      '$2y$10$d31JrRfP8UeXNOASGILUdOKItUOLcjENMakGymmCIba6mVbyoD5sO', 'Admin');

INSERT INTO instructors (id, name, designation) VALUES
 (1, 'Prashant Kumar Singh', 'Software Developer'),
 (2, 'Ravi Kumar',           'Database Engineer'),
 (3, 'Dr. Kruthika S G',     'Assistant Professor'),
 (4, 'Anita Rao',            'ML Engineer');

INSERT INTO courses (id, title, category, instructor_id, icon, gradient) VALUES
 (1, 'Beginner''s Guide to Becoming a Frontend Developer', 'Frontend', 1, '</>', '#7c3aed,#4c1d95'),
 (2, 'PHP & MySQL for Web Applications',                   'Backend',  3, 'PHP', '#6366f1,#312e81'),
 (3, 'Database Design with MySQL',                         'Database', 2, 'DB',  '#0ea5e9,#075985'),
 (4, 'HTML, CSS & JavaScript Essentials',                  'Frontend', 2, 'JS',  '#f59e0b,#b45309'),
 (5, 'Introduction to Machine Learning',                   'AI/ML',    4, 'ML',  '#10b981,#065f46'),
 (6, 'Programming in C',                                   'Backend',  4, 'C',   '#ec4899,#831843');

INSERT INTO enrollments (user_id, course_id, progress) VALUES
 (1, 1, 50), (1, 2, 25), (1, 4, 80), (1, 6, 100);

INSERT INTO certificates (user_id, course_id, cert_code) VALUES (1, 6, 'ECMS-0001-0006-A1B2');

INSERT INTO tasks (id, title, subject, type, detail, due_date) VALUES
 (1, 'HTML Forms Quiz',      'Frontend', 'Quiz',       '10 questions',  '2026-12-04'),
 (2, 'PHP Login Assignment', 'Backend',  'Assignment', 'Upload .zip',   '2026-12-08'),
 (3, 'SQL Joins Quiz',       'Database', 'Quiz',       '15 questions',  '2026-12-12');

INSERT INTO books (title, format) VALUES
 ('Web Technologies – Black Book',              'PDF'),
 ('Database System Concepts',                   'PDF'),
 ('Programming in ANSI C',                      'PDF'),
 ('Pattern Recognition and Machine Learning',   'PDF');
