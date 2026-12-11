-- Academic calendar
CREATE TABLE IF NOT EXISTS `_web_academic_calendar` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_file_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Alert content
CREATE TABLE IF NOT EXISTS `_web_alert_content_info` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(255) DEFAULT NULL,
    `_file_path` VARCHAR(255) DEFAULT NULL,
    `_content` LONGBLOB,
    `_alert_type` VARCHAR(5) DEFAULT NULL COMMENT 'PR=Private,PB=Public',
    `_from_date` DATE DEFAULT NULL,
    `_to_date` DATE DEFAULT NULL,
    `_status` VARCHAR(5) DEFAULT NULL COMMENT 'Active=A,Inactive=I',
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Banner and event images
CREATE TABLE IF NOT EXISTS `_web_banner_event` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_img_name` VARCHAR(256) DEFAULT NULL,
    `_img_path` VARCHAR(256) DEFAULT NULL,
    `_img_thumbnail` VARCHAR(256) DEFAULT NULL,
    `_type` VARCHAR(5) DEFAULT NULL COMMENT 'B=Banner, E=Event',
    `_status` VARCHAR(256) DEFAULT NULL COMMENT 'Active/Inactive',
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Class routine
CREATE TABLE IF NOT EXISTS `_web_class_routine` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_file_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Examination routine
CREATE TABLE IF NOT EXISTS `_web_exam_routine` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_file_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Feedback manager
CREATE TABLE IF NOT EXISTS `_web_feedback_manager` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_name` VARCHAR(255) DEFAULT NULL,
    `_subject` VARCHAR(255) DEFAULT NULL,
    `_email` VARCHAR(255) DEFAULT NULL,
    `_mobile` VARCHAR(255) DEFAULT NULL,
    `_feedback` LONGTEXT,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Footer settings
CREATE TABLE IF NOT EXISTS `_web_footer_settings` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_about_title` VARCHAR(250) DEFAULT NULL,
    `_about_content` LONGTEXT,
    `_fb_link` VARCHAR(250) DEFAULT NULL,
    `_twit_link` VARCHAR(250) DEFAULT NULL,
    `_google_link` VARCHAR(250) DEFAULT NULL,
    `_youtube_link` VARCHAR(250) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Homework information
CREATE TABLE IF NOT EXISTS `_web_homework_info` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_class_id` INT(11) DEFAULT NULL,
    `_dept_id` INT(11) DEFAULT NULL,
    `_sec_id` INT(11) DEFAULT NULL,
    `_sub_id` INT(11) DEFAULT NULL,
    `_hw_file_path` VARCHAR(300) DEFAULT NULL,
    `_hw_file_thumbnail` VARCHAR(300) DEFAULT NULL,
    `_publish_date` DATE DEFAULT NULL,
    `_hw_desc` VARCHAR(250) DEFAULT NULL,
    `_status` VARCHAR(5) DEFAULT NULL COMMENT 'A-active,I=inactive,D=delete',
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Image gallery
CREATE TABLE IF NOT EXISTS `_web_image_gallery` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_img_name` VARCHAR(100) DEFAULT NULL,
    `_img_path` VARCHAR(250) DEFAULT NULL,
    `_img_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_img_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Latest news
CREATE TABLE IF NOT EXISTS `_web_latest_news` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_content` LONGBLOB,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Navigation menu
CREATE TABLE IF NOT EXISTS `_web_menu_info` (
    `menu_id` INT(11) NOT NULL AUTO_INCREMENT,
    `menu_name` LONGBLOB NOT NULL,
    `parent_id` INT(11) DEFAULT NULL,
    `menu_link` VARCHAR(765) DEFAULT NULL,
    `menu_color_code` VARCHAR(765) DEFAULT NULL,
    `common_for_all` INT(11) DEFAULT NULL,
    `menu_order` INT(11) DEFAULT NULL,
    `menu_icon` VARCHAR(250) DEFAULT NULL,
    `menu_icon_thumbnail` VARCHAR(250) DEFAULT NULL,
    `type` INT(5) DEFAULT 0 COMMENT '0=public;1=private',
    `valid` INT(10) DEFAULT NULL,
    `sub_container` INT(10) DEFAULT 0 COMMENT '0=No;1=Yes',
    `sub_container_order` INT(11) DEFAULT NULL,
    `show_in_menu` VARCHAR(5) DEFAULT NULL,
    `active_flag` VARCHAR(30) DEFAULT NULL,
    `icon_name` VARCHAR(180) DEFAULT NULL,
    `menu_level` INT(5) DEFAULT NULL,
    `menu_order_no` INT(11) DEFAULT 0,
    `content_id` INT(11) NOT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`menu_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Notice board
