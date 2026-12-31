-- Child Day Care Management System - Cloudflare D1 (SQLite) Schema
-- Note: Do not include BEGIN TRANSACTION / COMMIT; Cloudflare D1 manages transactions automatically.

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  middlename TEXT DEFAULT NULL,
  lastname TEXT NOT NULL,
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  avatar TEXT DEFAULT NULL,
  last_login TEXT DEFAULT NULL,
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS system_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  meta_field TEXT NOT NULL UNIQUE,
  meta_value TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS service_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  description TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS babysitter_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  fullname TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS babysitter_details (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  babysitter_id INTEGER NOT NULL,
  meta_field TEXT NOT NULL,
  meta_value TEXT NOT NULL DEFAULT '',
  UNIQUE (babysitter_id, meta_field),
  FOREIGN KEY (babysitter_id) REFERENCES babysitter_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS enrollment_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  child_fullname TEXT NOT NULL,
  parent_fullname TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS enrollment_details (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  enrollment_id INTEGER NOT NULL,
  meta_field TEXT NOT NULL,
  meta_value TEXT NOT NULL DEFAULT '',
  UNIQUE (enrollment_id, meta_field),
  FOREIGN KEY (enrollment_id) REFERENCES enrollment_list(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_users_status_type ON users(status, type);
CREATE INDEX IF NOT EXISTS idx_service_list_status_name ON service_list(status, name);
CREATE INDEX IF NOT EXISTS idx_babysitter_list_status_name ON babysitter_list(status, fullname);
CREATE INDEX IF NOT EXISTS idx_babysitter_details_bs_id ON babysitter_details(babysitter_id);
CREATE INDEX IF NOT EXISTS idx_enrollment_list_status_created ON enrollment_list(status, date_created);
CREATE INDEX IF NOT EXISTS idx_enrollment_details_enr_id ON enrollment_details(enrollment_id);

-- Seed Users (bcrypt hashes: admin -> admin123, cblake -> cblake123)
INSERT OR IGNORE INTO users (id, firstname, middlename, lastname, username, password, avatar, last_login, type, status, date_added, date_updated) VALUES
(1, 'Administrator', NULL, 'Admin', 'admin', '$2y$10$EfysQuNDL2x9mG9TB7dY/.anH9VsUSfQszWr1.jDad5eIsph9gdMG', 'uploads/avatar-1.png', NULL, 1, 1, '2026-12-01 08:00:00', '2026-12-30 10:00:00'),
(2, 'Claire', NULL, 'Blake', 'cblake', '$2y$10$zjAUQEuGihn0dNaMAbcQEO6zB8D/ld18Z0lPdbezn1QSY0vBJBaSK', 'uploads/avatar-3.png', NULL, 2, 1, '2026-12-10 09:30:00', '2026-12-30 10:00:00');

-- Seed System Info
INSERT OR IGNORE INTO system_info (meta_field, meta_value) VALUES
('name', 'Child Day Care Management System'),
('short_name', 'CDCMS'),
('logo', 'uploads/logo-1639445951.png'),
('user_avatar', 'dist/img/no-image-available.png'),
('cover', 'uploads/cover-1639445951.png'),
('email', 'info@brightstepscare.com'),
('contact', '+1 (555) 234-5678 / +1 (555) 876-5432'),
('from_time', '07:30'),
('to_time', '18:30'),
('address', '124 Blossom Lane, Maplewood District, Springfield');

-- Seed Services / Programs
INSERT OR IGNORE INTO service_list (id, name, description, status, date_created, date_updated) VALUES
(1, 'Infant Nurturing Care (Ages 3-12 Months)', '&lt;p&gt;Dedicated sensory stimulation, safe sleep routines, tummy time, and individualized feeding schedules led by certified infant care specialists in a warm, low-ratio nursery environment.&lt;/p&gt;', 1, '2026-12-05 09:00:00', '2026-12-28 09:00:00'),
(2, 'Toddler Discovery &amp; Playgroup (Ages 1-2 Years)', '&lt;p&gt;Structured hands-on exploration focusing on gross and fine motor development, early language acquisition, music, and social sharing through guided play.&lt;/p&gt;', 1, '2026-12-05 09:15:00', '2026-12-28 09:00:00'),
(3, 'Early Preschool Readiness (Ages 3-4 Years)', '&lt;p&gt;Age-appropriate literacy, early numeracy, science discovery corners, and collaborative classroom routines designed to build confidence and curiosity ahead of kindergarten.&lt;/p&gt;', 1, '2026-12-05 09:30:00', '2026-12-28 09:00:00'),
(4, 'Creative Arts &amp; Storytelling Studio', '&lt;p&gt;Daily painting, clay modeling, puppetry, and interactive story circles that nurture imagination, emotional expression, and listening comprehension.&lt;/p&gt;', 1, '2026-12-05 09:45:00', '2026-12-28 09:00:00'),
(5, 'After-School Enrichment &amp; Homework Care', '&lt;p&gt;Safe afternoon supervision with nutritious snacks, guided homework assistance, outdoor recreation, and STEM building clubs for school-age children.&lt;/p&gt;', 1, '2026-12-05 10:00:00', '2026-12-28 09:00:00');

-- Seed Babysitters
INSERT OR IGNORE INTO babysitter_list (id, code, fullname, status, date_created, date_updated) VALUES
(1, 'BS-2026120001', 'Blake, Claire C', 1, '2026-12-10 10:00:00', '2026-12-29 11:00:00'),
(2, 'BS-2026120002', 'Cooper, Mark D', 1, '2026-12-12 11:30:00', '2026-12-29 11:00:00'),
(3, 'BS-2026120003', 'Lou, Samantha', 1, '2026-12-15 13:15:00', '2026-12-29 11:00:00'),
(4, 'BS-2026120004', 'Anthony, Cynthia C', 1, '2026-12-18 14:45:00', '2026-12-29 11:00:00');

INSERT OR IGNORE INTO babysitter_details (babysitter_id, meta_field, meta_value) VALUES
(1, 'firstname', 'Claire'),
(1, 'middlename', 'C'),
(1, 'lastname', 'Blake'),
(1, 'gender', 'Female'),
(1, 'email', 'cblake@brightstepscare.com'),
(1, 'contact', '+1-555-014-7890'),
(1, 'address', '210 Oakridge Avenue, Maplewood, 10140'),
(1, 'skills', 'Infant CPR & First Aid, Early Literacy Facilitation, Sensory Play Design, Allergen-Safe Meal Prep'),
(1, 'years_experience', '5'),
(1, 'achievement', 'Certified Early Childhood Educator (2024), Pediatric First Aid & CPR Gold Renewal (2026)'),
(1, 'other', 'Specializes in infant and toddler routines, gentle sleep coaching, and bilingual storytime.'),
(2, 'firstname', 'Mark'),
(2, 'middlename', 'D'),
(2, 'lastname', 'Cooper'),
(2, 'gender', 'Male'),
(2, 'email', 'mcooper@brightstepscare.com'),
(2, 'contact', '+1-555-014-3421'),
(2, 'address', '88 Cedar Court, Maplewood, 10142'),
(2, 'skills', 'Outdoor Motor Activities, Music & Rhythm Games, Behavioral Guidance, Child Safety Supervision'),
(2, 'years_experience', '3'),
(2, 'achievement', 'Youth Physical Wellness Facilitator Certificate (2025)'),
(2, 'other', 'Leads toddler active playgroups and afternoon enrichment games.'),
(3, 'firstname', 'Samantha'),
(3, 'middlename', ''),
(3, 'lastname', 'Lou'),
(3, 'gender', 'Female'),
(3, 'email', 'slou@brightstepscare.com'),
(3, 'contact', '+1-555-019-4499'),
(3, 'address', '45 Pinewood Terrace, Springfield, 10145'),
(3, 'skills', 'Montessori Practical Life, Creative Arts & Crafts, Positive Reinforcement'),
(3, 'years_experience', '4'),
(3, 'achievement', 'Montessori Early Years Associate Diploma (2025)'),
(3, 'other', 'Passionate about nature crafts and independent preschool readiness.'),
(4, 'firstname', 'Cynthia'),
(4, 'middlename', 'C'),
(4, 'lastname', 'Anthony'),
(4, 'gender', 'Female'),
(4, 'email', 'canthony@brightstepscare.com'),
(4, 'contact', '+1-555-018-9921'),
(4, 'address', '17 Meadowbrook Drive, Springfield, 10148'),
(4, 'skills', 'Special Needs Inclusion, Speech Support Games, Pediatric Nutrition Awareness'),
(4, 'years_experience', '6'),
(4, 'achievement', 'Inclusive Childcare Specialist Award (2026)'),
(4, 'other', 'Experienced in individualized care plans and parent communication.');

-- Seed Enrollments (Current/Recent 2026 dates)
INSERT OR IGNORE INTO enrollment_list (id, code, child_fullname, parent_fullname, status, date_created, date_updated) VALUES
(1, 'NTZ-2026120001', 'McDowell, James D', 'McDowell, John C', 1, '2026-12-20 10:15:00', '2026-12-28 15:30:00'),
(2, 'LFC-2026120002', 'Richards, Sofie Angeline M', 'Richards, Maureen D', 1, '2026-12-24 14:20:00', '2026-12-29 09:45:00'),
(3, 'KNE-2026120003', 'Smith, Johnny B', 'Smith, John D', 0, '2026-12-30 11:05:00', '2026-12-30 11:05:00');

INSERT OR IGNORE INTO enrollment_details (enrollment_id, meta_field, meta_value) VALUES
(1, 'child_firstname', 'James'),
(1, 'child_middlename', 'D'),
(1, 'child_lastname', 'McDowell'),
(1, 'gender', 'Male'),
(1, 'child_dob', '2023-11-30'),
(1, 'parent_firstname', 'John'),
(1, 'parent_middlename', 'C'),
(1, 'parent_lastname', 'McDowell'),
(1, 'parent_contact', '+1-555-789-5640'),
(1, 'parent_email', 'jmcdowell@example.com'),
(1, 'address', '312 Elm Street, Maplewood District, 23060'),
(1, 'child_fullname', 'McDowell, James D'),
(1, 'parent_fullname', 'McDowell, John C'),
(2, 'child_firstname', 'Sofie Angeline'),
(2, 'child_middlename', 'M'),
(2, 'child_lastname', 'Richards'),
(2, 'gender', 'Female'),
(2, 'child_dob', '2024-02-08'),
(2, 'parent_firstname', 'Maureen'),
(2, 'parent_middlename', 'D'),
(2, 'parent_lastname', 'Richards'),
(2, 'parent_contact', '+1-555-987-5461'),
(2, 'parent_email', 'mrichards@example.com'),
(2, 'address', '54 Willow Block, Springfield, 15070'),
(2, 'child_fullname', 'Richards, Sofie Angeline M'),
(2, 'parent_fullname', 'Richards, Maureen D'),
(3, 'child_firstname', 'Johnny'),
(3, 'child_middlename', 'B'),
(3, 'child_lastname', 'Smith'),
(3, 'gender', 'Male'),
(3, 'child_dob', '2022-06-14'),
(3, 'parent_firstname', 'John'),
(3, 'parent_middlename', 'D'),
(3, 'parent_lastname', 'Smith'),
(3, 'parent_contact', '+1-555-456-7892'),
(3, 'parent_email', 'jsmith@example.com'),
(3, 'address', '109 Birchwood Lane, Springfield, 15088'),
(3, 'child_fullname', 'Smith, Johnny B'),
(3, 'parent_fullname', 'Smith, John D');
