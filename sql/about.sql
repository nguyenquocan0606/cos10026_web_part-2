-- ABT-1: about table (team members and their contributions)
-- Owner: Tran Trung Tin
-- Loaded by about.php for the member cards and the fun facts table.
-- To be merged into the team's main .sql file (NOP-2).
--
-- part2_contribution holds what each member actually built in Part 2 (ABT-8).

DROP TABLE IF EXISTS about;

CREATE TABLE about (
  member_id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  display_order      TINYINT UNSIGNED NOT NULL,
  full_name          VARCHAR(60)  NOT NULL,
  student_id         CHAR(9)      NOT NULL,
  part1_contribution TEXT         NOT NULL,
  part2_contribution TEXT         NOT NULL,
  quote              VARCHAR(255) NOT NULL,
  dream_job          VARCHAR(60)  NOT NULL,
  dream_job_icon     VARCHAR(8)   NOT NULL DEFAULT '',
  coding_snack       VARCHAR(40)  NOT NULL,
  hometown           VARCHAR(40)  NOT NULL,
  PRIMARY KEY (member_id),
  UNIQUE KEY uq_about_student_id (student_id),
  UNIQUE KEY uq_about_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO about
  (display_order, full_name, student_id, part1_contribution, part2_contribution,
   quote, dream_job, dream_job_icon, coding_snack, hometown)
VALUES
  (1, 'Tran Trung Tin', '106200136',
   'Set up the Jira board and confirmed tutor access. Built the About page and the shared footer.',
   'Built the about and users tables, the About page loaded from the database with the Part 2 schedule, and manager login and logout with a lockout after 3 wrong passwords and CSRF protection. Set up the Part 2 Jira tasks, merged team branches, removed duplicate helper functions and wrote the README and GenAI credits.',
   'i feel like there is a sleep in me that needs to be slept but eachtime i sleep i don''t sleep that sleep.',
   'Security engineer/analyst', '🔐', 'Banh Mi', 'Hanoi'),

  (2, 'Nguyen Quoc An', '105550652',
   'Built the Index page, deployed the site with GitHub Pages and prepared the final ZIP.',
   'Built the HR manage page to list, filter, sort, update and delete EOIs. Split the navigation and footer into shared includes, added the shared database and escaping helpers, and merged all four tables into the final SQL file.',
   'Life is like coding: Every bug is a lesson, every fix is a step forward.',
   'AI Engineer', '💻', 'Bugs', 'Hanoi'),

  (3, 'Nguyen Chi Hien', '106393625',
   'Built the Jobs page and checked form validation, keyboard navigation and layouts.',
   'Created settings.php, the first shared header and helper functions, and the jobs table. Converted the Jobs and Home pages to load from the database and built the job search page.',
   '90% of gamblers quit right before they''re about to hit big!',
   'Gambler', '🎰', 'Chips', 'Hanoi'),

  (4, 'Do Dinh Phu', '105559808',
   'Built the Apply page and its form validation, then validated all four HTML pages and checked links.',
   'Built the eoi table and process_eoi.php, which checks every apply form field on the server, cleans the input and saves each application to the database. Converted the apply form to apply.php.',
   'You squash a bug and 100 more come out~',
   'Game programmer/tester', '🎮', 'Potato Chips', 'Nam Dinh');
