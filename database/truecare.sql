-- ============================================================================
-- TRUECARE - Online Home Cleaning Services Platform
-- Complete MySQL Database Schema & Initial Seed Data
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (WampServer / phpMyAdmin)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `truecare`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `truecare`;

-- Disable foreign key checks during clean table creation
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `contact_enquiries`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `worker_assignments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `booking_time_slots`;
DROP TABLE IF EXISTS `service_subcategories`;
DROP TABLE IF EXISTS `service_categories`;
DROP TABLE IF EXISTS `worker_profiles`;
DROP TABLE IF EXISTS `customer_profiles`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer', 'worker') NOT NULL DEFAULT 'customer',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `profile_image` VARCHAR(255) DEFAULT 'assets/images/default-avatar.svg',
  `reset_token` VARCHAR(128) DEFAULT NULL,
  `reset_token_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`),
  KEY `idx_users_reset_token` (`reset_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. customer_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `customer_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(80) DEFAULT NULL,
  `state` VARCHAR(80) DEFAULT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `landmark` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_user` (`user_id`),
  CONSTRAINT `fk_customer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. worker_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `worker_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(80) DEFAULT NULL,
  `skills` VARCHAR(255) NOT NULL DEFAULT 'General Home Cleaning',
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 25.00,
  `availability_status` ENUM('available', 'busy', 'unavailable') NOT NULL DEFAULT 'available',
  `bio` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_worker_user` (`user_id`),
  KEY `idx_worker_availability` (`availability_status`),
  CONSTRAINT `fk_worker_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. service_categories
-- ----------------------------------------------------------------------------
CREATE TABLE `service_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/categories/home-cleaning.svg',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_slug` (`slug`),
  UNIQUE KEY `uq_category_name` (`name`),
  KEY `idx_category_status` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. service_subcategories
-- ----------------------------------------------------------------------------
CREATE TABLE `service_subcategories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `short_description` VARCHAR(300) NOT NULL,
  `detailed_description` TEXT NOT NULL,
  `features` TEXT NOT NULL,
  `benefits` TEXT NOT NULL,
  `inclusions` TEXT NOT NULL,
  `exclusions` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/services/default-service.svg',
  `price` DECIMAL(10,2) NOT NULL,
  `estimated_duration` VARCHAR(60) NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 120,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subcategory_slug` (`slug`),
  KEY `idx_subcategory_cat_status` (`category_id`, `status`),
  CONSTRAINT `fk_subcategory_category` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. booking_time_slots
-- ----------------------------------------------------------------------------
CREATE TABLE `booking_time_slots` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slot_label` VARCHAR(60) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `max_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 4,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slot_label` (`slot_label`),
  KEY `idx_slot_status` (`status`, `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. bookings
-- ----------------------------------------------------------------------------
CREATE TABLE `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(32) NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `subcategory_id` INT UNSIGNED NOT NULL,
  `time_slot_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` VARCHAR(60) NOT NULL,
  `service_address` TEXT NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `postal_code` VARCHAR(20) NOT NULL,
  `contact_name` VARCHAR(120) NOT NULL,
  `contact_phone` VARCHAR(25) NOT NULL,
  `contact_email` VARCHAR(150) NOT NULL,
  `additional_instructions` TEXT DEFAULT NULL,
  `service_price` DECIMAL(10,2) NOT NULL,
  `additional_charges` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Confirmed', 'Worker Assigned', 'In Progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `cancellation_reason` TEXT DEFAULT NULL,
  `cancelled_by` ENUM('customer', 'admin') DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_code` (`booking_code`),
  KEY `idx_booking_customer` (`customer_id`, `status`),
  KEY `idx_booking_date_slot` (`booking_date`, `time_slot_id`, `status`),
  KEY `idx_booking_category` (`category_id`),
  KEY `idx_booking_subcategory` (`subcategory_id`),
  CONSTRAINT `fk_booking_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_category` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `service_subcategories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_time_slot` FOREIGN KEY (`time_slot_id`) REFERENCES `booking_time_slots` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. worker_assignments
