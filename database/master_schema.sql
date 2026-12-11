CREATE DATABASE IF NOT EXISTS `educonnect_master` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `educonnect_master`;

CREATE TABLE IF NOT EXISTS `school_info` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `school_id` VARCHAR(200) DEFAULT NULL,
    `address` VARCHAR(200) DEFAULT NULL,
    `dbname` VARCHAR(200) DEFAULT NULL,
    `school_full_name` VARCHAR(100) DEFAULT NULL,
    `school_short_name` VARCHAR(25) DEFAULT NULL,
    `status` INT(11) DEFAULT 1,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;