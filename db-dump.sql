-- Admin Polls (Variant 1) MySQL 8 Database Dump
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `response_answer_options`;
DROP TABLE IF EXISTS `response_answers`;
DROP TABLE IF EXISTS `poll_responses`;
DROP TABLE IF EXISTS `short_links`;
DROP TABLE IF EXISTS `question_options`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `polls`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `api_tokens`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `login` varchar(64) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','analyst') NOT NULL DEFAULT 'analyst',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_login_unique` (`login`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `normalized_title` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_normalized_title_unique` (`normalized_title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('draft','published','closed') NOT NULL DEFAULT 'draft',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_title_index` (`title`),
  KEY `polls_status_index` (`status`),
  KEY `polls_deleted_at_status_created_at_index` (`deleted_at`,`status`,`created_at`),
  KEY `polls_category_id_status_deleted_at_index` (`category_id`,`status`,`deleted_at`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` enum('single','multiple','scale','text') NOT NULL,
  `text` varchar(255) NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL,
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `condition_question_id` bigint unsigned DEFAULT NULL,
  `condition_option_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_poll_id_sort_order_index` (`poll_id`,`sort_order`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questions_condition_question_id_foreign` FOREIGN KEY (`condition_question_id`) REFERENCES `questions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) NOT NULL,
  `normalized_text` varchar(128) NOT NULL,
  `sort_order` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `question_options_question_id_normalized_text_unique` (`question_id`,`normalized_text`),
  KEY `question_options_question_id_sort_order_index` (`question_id`,`sort_order`),
  CONSTRAINT `question_options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `questions` ADD CONSTRAINT `questions_condition_option_id_foreign` FOREIGN KEY (`condition_option_id`) REFERENCES `question_options` (`id`) ON DELETE SET NULL;

CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` varchar(8) NOT NULL,
  `name` varchar(64) NOT NULL,
  `max_responses` int unsigned DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `clicks_count` int unsigned NOT NULL DEFAULT '0',
  `responses_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_deleted_at_index` (`poll_id`,`deleted_at`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `poll_responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(512) NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `duration_seconds` int unsigned NOT NULL DEFAULT '0',
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `poll_responses_ip_address_index` (`ip_address`),
  KEY `poll_responses_submitted_at_index` (`submitted_at`),
  KEY `poll_responses_poll_id_is_excluded_submitted_at_index` (`poll_id`,`is_excluded`,`submitted_at`),
  KEY `poll_responses_short_link_id_is_excluded_submitted_at_index` (`short_link_id`,`is_excluded`,`submitted_at`),
  CONSTRAINT `poll_responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `poll_responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `response_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_text_snapshot` varchar(255) NOT NULL,
  `scale_value` tinyint unsigned DEFAULT NULL,
  `text_value` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `response_answers_poll_response_id_question_id_unique` (`poll_response_id`,`question_id`),
  KEY `response_answers_question_id_scale_value_index` (`question_id`,`scale_value`),
  CONSTRAINT `response_answers_poll_response_id_foreign` FOREIGN KEY (`poll_response_id`) REFERENCES `poll_responses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `response_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `response_answer_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_answer_id` bigint unsigned NOT NULL,
  `question_option_id` bigint unsigned NOT NULL,
  `option_text_snapshot` varchar(128) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rao_answer_option_unique` (`response_answer_id`,`question_option_id`),
  KEY `response_answer_options_question_option_id_index` (`question_option_id`),
  CONSTRAINT `response_answer_options_response_answer_id_foreign` FOREIGN KEY (`response_answer_id`) REFERENCES `response_answers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `response_answer_options_question_option_id_foreign` FOREIGN KEY (`question_option_id`) REFERENCES `question_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `auditable_type` varchar(100) NOT NULL,
  `auditable_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_auditable_type_created_at_index` (`user_id`,`auditable_type`,`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (1, 'Образование', 'образование', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (2, 'IT и технологии', 'it и технологии', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (3, 'Студенческая жизнь', 'студенческая жизнь', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (4, 'Спорт и здоровье', 'спорт и здоровье', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (5, 'Питание', 'питание', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (6, 'Культура и досуг', 'культура и досуг', NOW(), NOW());
INSERT INTO `categories` (`id`, `title`, `normalized_title`, `created_at`, `updated_at`) VALUES (7, 'Карьера и трудоустройство', 'карьера и трудоустройство', NOW(), NOW());

INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (1, 1, 'Оценка курса «Основы backend-разработки»', 'Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.', 'published', NULL, NULL, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (1, 1, 'scale', 'Насколько в целом вы довольны курсом?', 1, 1, NULL, NULL, 10, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (2, 1, 'single', 'Как вы оцениваете сложность практических заданий?', 1, 2, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (1, 2, 'Слишком простые', 'слишком простые', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (2, 2, 'Оптимальные', 'оптимальные', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (3, 2, 'Сложные, но выполнимые', 'сложные, но выполнимые', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (4, 2, 'Слишком сложные', 'слишком сложные', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (3, 1, 'multiple', 'Какие темы курса оказались для вас наиболее полезными?', 1, 3, 1, 3, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (5, 3, 'Маршрутизация и контроллеры', 'маршрутизация и контроллеры', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (6, 3, 'Eloquent ORM', 'eloquent orm', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (7, 3, 'Миграции и сидеры', 'миграции и сидеры', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (8, 3, 'Валидация и Form Request', 'валидация и form request', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (9, 3, 'Аутентификация и авторизация', 'аутентификация и авторизация', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (10, 3, 'Тестирование', 'тестирование', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (4, 1, 'single', 'Сколько часов в неделю вы тратите на самостоятельную работу по курсу?', 1, 4, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (11, 4, 'Меньше 2 часов', 'меньше 2 часов', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (12, 4, '2–4 часа', '2–4 часа', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (13, 4, '5–8 часов', '5–8 часов', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (14, 4, 'Больше 8 часов', 'больше 8 часов', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (5, 1, 'text', 'Что бы вы изменили в курсе?', 0, 5, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (2, 2, 'Языки программирования и инструменты студентов', 'Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.', 'published', '2026-09-01 00:00:00', NULL, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (6, 2, 'single', 'Какой язык программирования вы считаете для себя основным?', 1, 1, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (15, 6, 'PHP', 'php', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (16, 6, 'Python', 'python', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (17, 6, 'JavaScript / TypeScript', 'javascript / typescript', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (18, 6, 'C# / .NET', 'c# / .net', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (19, 6, 'Java / Kotlin', 'java / kotlin', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (20, 6, 'C / C++', 'c / c++', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (7, 2, 'multiple', 'Какими редакторами кода и IDE вы пользуетесь?', 1, 2, 1, 4, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (21, 7, 'VS Code', 'vs code', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (22, 7, 'PhpStorm', 'phpstorm', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (23, 7, 'Visual Studio', 'visual studio', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (24, 7, 'IntelliJ IDEA', 'intellij idea', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (25, 7, 'Vim / Neovim', 'vim / neovim', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (26, 7, 'Sublime Text', 'sublime text', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (8, 2, 'single', 'Пользуетесь ли вы ИИ-ассистентами при написании кода?', 1, 3, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (27, 8, 'Да, постоянно', 'да, постоянно', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (28, 8, 'Иногда', 'иногда', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (29, 8, 'Пробовал(а), но отказался(-ась)', 'пробовал(а), но отказался(-ась)', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (30, 8, 'Нет, никогда', 'нет, никогда', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (9, 2, 'multiple', 'Для каких задач вы применяете ИИ-ассистентов?', 0, 4, 1, 5, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (31, 9, 'Генерация кода', 'генерация кода', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (32, 9, 'Поиск ошибок', 'поиск ошибок', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (33, 9, 'Объяснение чужого кода', 'объяснение чужого кода', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (34, 9, 'Написание тестов', 'написание тестов', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (35, 9, 'Документация и комментарии', 'документация и комментарии', 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (10, 2, 'scale', 'Насколько уверенно вы работаете с Git?', 1, 5, NULL, NULL, 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (11, 2, 'single', 'Какую СУБД вы используете чаще всего?', 1, 6, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (36, 11, 'MySQL / MariaDB', 'mysql / mariadb', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (37, 11, 'PostgreSQL', 'postgresql', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (38, 11, 'SQLite', 'sqlite', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (39, 11, 'MS SQL Server', 'ms sql server', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (40, 11, 'MongoDB', 'mongodb', 5, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (3, 3, 'Условия проживания в общежитии', 'Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.', 'published', '2026-11-01 06:00:00', '2027-01-31 18:00:00', NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (12, 3, 'single', 'Сколько человек проживает в вашей комнате?', 1, 1, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (41, 12, '1', '1', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (42, 12, '2', '2', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (43, 12, '3', '3', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (44, 12, '4 и более', '4 и более', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (13, 3, 'scale', 'Оцените чистоту мест общего пользования', 1, 2, NULL, NULL, 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (14, 3, 'scale', 'Оцените качество Wi-Fi в общежитии', 1, 3, NULL, NULL, 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (15, 3, 'multiple', 'Что нужно улучшить в первую очередь?', 1, 4, 1, 2, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (45, 15, 'Кухни', 'кухни', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (46, 15, 'Душевые', 'душевые', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (47, 15, 'Интернет', 'интернет', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (48, 15, 'Прачечная', 'прачечная', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (49, 15, 'Учебные комнаты', 'учебные комнаты', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (50, 15, 'Охрана и пропускной режим', 'охрана и пропускной режим', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (16, 3, 'text', 'Опишите проблему, с которой вы столкнулись (если есть)', 0, 5, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (4, 4, 'Физическая активность студентов', 'Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.', 'published', NULL, NULL, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (17, 4, 'single', 'Как часто вы занимаетесь спортом?', 1, 1, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (51, 17, 'Каждый день', 'каждый день', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (52, 17, '2–3 раза в неделю', '2–3 раза в неделю', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (53, 17, 'Раз в неделю', 'раз в неделю', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (54, 17, 'Реже раза в неделю', 'реже раза в неделю', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (55, 17, 'Не занимаюсь', 'не занимаюсь', 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (18, 4, 'multiple', 'Какие секции вы хотели бы посещать?', 1, 2, 1, 3, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (56, 18, 'Футбол', 'футбол', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (57, 18, 'Волейбол', 'волейбол', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (58, 18, 'Баскетбол', 'баскетбол', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (59, 18, 'Плавание', 'плавание', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (60, 18, 'Настольный теннис', 'настольный теннис', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (61, 18, 'Киберспорт', 'киберспорт', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (19, 4, 'single', 'Сколько часов вы обычно спите в будние дни?', 1, 3, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (62, 19, 'Меньше 5', 'меньше 5', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (63, 19, '5–6', '5–6', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (64, 19, '7–8', '7–8', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (65, 19, 'Больше 8', 'больше 8', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (20, 4, 'scale', 'Оцените своё самочувствие во время сессии', 0, 4, NULL, NULL, 10, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (5, 5, 'Качество питания в столовой', 'Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.', 'closed', '2026-03-01 05:00:00', '2026-06-30 18:00:00', NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (21, 5, 'single', 'Как часто вы обедаете в столовой университета?', 1, 1, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (66, 21, 'Каждый учебный день', 'каждый учебный день', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (67, 21, 'Несколько раз в неделю', 'несколько раз в неделю', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (68, 21, 'Редко', 'редко', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (69, 21, 'Никогда', 'никогда', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (22, 5, 'scale', 'Оцените вкус блюд', 1, 2, NULL, NULL, 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (23, 5, 'scale', 'Оцените соотношение цены и качества', 1, 3, NULL, NULL, 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (24, 5, 'multiple', 'Что бы вы хотели видеть в меню?', 0, 4, 1, 4, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (70, 24, 'Вегетарианские блюда', 'вегетарианские блюда', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (71, 24, 'Бизнес-ланчи', 'бизнес-ланчи', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (72, 24, 'Выпечку и десерты', 'выпечку и десерты', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (73, 24, 'Кофе «с собой»', 'кофе «с собой»', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (74, 24, 'Полезные перекусы', 'полезные перекусы', 5, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (25, 5, 'text', 'Ваши пожелания столовой', 0, 5, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (6, 6, 'Мероприятия на весенний семестр', 'Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.', 'published', '2027-02-01 04:00:00', '2027-02-28 18:00:00', NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (26, 6, 'multiple', 'Какие мероприятия вы готовы посетить?', 1, 1, 2, 4, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (75, 26, 'Хакатон', 'хакатон', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (76, 26, 'Квиз', 'квиз', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (77, 26, 'Концерт «Студенческая весна»', 'концерт «студенческая весна»', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (78, 26, 'Кинопоказ', 'кинопоказ', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (79, 26, 'Турнир по настольным играм', 'турнир по настольным играм', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (80, 26, 'Экскурсия на IT-предприятие', 'экскурсия на it-предприятие', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (27, 6, 'single', 'Какое время проведения вам удобнее?', 1, 2, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (81, 27, 'Будни, после пар', 'будни, после пар', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (82, 27, 'Суббота, днём', 'суббота, днём', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (83, 27, 'Воскресенье, днём', 'воскресенье, днём', 3, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (28, 6, 'single', 'Готовы ли вы помочь в организации?', 1, 3, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (84, 28, 'Да', 'да', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (85, 28, 'Нет', 'нет', 2, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (29, 6, 'text', 'Предложите своё мероприятие', 0, 4, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `polls` (`id`, `category_id`, `title`, `description`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES (7, 7, 'Планы после выпуска', 'Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.', 'draft', NULL, NULL, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (30, 7, 'single', 'Работаете ли вы сейчас?', 1, 1, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (86, 30, 'Да, по специальности', 'да, по специальности', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (87, 30, 'Да, не по специальности', 'да, не по специальности', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (88, 30, 'Нет, но ищу работу', 'нет, но ищу работу', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (89, 30, 'Нет и не ищу', 'нет и не ищу', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (31, 7, 'multiple', 'Какие направления вам интересны?', 1, 2, 1, 3, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (90, 31, 'Backend-разработка', 'backend-разработка', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (91, 31, 'Frontend-разработка', 'frontend-разработка', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (92, 31, 'Мобильная разработка', 'мобильная разработка', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (93, 31, 'Тестирование (QA)', 'тестирование (qa)', 4, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (94, 31, 'DevOps', 'devops', 5, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (95, 31, 'Анализ данных', 'анализ данных', 6, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (32, 7, 'single', 'Какую зарплату вы ожидаете на первой работе?', 1, 3, NULL, NULL, NULL, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (96, 32, 'До 300 000 ₸', 'до 300 000 ₸', 1, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (97, 32, '300 000 – 500 000 ₸', '300 000 – 500 000 ₸', 2, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (98, 32, '500 000 – 800 000 ₸', '500 000 – 800 000 ₸', 3, NOW(), NOW());
INSERT INTO `question_options` (`id`, `question_id`, `text`, `normalized_text`, `sort_order`, `created_at`, `updated_at`) VALUES (99, 32, 'Больше 800 000 ₸', 'больше 800 000 ₸', 4, NOW(), NOW());
INSERT INTO `questions` (`id`, `poll_id`, `type`, `text`, `is_required`, `sort_order`, `min_choices`, `max_choices`, `scale_max`, `created_at`, `updated_at`) VALUES (33, 7, 'scale', 'Насколько вы готовы к техническому собеседованию?', 1, 4, NULL, NULL, 10, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;