-- ----------------------------------------------------------------------------
CREATE TABLE `worker_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `worker_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NOT NULL,
  `assignment_status` ENUM('Pending', 'Accepted', 'Rejected', 'Completed', 'Reassigned') NOT NULL DEFAULT 'Pending',
  `is_current` TINYINT(1) NOT NULL DEFAULT 1,
  `rejection_reason` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `responded_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_assignment_booking` (`booking_id`, `is_current`),
  KEY `idx_assignment_worker` (`worker_id`, `assignment_status`, `is_current`),
  CONSTRAINT `fk_assignment_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_worker` FOREIGN KEY (`worker_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_assignment_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. payments
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('Cash on Delivery', 'Pay After Service', 'Online Payment (Test/Unavailable)') NOT NULL DEFAULT 'Pay After Service',
  `payment_status` ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
  `transaction_id` VARCHAR(80) DEFAULT NULL,
  `gateway_note` VARCHAR(255) DEFAULT NULL,
  `payment_date` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_booking` (`booking_id`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_payment_customer` (`customer_id`),
  CONSTRAINT `fk_payment_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. invoices
-- ----------------------------------------------------------------------------
CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(40) NOT NULL,
  `booking_id` INT UNSIGNED NOT NULL,
  `payment_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `additional_charges` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `invoice_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_number` (`invoice_number`),
  UNIQUE KEY `uq_invoice_booking` (`booking_id`),
  CONSTRAINT `fk_invoice_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoice_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoice_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. reviews
-- ----------------------------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `subcategory_id` INT UNSIGNED NOT NULL,
  `worker_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `review_message` TEXT NOT NULL,
  `status` ENUM('approved', 'hidden') NOT NULL DEFAULT 'approved',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_booking` (`booking_id`),
  KEY `idx_review_status` (`status`, `rating`),
  KEY `idx_review_subcategory` (`subcategory_id`),
  KEY `idx_review_worker` (`worker_id`),
  CONSTRAINT `fk_review_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `service_subcategories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_worker` FOREIGN KEY (`worker_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('booking', 'assignment', 'payment', 'review', 'system') NOT NULL DEFAULT 'system',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. contact_enquiries
-- ----------------------------------------------------------------------------
CREATE TABLE `contact_enquiries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('Unread', 'Read', 'Replied') NOT NULL DEFAULT 'Unread',
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enquiry_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. activity_logs
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `role` VARCHAR(30) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- INITIAL SEED DATA
-- All seeded user accounts use bcrypt password hash for: password
-- Change passwords immediately after first login!
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`) VALUES
(1, 'TrueCare Administrator', 'admin@truecare.com', '+1 800-555-0100', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active'),
(2, 'Ananya Sharma', 'customer@truecare.com', '+1 555-234-5678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'active'),
(3, 'Priya Menon', 'priya@truecare.com', '+1 555-345-6789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'active'),
(4, 'Rahul Verma', 'rahul@truecare.com', '+1 555-456-7890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'active'),
(5, 'Arjun Nair', 'worker1@truecare.com', '+1 555-701-1001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'worker', 'active'),
(6, 'Meera Patel', 'worker2@truecare.com', '+1 555-701-1002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'worker', 'active'),
(7, 'Vikram Das', 'worker3@truecare.com', '+1 555-701-1003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'worker', 'active'),
(8, 'Sneha Kulkarni', 'worker4@truecare.com', '+1 555-701-1004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'worker', 'active');

INSERT INTO `customer_profiles` (`user_id`, `address`, `city`, `state`, `postal_code`, `landmark`) VALUES
(2, '412 Maplewood Avenue, Apt 4B', 'Austin', 'TX', '78701', 'Near Central Park'),
(3, '88 Oakridge Terrace', 'Austin', 'TX', '78704', 'Opposite Lakeview Plaza'),
(4, '1950 Cedar Lane', 'Round Rock', 'TX', '78664', 'Behind Green Valley School');

INSERT INTO `worker_profiles` (`user_id`, `address`, `city`, `skills`, `experience_years`, `hourly_rate`, `availability_status`, `bio`) VALUES
(5, '124 East 5th Street', 'Austin', 'Full Home Cleaning, Deep Home Cleaning, Bathroom Cleaning, Sanitization', 5, 32.00, 'available', 'Certified deep-cleaning specialist trained in eco-friendly sanitization and residential hygiene.'),
(6, '210 South Congress Ave', 'Austin', 'Kitchen Deep Cleaning, Chimney Cleaning, Stove Cleaning, Cabinet Detailing', 4, 30.00, 'available', 'Kitchen degreasing and appliance hygiene expert with 4+ years of residential service experience.'),
(7, '75 Barton Springs Rd', 'Austin', 'Sofa Cleaning, Mattress Cleaning, Carpet Cleaning, Marble Floor Polishing', 6, 35.00, 'available', 'Upholstery extraction and floor care technician specializing in fabric protection and stain removal.'),
(8, '330 North Lamar Blvd', 'Austin', 'Bedroom Deep Cleaning, Living Room Cleaning, Glass Cleaning, Move-in/Move-out', 3, 28.00, 'busy', 'Detail-oriented residential cleaner focused on living spaces, wardrobes, and move-in readiness.');

-- ----------------------------------------------------------------------------
-- 7 Main Categories
-- ----------------------------------------------------------------------------
INSERT INTO `service_categories` (`id`, `name`, `slug`, `description`, `image`, `status`, `sort_order`) VALUES
(1, 'Home Cleaning', 'home-cleaning', 'Complete top-to-bottom home cleaning solutions tailored for everyday freshness, seasonal deep cleans, and hassle-free moving.', 'assets/images/categories/home-cleaning.svg', 'active', 1),
(2, 'Kitchen Cleaning', 'kitchen-cleaning', 'Heavy-duty degreasing, chimney scrubbing, cabinet detailing, and hygienic sanitization for sparkling, food-safe kitchens.', 'assets/images/categories/kitchen-cleaning.svg', 'active', 2),
(3, 'Bathroom Cleaning', 'bathroom-cleaning', 'Hospital-grade descaling, tile and grout restoration, toilet sanitization, and hard-water stain removal.', 'assets/images/categories/bathroom-cleaning.svg', 'active', 3),
(4, 'Sofa and Upholstery Cleaning', 'sofa-upholstery-cleaning', 'Deep vacuuming, fabric shampooing, allergen extraction, and stain treatment for sofas, mattresses, and chairs.', 'assets/images/categories/sofa-upholstery.svg', 'active', 4),
(5, 'Carpet and Floor Cleaning', 'carpet-floor-cleaning', 'Hot-water extraction, rug conditioning, and machine scrubbing for spotless carpets, marble, and tile floors.', 'assets/images/categories/carpet-floor.svg', 'active', 5),
(6, 'Bedroom Cleaning', 'bedroom-cleaning', 'Dust-free, allergen-controlled bedroom care covering beds, wardrobes, windows, and restful sanitization.', 'assets/images/categories/bedroom-cleaning.svg', 'active', 6),
(7, 'Living Room Cleaning', 'living-room-cleaning', 'Detailed living area care for furniture, glass surfaces, ceiling fans, lighting fixtures, and cozy family spaces.', 'assets/images/categories/living-room.svg', 'active', 7);

-- ----------------------------------------------------------------------------
-- 35 Subcategories (5 per Main Category)
-- ----------------------------------------------------------------------------
INSERT INTO `service_subcategories`
(`id`, `category_id`, `name`, `slug`, `short_description`, `detailed_description`, `features`, `benefits`, `inclusions`, `exclusions`, `image`, `price`, `estimated_duration`, `duration_minutes`, `status`) VALUES

-- Category 1: Home Cleaning
(1, 1, 'Full Home Cleaning', 'full-home-cleaning',
 'Comprehensive end-to-end cleaning of every room, floor, bathroom, and kitchen surface.',
 'Our Full Home Cleaning package covers every livable space in your home with trained professionals, HEPA-filter vacuums, and biodegradable disinfectants for an immaculate finish.',
 'Trained & background-verified team\nEco-safe non-toxic solutions\nHEPA dust & allergen extraction\nAll-room floor scrubbing & mopping',
 'Saves an entire weekend of chores\nEliminates 99.9% surface bacteria\nLeaves every room visibly refreshed',
 'Living room, bedrooms, kitchen exterior & bathrooms\nFloor sweeping, vacuuming, and wet mopping\nCobweb removal and ceiling fan dusting\nDoor handles, switchboards, and balcony sweep',
 'Wall painting or structural repairs\nChandelier dismantling\nHazardous waste disposal',
 'assets/images/services/home-service.svg', 149.00, '4 - 5 Hours', 270, 'active'),

(2, 1, 'Regular Home Cleaning', 'regular-home-cleaning',
 'Scheduled upkeep cleaning designed to keep your home consistently tidy and dust-free.',
 'Ideal for busy families and professionals, Regular Home Cleaning maintains spotless floors, dust-free furniture, and fresh bathrooms on a recurring or one-time basis.',
 'Quick 2-hour turnaround\nConsistent checklist execution\nSafe around kids and pets',
 'Prevents dust and grime buildup\nMaintains daily indoor air quality\nAffordable routine maintenance',
 'Dry dusting of furniture & shelves\nSweeping and disinfecting all floors\nBasic bathroom sink & mirror wipe\nKitchen countertop & sink wipe-down',
 'Inside oven or refrigerator detailing\nHeavy stain restoration\nHigh-exterior window washing',
 'assets/images/services/home-service.svg', 79.00, '2 - 2.5 Hours', 150, 'active'),

(3, 1, 'Deep Home Cleaning', 'deep-home-cleaning',
 'Intensive top-to-bottom sanitization targeting hidden grime, grease, and hard-to-reach corners.',
 'Deep Home Cleaning goes far beyond surface dusting. Our crew uses steam sanitizers, rotary scrubbers, and targeted descalers to restore every corner of your residence.',
 'Steam sanitization for high-touch areas\nMachine floor scrubbing\nDetail brushing of corners and skirting',
 'Removes embedded allergens and stains\nRestores original shine to fixtures\nIdeal before festivals or family events',
 'Deep scrubbing of kitchen & bathroom tiles\nWindow tracks, grills, and sills cleaning\nCabinet exterior degreasing & wiping\nUnder-furniture vacuuming and sanitization',
 'Exterior building facade washing\nPest control chemical spraying\nDeep carpet shampooing (booked separately)',
 'assets/images/services/home-service.svg', 199.00, '5 - 6 Hours', 330, 'active'),

(4, 1, 'Move-in Cleaning', 'move-in-cleaning',
 'Sanitize and prepare an empty residence before unpacking so your family steps into a spotless home.',
 'Designed for newly rented or purchased properties, Move-in Cleaning eliminates construction dust, lingering odors, and previous-occupant residue inside every cabinet and room.',
 'Empty-home intensive sanitization\nInside-cabinet & closet wipe-down\nOdor-neutralizing treatment',
 'Stress-free unpacking experience\nHygienic surfaces from day one\nRemoves fine paint and dust particles',
 'Inside and outside of all empty cabinets & wardrobes\nBathroom descaling and toilet sanitization\nKitchen platform, sink, and exhaust wipe\nWindow panes, sills, and floor machine mopping',
 'Unpacking boxes or furniture assembly\nHeavy debris or construction rubble hauling\nPaint scraping from walls',
 'assets/images/services/home-service.svg', 179.00, '4 - 5 Hours', 270, 'active'),

(5, 1, 'Move-out Cleaning', 'move-out-cleaning',
 'Thorough end-of-tenancy cleaning tailored to pass landlord inspections and secure security deposits.',
 'Leave your previous residence spotless with our checklist-driven Move-out Cleaning covering grease removal, bathroom descaling, and complete floor restoration.',
 'Landlord-inspection checklist\nGrease and hard-water stain removal\nFast same-day completion slots',
 'Helps maximize deposit return\nSaves moving-day energy\nVerified professional quality report',
 'Complete floor scrubbing and mopping\nKitchen degreasing and cabinet interiors\nBathroom fixtures, mirrors, and tiles\nCobweb removal, fans, and balconies',
 'Hauling away discarded furniture\nWall hole patching or repainting\nGarden landscaping',
 'assets/images/services/home-service.svg', 169.00, '4 - 5 Hours', 270, 'active'),

-- Category 2: Kitchen Cleaning
(6, 2, 'Kitchen Deep Cleaning', 'kitchen-deep-cleaning',
 'Complete degreasing and sanitization of kitchen tiles, countertops, exhaust, appliances, and cabinets.',
 'Kitchen Deep Cleaning tackles stubborn cooking oil, burnt splatters, and bacterial buildup across tiles, countertops, sinks, and exterior appliances.',
 'Food-safe heavy-duty degreasers\nTile grout oil removal\nSteam disinfection of prep zones',
 'Eliminates grease odors and pests\nRestores hygienic cooking environment\nProtects kitchen finishes',
 'Wall tile and backsplash degreasing\nCountertop, sink, and faucet descaling\nCabinet exterior & handle sanitization\nAppliance exterior wipe (fridge, microwave, oven)',
 'Dishwashing of stacked utensils\nInternal chimney motor repair\nPlumbing leak fixes',
 'assets/images/services/kitchen-service.svg', 119.00, '3 - 4 Hours', 210, 'active'),

(7, 2, 'Chimney Cleaning', 'chimney-cleaning',
 'Deep filter degreasing and hood cleaning to restore suction power and remove sticky oil deposits.',
 'Our Chimney Cleaning service dismantles baffle or mesh filters, soaks them in heated biodegradable degreasers, and wipes down the inner hood and outer body.',
 'Filter dismantling & hot soak\nHood & oil-collector tray degreasing\nNon-abrasive stainless steel polish',
 'Improves kitchen ventilation & suction\nReduces fire hazards from oil buildup\nExtends chimney motor lifespan',
 'Baffle/mesh filter deep degreasing\nOil collector cup emptying & wash\nOuter canopy and control panel wiping\nSuction area residue removal',
 'Electrical motor rewiring\nDuct pipe replacement\nWall drilling or re-mounting',
 'assets/images/services/kitchen-service.svg', 59.00, '1.5 Hours', 90, 'active'),

(8, 2, 'Kitchen Cabinet Cleaning', 'kitchen-cabinet-cleaning',
 'Interior and exterior degreasing, shelf wiping, and hinge detailing for all kitchen storage units.',
 'Keep pantry shelves and crockery cabinets spotless. We remove sticky finger marks, food crumbs, and oil film from wood, laminate, acrylic, and modular cabinets.',
 'Surface-safe wood & laminate cleaners\nCorner & hinge dust extraction\nOdor-free pantry sanitization',
 'Prevents pantry pests and ants\nExtends cabinet laminate life\nClean, organized storage feel',
 'Exterior door & handle degreasing\nInterior shelf vacuuming & wiping (if emptied)\nTop-loft cabinet dust removal\nGlass cabinet front streak-free polish',
 'Emptying and repacking groceries\nCarpentry hinge replacement\nRepainting cabinet doors',
 'assets/images/services/kitchen-service.svg', 69.00, '2 Hours', 120, 'active'),

(9, 2, 'Stove Cleaning', 'stove-cleaning',
 'Precision cleaning of gas hobs, glass cooktops, burners, grates, and ignition knobs.',
 'Baked-on spills and clogged burner ports reduce flame efficiency. Our technicians carefully clean burner rings, cast-iron grates, drip trays, and tempered glass tops.',
 'Scratch-free glass hob polishing\nBurner port carbon clearing\nDrip tray & knob detailing',
 'Restores even blue flame efficiency\nRemoves burnt carbon odor\nSparkling showroom-like cooktop',
 'Burner head & ring soaking and scrubbing\nPan support grate degreasing\nKnob & ignition plate detailing\nGlass/stainless steel top buffing',
 'Gas pipeline or valve repair\nReplacement of broken igniters\nInternal oven thermostat service',
 'assets/images/services/kitchen-service.svg', 39.00, '1 Hour', 60, 'active'),

(10, 2, 'Sink Cleaning', 'sink-cleaning',
 'Intensive descaling, drain deodorizing, and stain removal for stainless steel, granite, or ceramic sinks.',
 'Kitchen sinks harbor more bacteria than most household surfaces. We remove limescale, tea/coffee stains, soap scum, and foul drain odors cleanly.',
 'Descaling around taps & joints\nEnzyme drain deodorizing\nMirror-shine steel buffing',
 'Eliminates sink drain odors\nRemoves cloudy hard-water spots\nHygienic dish-prep zone',
 'Sink basin deep scrub & stain removal\nFaucet, aerator, and backsplash descaling\nDrain strainer & basket sanitization\nUnder-sink cabinet base wipe-down',
 'Unclogging blocked main pipes\nFaucet cartridge replacement\nGarbage disposal repair',
 'assets/images/services/kitchen-service.svg', 29.00, '45 Mins', 45, 'active'),

-- Category 3: Bathroom Cleaning
(11, 3, 'Bathroom Deep Cleaning', 'bathroom-deep-cleaning',
 'Full bathroom restoration covering wall tiles, floor grout, WC, shower glass, mirrors, and exhaust.',
 'Our Bathroom Deep Cleaning eliminates soap scum, mold spores, limescale, and yellow hard-water stains using hospital-grade yet surface-safe descalers.',
 'Hard-water & soap-scum removal\nTile & grout machine brushing\n99.9% germ & odor elimination',
 'Brighter tiles and streak-free glass\nRemoves mold and mildew buildup\nFresh, hygienic restroom',
 'Floor and wall tile scrubbing\nWC bowl, rim, and exterior disinfection\nShower glass, faucets, and showerhead descaling\nMirror, vanity, and exhaust fan wipe',
 'Tile regrouting or waterproofing\nPlumbing fixture replacement\nCeiling leakage repair',
 'assets/images/services/bathroom-service.svg', 65.00, '1.5 - 2 Hours', 105, 'active'),

(12, 3, 'Toilet Cleaning', 'toilet-cleaning',
 'Targeted deep disinfection and mineral-ring removal for commodes, cisterns, and surrounding floor.',
 'Focuses on thorough sanitization of toilet bowls, flush tanks, hinges, bidet sprays, and adjacent tile edges to eliminate stains and bacteria.',
 'Under-rim mineral ring removal\nDisinfectant misting on touchpoints\nAnti-odor sanitization',
 'Hygienic germ-free toilet\nRemoves stubborn yellow rings\nQuick 45-minute service',
 'Inner bowl, S-bend, and under-rim descaling\nSeat, lid, hinges, and cistern disinfection\nJet spray & flush button sanitizing\nSurrounding floor & wall edge mopping',
 'Toilet blockage snaking\nFlush tank mechanism repair\nSeat replacement',
 'assets/images/services/bathroom-service.svg', 29.00, '45 Mins', 45, 'active'),

(13, 3, 'Tile and Grout Cleaning', 'tile-and-grout-cleaning',
 'High-torque rotary brushing and grout brightening to lift embedded dirt from bathroom tiles.',
 'Darkened grout lines make even clean bathrooms look dated. We agitate and extract deep-seated grime from ceramic, porcelain, and stone tile joints.',
 'Motorized grout brush agitation\nNon-acidic safe stone options\nSteam rinse extraction',
 'Restores original grout color\nPrevents slippery biofilm on floors\nProtects tile glaze',
 'Floor & wall grout line scrubbing\nCorner silicone mold cleaning\nHigh-pressure rinse and dry wipe\nAnti-bacterial sealant finish',
 'Cracked tile replacement\nEpoxy grout re-filling\nSub-floor waterproofing',
 'assets/images/services/bathroom-service.svg', 55.00, '1.5 Hours', 90, 'active'),

(14, 3, 'Shower Cleaning', 'shower-cleaning',
 'Crystal-clear restoration of glass shower enclosures, rain showerheads, mixers, and drain traps.',
 'Removes milky hard-water deposits from toughened glass doors, chrome mixers, and shower trays, restoring clarity and smooth water flow.',
 'Glass scale & water-spot polish\nChrome fixture brightening\nShowerhead nozzle descaling',
 'Crystal-clear shower partitions\nRestores clogged showerhead spray\nPrevents permanent glass etching',
 'Glass enclosure interior & exterior polish\nDoor tracks and hinges cleaning\nMixer taps, rain shower, and handheld hose descaling\nShower tray & drain cover wash',
 'Glass door alignment or hinge repair\nSilicone caulk replacement\nConcealed valve plumbing',
 'assets/images/services/bathroom-service.svg', 45.00, '1 Hour', 60, 'active'),

(15, 3, 'Bathroom Sanitization', 'bathroom-sanitization',
 'Disinfectant misting and high-touch hygiene treatment for restrooms in homes and guest suites.',
 'Ideal after illness, guests, or travel, Bathroom Sanitization pairs surface disinfection with eco-safe antimicrobial misting across fixtures and ventilation.',
 'EPA-grade quaternary/botanical sanitizers\nTouchpoint & handle focus\nDeodorizing air freshness',
 'Neutralizes viruses and odor bacteria\nResidue-free quick drying\nPeace of mind for families',
 'Disinfection of taps, flushes, switches, and latches\nSanitizing vanity, sink, and toilet exterior\nDrain odor neutralization\nMopping with hospital-grade disinfectant',
 'Heavy hard-water descaling\nMold-damaged drywall removal\nExhaust motor servicing',
 'assets/images/services/bathroom-service.svg', 39.00, '1 Hour', 60, 'active'),

-- Category 4: Sofa and Upholstery Cleaning
(16, 4, 'Sofa Cleaning', 'sofa-cleaning',
 'Deep extraction shampooing and stain treatment for fabric, microfiber, and leatherette sofas.',
 'Our 4-step Sofa Cleaning process vacuums dust mites, treats spots, shampoos fabric with low-moisture foam, and extracts dirty water for rapid drying.',
 'Industrial wet-and-dry vacuum extraction\nColor-safe fabric shampoo\nDust mite & pet hair removal',
 'Revives sofa color and softness\nRemoves food spills and odors\nDries within 3-4 hours',
 'Dry vacuuming of cushions and crevices\nTargeted spot & stain pre-treatment\nFoam shampooing & brush agitation\nMoisture extraction & sanitizer mist',
 'Leather re-dyeing or tear stitching\nFoam cushion replacement\nDry-cleaning silk heirloom tapestries',
 'assets/images/services/upholstery-service.svg', 75.00, '1.5 - 2 Hours', 105, 'active'),

(17, 4, 'Mattress Cleaning', 'mattress-cleaning',
 'UV-assisted vacuuming, steam sanitization, and stain extraction for healthier sleep.',
 'Mattresses trap dead skin cells, sweat stains, and dust mites. We deep-extract allergens from both sides and sanitize the ticking fabric safely.',
 'High-suction allergen extraction\nSweat & spill stain treatment\nDeodorizing sanitizer mist',
 'Reduces nighttime allergies & sneezing\nEliminates musty mattress odors\nExtends mattress hygiene life',
 'Both-side deep HEPA vacuuming\nTargeted enzymatic spot treatment\nLow-moisture steam/foam sanitization\nEdge piping and tuft detailing',
 'Mattress spring or foam repair\nZipper replacement\nComplete flood-water restoration',
 'assets/images/services/upholstery-service.svg', 59.00, '1 - 1.5 Hours', 75, 'active'),

(18, 4, 'Chair Cleaning', 'chair-cleaning',
 'Fabric shampooing, frame wiping, and stain removal for dining, accent, and ergonomic office chairs.',
 'Restore dining sets and work-from-home chairs by removing coffee rings, hand oils, and trapped dust from padded seats, backrests, and armrests.',
 'Upholstery foam extraction\nWood/metal frame polishing\nQuick-dry formula',
 'Refreshes dining & study spaces\nEliminates armrest grime\nProlongs upholstery life',
 'Vacuuming and spot pre-treatment (up to 6 chairs)\nSeat & backrest fabric shampoo extraction\nLeg, caster, and frame wipe-down\nFabric deodorizer application',
 'Hydraulic gas-lift repair\nRe-upholstering torn fabric\nWood varnish refinishing',
 'assets/images/services/upholstery-service.svg', 49.00, '1 Hour', 60, 'active'),

(19, 4, 'Cushion Cleaning', 'cushion-cleaning',
 'Gentle sanitization and stain lifting for throw pillows, sofa bolsters, and outdoor seat cushions.',
 'Keep decorative and daily-use cushions bright and allergen-free with fabric-appropriate foam cleansing and odor neutralization.',
 'Delicate fabric-safe shampoo\nDust mite extraction\nFresh botanical scent',
 'Brightens living room accents\nSafe for sensitive skin\nRemoves pet dander',
 'Deep vacuuming of up to 10 cushions\nSpot removal and gentle foam wash\nMoisture extraction & shaping\nSanitizing mist finish',
 'Feather insert replacement\nZipper tailoring\nDry-clean-only silk beading',
 'assets/images/services/upholstery-service.svg', 35.00, '1 Hour', 60, 'active'),

(20, 4, 'Upholstery Cleaning', 'upholstery-cleaning',
 'Custom fabric care for headboards, ottomans, recliners, curtains-in-place, and fabric panels.',
 'Tailored upholstery treatment across varied household textiles to lift grime, allergens, and stale odors without over-wetting delicate backing.',
 'pH-balanced textile detergents\nLow-moisture extraction\nAllergen & odor neutralization',
 'Protects delicate weaves\nConsistent clean across all seating\nFast drying turnaround',
 'Fabric type inspection & vacuuming\nPre-spotting of stains and armrests\nFoam encapsulation / extraction clean\nFrame & trim wipe-down',
 'Structural recliner mechanism repair\nDetached curtain laundering\nLeather cracking restoration',
 'assets/images/services/upholstery-service.svg', 89.00, '2 Hours', 120, 'active'),

-- Category 5: Carpet and Floor Cleaning
(21, 5, 'Carpet Cleaning', 'carpet-cleaning',
 'Hot-water extraction and rotary shampooing to remove deep dirt, traffic marks, and allergens.',
 'Our Carpet Cleaning revitalizes wall-to-wall carpeting and high-traffic hallways by lifting embedded grit that regular vacuuming leaves behind.',
 'Hot-water extraction machine\nPre-spray traffic lane treatment\nPet odor neutralizer',
 'Restores plush carpet pile\nImproves indoor air quality\nRemoves stubborn footprints & spills',
 'Pre-vacuuming of entire carpet area\nHigh-traffic & stain pre-conditioning\nRotary brush & hot-water extraction\nGrooming pile for faster drying',
 'Carpet stretching or re-seaming\nBurn hole patching\nHeavy furniture moving (piano/safes)',
 'assets/images/services/floor-service.svg', 85.00, '2 Hours', 120, 'active'),

(22, 5, 'Rug Cleaning', 'rug-cleaning',
 'Careful fiber-safe washing and extraction for wool, synthetic, shaggy, and woven area rugs.',
 'Area rugs collect grit at their base that wears down fibers. We tailor extraction pressure and pH-neutral cleansers to protect dyes and fringes.',
 'Dye-safe pH-neutral solution\nFringe & edge detailing\nDeep grit extraction',
 'Preserves vibrant rug patterns\nPrevents premature fiber wear\nAllergen-free floor comfort',
 'Both-side dry vacuuming\nStain pre-treatment and gentle shampooing\nLow-moisture extraction rinse\nFringe comb and odor treatment',
 'Antique Persian hand-weaving repair\nOff-site dry cleaning pickup\nMoth damage re-tufting',
 'assets/images/services/floor-service.svg', 65.00, '1.5 Hours', 90, 'active'),

(23, 5, 'Floor Deep Cleaning', 'floor-deep-cleaning',
 'Single-disc machine scrubbing and wet vacuuming to restore dull residential floors.',
 'Ideal for heavily soiled floors across kitchens, hallways, and living spaces. Machine scrubbing lifts ingrained dirt from textured surfaces effortlessly.',
 'Single-disc rotary scrubber\nWet-vacuum slurry extraction\nSkirting & corner hand detailing',
 'Removes years of mop-residue haze\nSlip-free clean finish\nZero manual scrubbing strain',
 'Sweeping & debris clearing\nMachine scrubbing with neutral cleaner\nCorner and baseboard hand brushing\nWet vacuuming and clean water rinse',
 'Wooden parquet sanding\nConcrete leveling\nOutdoor driveway pressure washing',
 'assets/images/services/floor-service.svg', 95.00, '2.5 Hours', 150, 'active'),

(24, 5, 'Marble Floor Cleaning', 'marble-floor-cleaning',
 'pH-neutral deep cleaning and buffing specially formulated to protect natural marble and stone.',
 'Acidic cleaners etch natural marble. Our specialists use stone-safe pH-neutral solutions and soft polishing pads to lift dullness and bring out natural veining.',
 '100% acid-free stone-safe products\nSoft pad luster buffing\nGrout-safe gentle agitation',
 'Protects expensive marble from etching\nEnhances natural gloss\nRemoves cloudy soap film',
 'Dry dust mopping with microfiber\nNeutral stone cleaner machine wash\nSlurry extraction & clear rinse\nSoft-pad buffing finish',
 'Diamond grinding for deep scratches\nCrack epoxy filling\nGranite countertop cutting',
 'assets/images/services/floor-service.svg', 115.00, '3 Hours', 180, 'active'),

(25, 5, 'Tile Floor Cleaning', 'tile-floor-cleaning',
 'Deep scrubbing of ceramic, vitrified, and porcelain tiles along with dark floor grout lines.',
 'Restores bright, uniform tile floors across your home by stripping oily mop residue and lifting grime from textured tile pores and grout joints.',
 'High-RPM tile pad scrubbing\nGrout line detailing\nFast-dry streak-free finish',
 'Brightens discolored floor grout\nEliminates sticky kitchen/hall film\nSafe for glazed and matte tiles',
 'Dry sweep & vacuum of floor joints\nDetergent dwell & rotary scrubbing\nGrout brush treatment along traffic paths\nWet-vac extraction and dry mop',
 'Broken tile replacement\nSub-floor leveling\nEpoxy regrouting',
 'assets/images/services/floor-service.svg', 79.00, '2 Hours', 120, 'active'),

-- Category 6: Bedroom Cleaning
(26, 6, 'Bedroom Deep Cleaning', 'bedroom-deep-cleaning',
 'Thorough dust-mite control, furniture detailing, window cleaning, and floor sanitization for bedrooms.',
 'Turn your bedroom into a calm, allergen-free sanctuary. We clean behind headboards, under beds, ceiling fans, wardrobes, windows, and floors.',
 'HEPA under-bed & corner vacuuming\nSwitchboard & door handle sanitizing\nWindow track & sill cleaning',
 'Supports deeper, healthier sleep\nEliminates hidden dust bunnies\nFresh, clutter-free ambiance',
 'Ceiling fan, AC vents exterior, and cobweb dusting\nBed frame, headboard, and nightstand wiping\nWardrobe exterior & mirror polishing\nFloor vacuuming and disinfectant mopping',
 'Laundry folding or ironing\nMattress wet shampooing (add-on)\nCurtain dry cleaning',
 'assets/images/services/bedroom-service.svg', 69.00, '2 Hours', 120, 'active'),

(27, 6, 'Wardrobe Cleaning', 'wardrobe-cleaning',
 'Interior shelf vacuuming, hanger rod wiping, mirror polishing, and anti-mustiness treatment.',
 'Wardrobes collect lint, dust, and humidity odors. Our crew wipes interior shelves, drawers, sliding tracks, and exterior doors cleanly.',
 'Wood & laminate-safe polish\nSliding door track vacuuming\nAnti-odor shelf sanitization',
 'Keeps clothes fresh and dust-free\nSmooth sliding door movement\nPrevents musty closet smell',
 'Exterior door & handle wiping\nInterior shelves & drawer cleaning (when emptied)\nMirror & glass panel polishing\nTop-of-wardrobe dust removal',
 'Decluttering or folding garments\nCarpentry track or hinge repair\nMothball chemical treatment',
 'assets/images/services/bedroom-service.svg', 49.00, '1.5 Hours', 90, 'active'),

(28, 6, 'Bed Cleaning', 'bed-cleaning',
 'Detailed cleaning of bed frames, hydraulic storage boxes, headboards, and under-bed floor zones.',
 'Dust and lint accumulate rapidly around bed slats, storage boxes, and upholstered headboards. We thoroughly vacuum, wipe, and sanitize the entire bed structure.',
 'Box-storage interior vacuuming\nHeadboard & side rail detailing\nAllergen-free wiping',
 'Removes hidden dust under mattress\nKeeps stored bedding clean\nIdeal for seasonal upkeep',
 'Headboard, footboard, and side rail dusting/wiping\nUnder-bed or hydraulic storage vacuuming\nSlat and frame sanitization\nSurrounding floor mopping',
 'Mattress wet extraction\nBed frame carpentry repair\nLinen laundering',
 'assets/images/services/bedroom-service.svg', 39.00, '1 Hour', 60, 'active'),

(29, 6, 'Window Cleaning', 'window-cleaning',
 'Streak-free glass washing along with deep vacuuming of sliding channels, mosquito mesh, and grills.',
 'Let natural sunlight pour in with spotless glass panes, dust-free mosquito screens, and debris-free sliding window tracks.',
 'Streak-free glass squeegee finish\nTrack & channel crevice vacuum\nMesh screen washing',
 'Maximizes natural daylight\nSmooth window sliding operation\nRemoves trapped outdoor soot',
 'Interior & accessible exterior glass cleaning\nWindow track vacuuming & wet wipe\nMosquito net & security grill dusting\nWindow sill & latch sanitization',
 'High-rise exterior rope work\nBroken glass pane replacement\nFrame repainting',
 'assets/images/services/bedroom-service.svg', 45.00, '1 - 1.5 Hours', 75, 'active'),

(30, 6, 'Bedroom Sanitization', 'bedroom-sanitization',
 'Complete touchpoint disinfection and allergen-reducing sanitization for bedrooms and nurseries.',
 'Specially formulated for families with kids, elders, or recovering patients—sanitizing doorknobs, switches, study desks, bed rails, and floors.',
 'Child & pet-safe disinfectant\nHigh-touch surface focus\nOdor-neutralizing air mist',
 'Reduces cross-contamination risks\nZero harsh chemical fumes\nFast 1-hour turnaround',
 'Bed frame, nightstands, and study desk disinfection\nSwitches, handles, and remote sanitizing\nCloset handles and floor disinfectant mop\nGentle sanitizing misting',
 'Deep stain scrubbing\nPest fumigation\nCarpet shampooing',
 'assets/images/services/bedroom-service.svg', 42.00, '1 Hour', 60, 'active'),

-- Category 7: Living Room Cleaning
(31, 7, 'Living Room Deep Cleaning', 'living-room-deep-cleaning',
 'Complete refresh of your main living and dining space, from ceiling corners and TV units to floors.',
 'The living room is the heart of your home. We thoroughly dust, vacuum, polish glass, clean fans, wipe furniture, and scrub floors for guest-ready elegance.',
 'Complete top-to-bottom checklist\nTV console & decor careful dusting\nFloor sanitization & glass polish',
 'Instant guest-ready living space\nProtects electronics from dust\nFresh, welcoming atmosphere',
 'Cobweb removal, ceiling fans & AC exterior\nTV unit, bookshelves, and coffee table detailing\nSofa dry vacuuming & cushion fluffing\nGlass doors, mirrors, and floor wet mopping',
 'TV screen internal repair\nChandelier electrical dismantling\nSofa wet shampooing (booked separately)',
 'assets/images/services/living-room-service.svg', 85.00, '2 - 2.5 Hours', 135, 'active'),

(32, 7, 'Furniture Cleaning', 'furniture-cleaning',
 'Polishing and dust removal for wooden tables, consoles, bookshelves, sideboards, and decor.',
 'Preserve the natural grain and luster of your household furniture with gentle microfiber dusting and non-greasy wood/laminate conditioning.',
 'Streak-free wood & laminate care\nCarving & edge brush dusting\nBrass & metal handle polish',
 'Restores warm furniture sheen\nPrevents dry surface cracking\nDust-free shelving',
 'Dining table, chairs, and center table wipe\nTV cabinet, console, and display rack dusting\nDoors, frames, and handrail wiping\nConditioning polish on wood surfaces',
 'Wood scratch sanding or re-polishing\nCarpentry repair\nHeavy antique restoration',
 'assets/images/services/living-room-service.svg', 55.00, '1.5 Hours', 90, 'active'),

(33, 7, 'Glass Cleaning', 'glass-cleaning',
 'Crystal-clear cleaning for French doors, balcony sliders, mirrors, glass partitions, and tabletops.',
 'Eliminate fingerprints, smudges, and haze from all interior glass surfaces and balcony sliding doors using ammonia-free, streak-free solutions.',
 'Ammonia-free streakless polish\nProfessional rubber squeegee technique\nFrame & track wiping',
 'Sparkling distortion-free glass\nSafe for tinted and frosted glass\nEnhances home brightness',
 'Balcony glass doors & partitions\nDining & coffee glass tabletops\nWall mirrors and decorative glass panels\nAluminum/uPVC frame wiping',
 'Unsafe high-rise outer glass\nHard-water glass scratch buffing\nGlass tint removal',
 'assets/images/services/living-room-service.svg', 45.00, '1 Hour', 60, 'active'),

(34, 7, 'Fan Cleaning', 'fan-cleaning',
 'Safe, mess-free dust removal and blade degreasing for ceiling, wall-mounted, and exhaust fans.',
 'Ceiling fan blades collect thick oily dust that circulates when switched on. We use drop-cloth protection and anti-static cleaners to leave blades spotless.',
 'Drop-cloth mess-free protection\nAnti-static blade wipe\nMotor housing & downrod detailing',
 'Cleaner airflow without flying dust\nQuieter balanced fan operation\nSaves ladder climbing risk',
 'Up to 5 ceiling or wall fans\nBlade top, edge, and bottom degreasing\nMotor canopy and rod wiping\nSwitchboard wipe-down',
 'Fan capacitor or motor repair\nNew fan electrical installation\nCeiling height above 14 ft without scaffold',
 'assets/images/services/living-room-service.svg', 29.00, '45 Mins', 45, 'active'),

(35, 7, 'Living Room Sanitization', 'living-room-sanitization',
 'High-touch surface disinfection for family gathering zones, remotes, handles, tables, and floors.',
 'Keep shared living areas safe after gatherings or flu season with targeted antimicrobial wiping and residue-free misting.',
 'Food-contact & kid-safe formula\nHigh-touch electronics-safe wipe\nRapid-dry sanitization',
 'Protects high-traffic family zones\nRemoves odors from pets or guests\nImmediate room usability',
 'Dining tables, armrests, and switches sanitizing\nDoor handles, railings, and intercoms\nFloor disinfectant mopping\nGentle deodorizing mist',
 'Deep carpet or sofa wet wash\nWall painting\nHVAC internal duct cleaning',
 'assets/images/services/living-room-service.svg', 49.00, '1 Hour', 60, 'active');

-- ----------------------------------------------------------------------------
-- Booking Time Slots
-- ----------------------------------------------------------------------------
INSERT INTO `booking_time_slots` (`id`, `slot_label`, `start_time`, `end_time`, `max_capacity`, `status`) VALUES
(1, '08:00 AM - 10:00 AM', '08:00:00', '10:00:00', 4, 'active'),
(2, '10:00 AM - 12:00 PM', '10:00:00', '12:00:00', 4, 'active'),
(3, '12:00 PM - 02:00 PM', '12:00:00', '14:00:00', 4, 'active'),
(4, '02:00 PM - 04:00 PM', '14:00:00', '16:00:00', 4, 'active'),
(5, '04:00 PM - 06:00 PM', '16:00:00', '18:00:00', 4, 'active'),
(6, '06:00 PM - 08:00 PM', '18:00:00', '20:00:00', 3, 'active');

-- ----------------------------------------------------------------------------
-- Sample Bookings, Assignments, Payments, Invoices, Reviews, Notifications
-- ----------------------------------------------------------------------------
INSERT INTO `bookings`
(`id`, `booking_code`, `customer_id`, `category_id`, `subcategory_id`, `time_slot_id`, `booking_date`, `booking_time`, `service_address`, `city`, `postal_code`, `contact_name`, `contact_phone`, `contact_email`, `additional_instructions`, `service_price`, `additional_charges`, `total_amount`, `status`, `cancellation_reason`, `cancelled_by`) VALUES
(1, 'TC-20261210-1001', 2, 1, 3, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:00 AM - 12:00 PM', '412 Maplewood Avenue, Apt 4B', 'Austin', '78701', 'Ananya Sharma', '+1 555-234-5678', 'customer@truecare.com', 'Please focus on balcony sliding tracks and kitchen corners.', 199.00, 0.00, 199.00, 'Completed', NULL, NULL),
(2, 'TC-20261212-1002', 3, 2, 6, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:00 AM - 10:00 AM', '88 Oakridge Terrace', 'Austin', '78704', 'Priya Menon', '+1 555-345-6789', 'priya@truecare.com', 'Use eco-safe cleaner near baby bottles.', 119.00, 10.00, 129.00, 'Completed', NULL, NULL),
(3, 'TC-20261214-1003', 4, 4, 16, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '02:00 PM - 04:00 PM', '1950 Cedar Lane', 'Round Rock', '78664', 'Rahul Verma', '+1 555-456-7890', 'rahul@truecare.com', 'L-shaped 5-seater fabric sofa.', 75.00, 0.00, 75.00, 'Completed', NULL, NULL),
(4, 'TC-20261216-1004', 2, 3, 11, 2, CURDATE(), '10:00 AM - 12:00 PM', '412 Maplewood Avenue, Apt 4B', 'Austin', '78701', 'Ananya Sharma', '+1 555-234-5678', 'customer@truecare.com', 'Master bathroom glass partition has hard-water spots.', 65.00, 0.00, 65.00, 'In Progress', NULL, NULL),
(5, 'TC-20261217-1005', 3, 5, 24, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '12:00 PM - 02:00 PM', '88 Oakridge Terrace', 'Austin', '78704', 'Priya Menon', '+1 555-345-6789', 'priya@truecare.com', 'Italian marble in living and dining area.', 115.00, 0.00, 115.00, 'Worker Assigned', NULL, NULL),
(6, 'TC-20261218-1006', 4, 6, 26, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00 AM - 12:00 PM', '1950 Cedar Lane', 'Round Rock', '78664', 'Rahul Verma', '+1 555-456-7890', 'rahul@truecare.com', 'Ring bell twice on arrival.', 69.00, 0.00, 69.00, 'Confirmed', NULL, NULL),
(7, 'TC-20261219-1007', 2, 7, 31, 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '04:00 PM - 06:00 PM', '412 Maplewood Avenue, Apt 4B', 'Austin', '78701', 'Ananya Sharma', '+1 555-234-5678', 'customer@truecare.com', 'Call 15 minutes before reaching.', 85.00, 0.00, 85.00, 'Pending', NULL, NULL),
(8, 'TC-20261211-1008', 4, 2, 7, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '02:00 PM - 04:00 PM', '1950 Cedar Lane', 'Round Rock', '78664', 'Rahul Verma', '+1 555-456-7890', 'rahul@truecare.com', 'Rescheduling to next week.', 59.00, 0.00, 59.00, 'Cancelled', 'Schedule changed due to travel plans.', 'customer');

INSERT INTO `worker_assignments` (`booking_id`, `worker_id`, `assigned_by`, `assignment_status`, `is_current`, `notes`, `assigned_at`, `responded_at`, `completed_at`) VALUES
(1, 5, 1, 'Completed', 1, 'Assigned deep cleaning lead.', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 6, 1, 'Completed', 1, 'Kitchen specialist assigned.', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 7, 1, 'Completed', 1, 'Bring wet extraction vacuum.', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 5, 1, 'Accepted', 1, 'Descaling kit required.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
(5, 7, 1, 'Pending', 1, 'Stone-safe marble buffing pads needed.', NOW(), NULL, NULL);

INSERT INTO `payments` (`booking_id`, `customer_id`, `amount`, `payment_method`, `payment_status`, `transaction_id`, `gateway_note`, `payment_date`) VALUES
(1, 2, 199.00, 'Pay After Service', 'Paid', 'TXN-TC-1001', 'Collected upon service completion.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 3, 129.00, 'Cash on Delivery', 'Paid', 'TXN-TC-1002', 'Cash received by technician & confirmed by admin.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 4, 75.00, 'Pay After Service', 'Paid', 'TXN-TC-1003', 'Settled after upholstery inspection.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 2, 65.00, 'Pay After Service', 'Pending', NULL, 'Payable upon service completion.', NULL),
(5, 3, 115.00, 'Cash on Delivery', 'Pending', NULL, 'Payable upon service completion.', NULL),
(6, 4, 69.00, 'Pay After Service', 'Pending', NULL, 'Payable upon service completion.', NULL),
(7, 2, 85.00, 'Pay After Service', 'Pending', NULL, 'Payable upon service completion.', NULL),
(8, 4, 59.00, 'Cash on Delivery', 'Failed', NULL, 'Booking cancelled prior to service.', NULL);

INSERT INTO `invoices` (`invoice_number`, `booking_id`, `payment_id`, `customer_id`, `subtotal`, `additional_charges`, `total_amount`, `invoice_date`) VALUES
('INV-2026-1001', 1, 1, 2, 199.00, 0.00, 199.00, DATE_SUB(NOW(), INTERVAL 6 DAY)),
('INV-2026-1002', 2, 2, 3, 119.00, 10.00, 129.00, DATE_SUB(NOW(), INTERVAL 4 DAY)),
('INV-2026-1003', 3, 3, 4, 75.00, 0.00, 75.00, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `reviews` (`booking_id`, `customer_id`, `subcategory_id`, `worker_id`, `rating`, `review_message`, `status`) VALUES
(1, 2, 3, 5, 5, 'Arjun and the TrueCare team transformed our apartment! Even the window channels and bathroom grout look brand new.', 'approved'),
(2, 3, 6, 6, 5, 'Meera cleaned our chimney and kitchen tiles thoroughly without leaving any chemical smell. Highly recommended!', 'approved'),
(3, 4, 16, 7, 4, 'Very professional sofa shampooing service. Coffee stains disappeared and the fabric dried quickly.', 'approved');

INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `link`, `is_read`) VALUES
(2, 'Service In Progress', 'Your Bathroom Deep Cleaning (TC-20261216-1004) is currently in progress with Arjun Nair.', 'booking', 'customer/bookings/view.php?id=4', 0),
(2, 'Invoice Ready', 'Your invoice INV-2026-1001 for Deep Home Cleaning is available for download.', 'payment', 'customer/invoices/view.php?id=1', 1),
(5, 'Active Job Today', 'Bathroom Deep Cleaning (TC-20261216-1004) is scheduled for today 10:00 AM - 12:00 PM.', 'assignment', 'worker/bookings/view.php?id=4', 0),
(7, 'New Job Assigned', 'You have been assigned to Marble Floor Cleaning (TC-20261217-1005). Please accept or respond.', 'assignment', 'worker/assignments/index.php', 0),
(1, 'New Pending Booking', 'Ananya Sharma booked Living Room Deep Cleaning (TC-20261219-1007).', 'booking', 'admin/bookings/view.php?id=7', 0);

INSERT INTO `contact_enquiries` (`name`, `email`, `phone`, `subject`, `message`, `status`) VALUES
('Kavita Rao', 'kavita.rao@example.com', '+1 555-812-3344', 'Custom Villa Deep Cleaning Quote', 'Hi TrueCare team, we have a 4-bedroom villa and would like to know if we can combine Deep Home Cleaning with Sofa Cleaning.', 'Unread'),
('Daniel Brooks', 'daniel.b@example.com', '+1 555-923-7788', 'Weekend Slot Availability', 'Do you offer Chimney Cleaning and Stove Cleaning together on Saturday mornings?', 'Read');

INSERT INTO `activity_logs` (`user_id`, `role`, `action`, `description`) VALUES
(1, 'admin', 'System Initialized', 'TrueCare database seeded with 7 categories, 35 subcategories, and initial records.'),
(5, 'worker', 'Status Updated', 'Arjun Nair marked booking TC-20261216-1004 as In Progress.'),
(2, 'customer', 'Booking Created', 'Ananya Sharma placed booking TC-20261219-1007 for Living Room Deep Cleaning.');
