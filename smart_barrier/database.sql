DROP DATABASE IF EXISTS `smart_barrier_db`;
CREATE DATABASE `smart_barrier_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smart_barrier_db`;

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `role` ENUM('admin', 'security', 'resident') NOT NULL DEFAULT 'resident',
    `status` ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `residential_complexes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `city` VARCHAR(80) NOT NULL,
    `address` VARCHAR(200) NOT NULL,
    `total_buildings` INT NOT NULL DEFAULT 1,
    `management_company` VARCHAR(120) NOT NULL,
    `contact_phone` VARCHAR(25) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `apartments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `complex_id` INT NOT NULL,
    `owner_id` INT NOT NULL,
    `building_number` VARCHAR(20) NOT NULL,
    `entrance_number` INT NOT NULL,
    `floor` INT NOT NULL,
    `apartment_number` VARCHAR(20) NOT NULL,
    `area_sqm` DECIMAL(6,2) NOT NULL,
    `parking_quota` INT NOT NULL DEFAULT 1,
    CONSTRAINT `fk_apt_complex` FOREIGN KEY (`complex_id`) REFERENCES `residential_complexes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_apt_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `barriers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `complex_id` INT NOT NULL,
    `device_name` VARCHAR(100) NOT NULL,
    `device_type` ENUM('Шлагбаум', 'Відкатні ворота', 'Розпашні ворота') NOT NULL,
    `location_description` VARCHAR(200) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `mac_address` VARCHAR(17) NOT NULL,
    `current_state` ENUM('closed', 'open', 'maintenance') NOT NULL DEFAULT 'closed',
    `last_ping` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_barrier_complex` FOREIGN KEY (`complex_id`) REFERENCES `residential_complexes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT NOT NULL,
    `license_plate` VARCHAR(15) NOT NULL UNIQUE,
    `brand` VARCHAR(50) NOT NULL,
    `model` VARCHAR(50) NOT NULL,
    `color` VARCHAR(30) NOT NULL,
    `vehicle_type` ENUM('Легковий', 'Позашляховик', 'Електрокар', 'Мотоцикл') NOT NULL DEFAULT 'Легковий',
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_vehicle_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `guest_passes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `created_by` INT NOT NULL,
    `barrier_id` INT NOT NULL,
    `guest_name` VARCHAR(100) NOT NULL,
    `guest_phone` VARCHAR(25) NOT NULL,
    `license_plate` VARCHAR(15) NOT NULL,
    `purpose` VARCHAR(150) NOT NULL,
    `valid_from` DATETIME NOT NULL,
    `valid_until` DATETIME NOT NULL,
    `pass_status` ENUM('active', 'used', 'expired') NOT NULL DEFAULT 'active',
    CONSTRAINT `fk_pass_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pass_barrier` FOREIGN KEY (`barrier_id`) REFERENCES `barriers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `access_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `barrier_id` INT NOT NULL,
    `user_id` INT NULL,
    `recognized_plate` VARCHAR(15) NOT NULL,
    `access_method` ENUM('LPR-камера', 'Веб-інтерфейс', 'Гостьова перепустка', 'Пульт охорони') NOT NULL,
    `direction` ENUM('В''їзд', 'Виїзд') NOT NULL DEFAULT 'В''їзд',
    `decision` ENUM('granted', 'denied') NOT NULL,
    `denial_reason` VARCHAR(150) NULL,
    `event_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_log_barrier` FOREIGN KEY (`barrier_id`) REFERENCES `barriers`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `maintenance_tickets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `barrier_id` INT NOT NULL,
    `reported_by` INT NOT NULL,
    `issue_title` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `priority` ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
    `status` ENUM('new', 'in_progress', 'resolved') NOT NULL DEFAULT 'new',
    `technician_note` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ticket_barrier` FOREIGN KEY (`barrier_id`) REFERENCES `barriers`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ticket_user` FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Пароль для всіх тестових акаунтів: 123456
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `phone`, `role`, `status`) VALUES
('Коваленко Олександр Ігорович', 'admin@smartjk.ua', 'y$GwRzH99m/STrBNsKUia71eeA7ia7FibjH0LgpvQ.1dM0fTnBb9i9y', '+380671112233', 'admin', 'active'),
('Бондаренко Тарас Петрович', 'guard@smartjk.ua', 'y$GwRzH99m/STrBNsKUia71eeA7ia7FibjH0LgpvQ.1dM0fTnBb9i9y', '+380502223344', 'security', 'active'),
('Мельник Ірина Василівна', 'resident@smartjk.ua', 'y$GwRzH99m/STrBNsKUia71eeA7ia7FibjH0LgpvQ.1dM0fTnBb9i9y', '+380933334455', 'resident', 'active');

