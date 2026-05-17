DROP DATABASE IF EXISTS university_complaints;
CREATE DATABASE university_complaints;
USE university_complaints;

CREATE TABLE `users` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `student_id` VARCHAR(20) NULL,
  `department` VARCHAR(100) NULL,
  `profile_picture` VARCHAR(255) NULL,
  `role` ENUM('student','admin','moderator') DEFAULT 'student',
  `is_verified` TINYINT(1) DEFAULT 0,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `complaints` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NULL,
  `is_anonymous` TINYINT(1) DEFAULT 0,
  `complaint_text` TEXT NOT NULL,
  `category` VARCHAR(50) NULL,
  `urgency_level` ENUM('critical','high','medium','low') NULL,
  `confidence_score` DECIMAL(5,4) NULL,
  `status` ENUM('pending','in_progress','resolved') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

CREATE TABLE `solutions` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `posted_by` INT(11) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `upvotes_count` INT(11) DEFAULT 0,
  `downvotes_count` INT(11) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`posted_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `likes` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `target_type` ENUM('complaint','solution') NOT NULL,
  `target_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_like` (`user_id`, `target_type`, `target_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `comments` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `complaint_id` INT(11) NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE
);

CREATE TABLE `appointments` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `admin_user_id` INT(11) NULL,
  `appointment_date` DATETIME NOT NULL,
  `meeting_type` ENUM('online','in_person','phone') NOT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `meeting_link` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

CREATE TABLE `notifications` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `type` ENUM('like','comment','solution','appointment','urgency_alert') NOT NULL,
  `reference_id` INT(11) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `activities_logs` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Seed Data
INSERT INTO `users` (`email`, `full_name`, `student_id`, `department`, `role`, `password`) VALUES
('admin@ines.ac.rw', 'System Admin', NULL, 'IT Support', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('mod@ines.ac.rw', 'Moderator One', NULL, 'Student Affairs', 'moderator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('john.doe@student.ines.ac.rw', 'John Doe', 'STU001', 'Computer Science', 'student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('jane.smith@student.ines.ac.rw', 'Jane Smith', 'STU002', 'Civil Engineering', 'student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO `complaints` (`user_id`, `is_anonymous`, `complaint_text`, `category`, `urgency_level`, `confidence_score`) VALUES
(3, 0, 'The Wi-Fi in the main library has been down for two days. I cannot complete my research assignment.', 'facilities', 'medium', 0.8500),
(4, 1, 'Some students are playing loud music in the dormitory after 10 PM. Please enforce quiet hours.', 'administrative', 'low', 0.7000),
(3, 0, 'I noticed a broken window in classroom A2. It looks unsafe.', 'facilities', 'high', 0.9200);

INSERT INTO `comments` (`user_id`, `complaint_id`, `content`) VALUES
(4, 1, 'I am also facing this issue. It is very frustrating.'),
(2, 1, 'We have notified the IT department. It should be fixed by tomorrow.');

INSERT INTO `solutions` (`complaint_id`, `posted_by`, `title`, `content`) VALUES
(1, 1, 'Temporary Fix', 'While we fix the main Wi-Fi, you can use the guest network in the cafeteria.');