CREATE TABLE IF NOT EXISTS `_web_notice_board` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(250) DEFAULT NULL,
    `_content` LONGTEXT,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_path_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_status` VARCHAR(5) DEFAULT NULL COMMENT 'Active/Inactive',
    `_start_date` DATETIME DEFAULT NULL,
    `_end_date` DATETIME DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Organization committee
CREATE TABLE IF NOT EXISTS `_web_org_committee` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_job_title` INT(11) DEFAULT NULL,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_path_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_job_type` LONGBLOB,
    `_emp_full_name` LONGBLOB,
    `_emp_id` INT(11) DEFAULT NULL,
    `_file_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_type` VARCHAR(5) DEFAULT NULL COMMENT 'M=Management, E=Employee',
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Public examination results
CREATE TABLE IF NOT EXISTS `_web_public_exam_result` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_path_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_type` VARCHAR(10) DEFAULT NULL,
    `_caption` TEXT,
    `_session` VARCHAR(20) DEFAULT NULL,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Single page content
CREATE TABLE IF NOT EXISTS `_web_single_page_content` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(255) DEFAULT NULL,
    `_banner` VARCHAR(255) DEFAULT NULL,
    `_banner_thumbnail` VARCHAR(255) DEFAULT NULL,
    `_content` LONGTEXT,
    `_page_type` VARCHAR(5) DEFAULT NULL COMMENT 'HTML=HT,PDF=PD',
    `_menu_id` INT(10) DEFAULT 0,
    `_status` VARCHAR(5) DEFAULT NULL COMMENT 'Active=A,Inactive=I',
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Institutional leadership speech
CREATE TABLE IF NOT EXISTS `_web_speech` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_speech` LONGTEXT,
    `_img_path` VARCHAR(250) DEFAULT NULL,
    `_img_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_type` VARCHAR(5) DEFAULT NULL COMMENT 'HM=Headmaster, PR=President',
    `_name` LONGBLOB,
    `_order` INT(10) DEFAULT 0,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Speech designation
CREATE TABLE IF NOT EXISTS `_web_speech_designation` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_name` VARCHAR(150) DEFAULT NULL,
    `_name_bn` VARCHAR(300) DEFAULT NULL,
    `_code` VARCHAR(5) DEFAULT NULL,
    `_status` VARCHAR(2) DEFAULT NULL COMMENT 'A=Active,I=Inactive',
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Syllabus and booklists
CREATE TABLE IF NOT EXISTS `_web_syllebus_booklists` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_title` VARCHAR(100) DEFAULT NULL,
    `_file_path` VARCHAR(250) DEFAULT NULL,
    `_file_type` VARCHAR(50) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Website template information
CREATE TABLE IF NOT EXISTS `_web_template_info` (
    `_id` INT(10) NOT NULL AUTO_INCREMENT,
    `_template_name` VARCHAR(30) DEFAULT NULL,
    `_theme_file` VARCHAR(100) DEFAULT NULL,
    `status` VARCHAR(5) DEFAULT NULL COMMENT 'A=active; I=inactive',
    `description` VARCHAR(200) DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Video gallery
CREATE TABLE IF NOT EXISTS `_web_video_gallery` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_video_title` VARCHAR(300) DEFAULT NULL,
    `_video_link` VARCHAR(250) DEFAULT NULL,
    `_video_link_thumbnail` VARCHAR(250) DEFAULT NULL,
    `_caption` TEXT,
    `_status` VARCHAR(5) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` DATETIME DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Video tutorial information
CREATE TABLE IF NOT EXISTS `_web_video_tutorial_info` (
    `_id` INT(11) NOT NULL AUTO_INCREMENT,
    `_class_id` INT(11) DEFAULT NULL,
    `_dept_id` INT(11) DEFAULT NULL,
    `_sub_id` INT(11) DEFAULT NULL,
    `_chapter_name` VARCHAR(200) DEFAULT NULL,
    `_lesson_name` VARCHAR(200) DEFAULT NULL,
    `_vid_tut_topic` VARCHAR(200) DEFAULT NULL,
    `_vid_tut_title` VARCHAR(200) DEFAULT NULL,
    `_vid_tut_thumbnail_path` VARCHAR(300) DEFAULT NULL,
    `_vid_tut_file_path` VARCHAR(300) DEFAULT NULL,
    `_vid_tut_youtube_link` VARCHAR(300) DEFAULT NULL,
    `_youtube_request_id` VARCHAR(15) DEFAULT NULL,
    `_youtube_id` VARCHAR(100) DEFAULT NULL,
    `_youtube_upload_status` VARCHAR(50) DEFAULT NULL,
    `_youtube_response` VARCHAR(50) DEFAULT NULL,
    `_publish_date` DATE DEFAULT NULL,
    `_vid_tut_desc` VARCHAR(500) DEFAULT NULL,
    `_vid_tut_tags` VARCHAR(500) DEFAULT NULL,
    `_status` VARCHAR(5) DEFAULT NULL COMMENT 'A-active,I=inactive,D=delete',
    `_upload_source` VARCHAR(10) DEFAULT NULL,
    `_entry_by` INT(11) DEFAULT NULL,
    `_entry_date` DATETIME DEFAULT NULL,
    `_update_by` INT(11) DEFAULT NULL,
    `_last_update` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;