INSERT INTO `residential_complexes` (`name`, `city`, `address`, `total_buildings`, `management_company`, `contact_phone`) VALUES
('ЖК «Смарт Парк»', 'Тернопіль', 'вул. Степана Бандери, 42', 4, 'ТОВ «Смарт-Сервіс Захід»', '+380352405060'),
('ЖК «Сонячна Брама»', 'Львів', 'вул. Стрийська, 108', 6, 'УК «Комфорт Дім»', '+380322708090');

INSERT INTO `apartments` (`complex_id`, `owner_id`, `building_number`, `entrance_number`, `floor`, `apartment_number`, `area_sqm`, `parking_quota`) VALUES
(1, 3, '2-А', 1, 5, '48', 74.50, 2);

INSERT INTO `barriers` (`complex_id`, `device_name`, `device_type`, `location_description`, `ip_address`, `mac_address`, `current_state`) VALUES
(1, 'Шлагбаум Північний (Головний)', 'Шлагбаум', 'Центральний заїзд з вул. С. Бандери', '192.168.10.101', '00:1B:44:11:3A:B7', 'closed'),
(1, 'Ворота Підземний Паркінг', 'Відкатні ворота', 'Заїзд у підземний паркінг корпусу 2-А', '192.168.10.102', '00:1B:44:11:3A:B8', 'closed'),
(2, 'Шлагбаум КПП-1', 'Шлагбаум', 'В''їзд для мешканців та екстрених служб', '192.168.20.51', '00:1B:44:11:3C:10', 'open');

INSERT INTO `vehicles` (`owner_id`, `license_plate`, `brand`, `model`, `color`, `vehicle_type`, `is_verified`) VALUES
(3, 'BO4521CK', 'Toyota', 'RAV4', 'Білий', 'Позашляховик', 1),
(3, 'BO8890AI', 'Volkswagen', 'ID.4', 'Сірий', 'Електрокар', 0);

INSERT INTO `guest_passes` (`created_by`, `barrier_id`, `guest_name`, `guest_phone`, `license_plate`, `purpose`, `valid_from`, `valid_until`, `pass_status`) VALUES
(3, 1, 'Доставка Нова Пошта', '+380675556677', 'AA1234BB', 'Доставка великогабаритної техніки', NOW(), DATE_ADD(NOW(), INTERVAL 4 HOUR), 'active');

INSERT INTO `access_logs` (`barrier_id`, `user_id`, `recognized_plate`, `access_method`, `direction`, `decision`, `denial_reason`) VALUES
(1, 3, 'BO4521CK', 'LPR-камера', 'В''їзд', 'granted', NULL),
(1, NULL, 'KA9900XX', 'LPR-камера', 'В''їзд', 'denied', 'Номерний знак відсутній у базі мешканців або гостей'),
(2, 3, 'BO4521CK', 'Веб-інтерфейс', 'В''їзд', 'granted', NULL);

INSERT INTO `maintenance_tickets` (`barrier_id`, `reported_by`, `issue_title`, `description`, `priority`, `status`, `technician_note`) VALUES
(1, 2, 'Повільне спрацювання фотоелементів безпеки', 'При вечірньому освітленні датчик перешкоди реагує із затримкою 1.5 сек.', 'medium', 'in_progress', 'Заплановано очищення оптики та калібрування контролера.');