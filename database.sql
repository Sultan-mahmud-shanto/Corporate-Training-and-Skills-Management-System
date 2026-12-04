CREATE DATABASE IF NOT EXISTS skillelevate;
USE skillelevate;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','hr','trainer','employee') NOT NULL DEFAULT 'employee',
  `department` varchar(100) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
);

CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text,
  `trainer_id` int(11) NOT NULL,
  `status` enum('draft','published') DEFAULT 'draft',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`trainer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text,
  `video_url` varchar(255) DEFAULT NULL,
  `order_index` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE
);

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `progress` int(11) DEFAULT 0,
  `status` enum('enrolled','in_progress','completed') DEFAULT 'enrolled',
  `enrolled_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`employee_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message_body` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `sent_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Insert dummy users for testing
-- The password for all accounts is 'password123' (hashed using bcrypt)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `department`) VALUES
('Admin User', 'admin@skillelevate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Management'),
('HR Manager', 'hr@skillelevate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hr', 'Human Resources'),
('John Trainer', 'trainer@skillelevate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'trainer', 'Training'),
('Alice Employee', 'employee@skillelevate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'Engineering');

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT '',
  `icon_color` varchar(50) DEFAULT 'blue',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`achievement_id`) REFERENCES `achievements`(`id`) ON DELETE CASCADE
);

CREATE TABLE `user_skills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `skill_name` varchar(100) NOT NULL,
  `progress` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `user_weekly_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `learning_hours` decimal(5,1) DEFAULT 0.0,
  `modules_completed` int(11) DEFAULT 0,
  `assessments_passed` int(11) DEFAULT 0,
  `week_start` date NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Insert initial data for achievements
INSERT INTO `achievements` (`title`, `description`, `icon_color`) VALUES
('Leadership Excellence', 'Completed all leadership courses', 'yellow'),
('Team Player', 'Participated in 10+ group discussions', 'blue'),
('Quick Learner', 'Finished a course 2 weeks ahead of schedule', 'green'),
('Module Master', 'Completed 5 modules with 90%+ scores', 'yellow'),
('Perfect Score', 'Achieved 100% on a final assessment', 'blue'),
('Consistency Champion', 'Logged in for 30 consecutive days', 'orange'),
('Knowledge Seeker', 'Complete 15 courses', 'gray'),
('On Fire', 'Maintain a 7-day learning streak', 'gray');

-- Insert initial data for employee id 4
INSERT INTO `user_achievements` (`user_id`, `achievement_id`, `earned_at`) VALUES
(4, 1, '2026-03-28 10:00:00'),
(4, 2, '2026-03-15 10:00:00'),
(4, 3, '2026-02-20 10:00:00'),
(4, 4, '2026-03-10 10:00:00'),
(4, 5, '2026-03-05 10:00:00'),
(4, 6, '2026-03-01 10:00:00');

INSERT INTO `user_skills` (`user_id`, `skill_name`, `progress`) VALUES
(4, 'Leadership', 80),
(4, 'Communication', 60),
(4, 'Technical', 30),
(4, 'Management', 45);

INSERT INTO `user_weekly_stats` (`user_id`, `learning_hours`, `modules_completed`, `assessments_passed`, `week_start`) VALUES
(4, 12.5, 7, 4, '2026-06-08');

-- Insert some dummy courses and enrollments
INSERT INTO `courses` (`id`, `title`, `description`, `trainer_id`, `status`) VALUES
(1, 'Advanced Leadership Strategies', 'Learn advanced leadership.', 3, 'published'),
(2, 'Effective Communication Skills', 'Improve communication.', 3, 'published'),
(3, 'Project Management Fundamentals', 'Learn project management.', 3, 'published');

INSERT INTO `enrollments` (`course_id`, `employee_id`, `progress`, `status`) VALUES
(1, 4, 75, 'in_progress'),
(2, 4, 45, 'in_progress'),
(3, 4, 90, 'in_progress');
