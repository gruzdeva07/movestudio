-- MOVE STUDIO | relations check | MySQL 8 / MariaDB 10.6+
-- This file creates move_studio if needed and explicitly addresses each of its tables.
-- For an existing site, save an export and pause web access during the update.

CREATE DATABASE IF NOT EXISTS `move_studio`
 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS `move_studio`.`services` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, slug VARCHAR(80) NOT NULL UNIQUE, category VARCHAR(60) NOT NULL,
 minutes SMALLINT UNSIGNED NOT NULL, price INT UNSIGNED NOT NULL,
 summary VARCHAR(400) NOT NULL, description TEXT NOT NULL, image VARCHAR(80) NOT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`masters` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, slug VARCHAR(80) NOT NULL UNIQUE, specialty VARCHAR(120) NOT NULL,
 experience TINYINT UNSIGNED NOT NULL, summary VARCHAR(400) NOT NULL, description TEXT NOT NULL,
 image VARCHAR(80) NOT NULL, active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`promos` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, badge VARCHAR(40) NOT NULL, summary VARCHAR(400) NOT NULL,
 price_label VARCHAR(60) NOT NULL, description TEXT NOT NULL, service_id INT UNSIGNED NULL,
 image VARCHAR(80) NOT NULL, active BOOLEAN NOT NULL DEFAULT TRUE,
 FOREIGN KEY (service_id) REFERENCES `move_studio`.`services`(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`admins` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`users` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`reviews` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL,
 service_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, moderated_by_admin_id INT UNSIGNED NULL,
 service_label VARCHAR(120) NOT NULL, rating TINYINT UNSIGNED NOT NULL, body TEXT NOT NULL,
 published BOOLEAN NOT NULL DEFAULT FALSE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX review_feed (published,id),
 CONSTRAINT fk_move_reviews_service FOREIGN KEY (service_id) REFERENCES `move_studio`.`services`(id) ON DELETE SET NULL,
 CONSTRAINT fk_move_reviews_user FOREIGN KEY (user_id) REFERENCES `move_studio`.`users`(id) ON DELETE SET NULL,
 CONSTRAINT fk_move_reviews_moderator FOREIGN KEY (moderated_by_admin_id) REFERENCES `move_studio`.`admins`(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `move_studio`.`bookings` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference CHAR(10) NOT NULL UNIQUE,
 service_id INT UNSIGNED NOT NULL, master_id INT UNSIGNED NOT NULL, promo_id INT UNSIGNED NULL,
 user_id INT UNSIGNED NULL, status_changed_by_admin_id INT UNSIGNED NULL,
 service_name VARCHAR(120) NOT NULL, master_name VARCHAR(120) NOT NULL, promo_name VARCHAR(120) NULL,
 name VARCHAR(80) NOT NULL, phone VARCHAR(24) NOT NULL, note VARCHAR(500) NOT NULL,
 starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL,
 status ENUM('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX calendar (master_id, starts_at, ends_at), INDEX inbox (status,id),
 FOREIGN KEY (service_id) REFERENCES `move_studio`.`services`(id), FOREIGN KEY (master_id) REFERENCES `move_studio`.`masters`(id),
 FOREIGN KEY (promo_id) REFERENCES `move_studio`.`promos`(id),
 CONSTRAINT fk_move_bookings_user FOREIGN KEY (user_id) REFERENCES `move_studio`.`users`(id) ON DELETE SET NULL,
 CONSTRAINT fk_move_bookings_status_admin FOREIGN KEY (status_changed_by_admin_id) REFERENCES `move_studio`.`admins`(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Backfill historical review labels once, when introducing the service link.
SET @move_backfill_reviews = NOT EXISTS (
 SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = 'move_studio' AND TABLE_NAME = 'reviews'
   AND CONSTRAINT_NAME = 'fk_move_reviews_service'
);

-- Add missing owner and administrator links to existing tables.
SET @move_changes = CONCAT_WS(', ',
 IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'user_id'), NULL,
    'ADD COLUMN user_id INT UNSIGNED NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'status_changed_by_admin_id'), NULL,
    'ADD COLUMN status_changed_by_admin_id INT UNSIGNED NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'bookings' AND CONSTRAINT_NAME = 'fk_move_bookings_user'), NULL,
    'ADD CONSTRAINT fk_move_bookings_user FOREIGN KEY (user_id) REFERENCES `move_studio`.`users`(id) ON DELETE SET NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'bookings' AND CONSTRAINT_NAME = 'fk_move_bookings_status_admin'), NULL,
    'ADD CONSTRAINT fk_move_bookings_status_admin FOREIGN KEY (status_changed_by_admin_id) REFERENCES `move_studio`.`admins`(id) ON DELETE SET NULL')
);
SET @move_ddl = IF(@move_changes = '', 'DO 0', CONCAT('ALTER TABLE `move_studio`.`bookings` ', @move_changes));
PREPARE move_ddl FROM @move_ddl;
EXECUTE move_ddl;
DEALLOCATE PREPARE move_ddl;

SET @move_changes = CONCAT_WS(', ',
 IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'service_id'), NULL,
    'ADD COLUMN service_id INT UNSIGNED NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'user_id'), NULL,
    'ADD COLUMN user_id INT UNSIGNED NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'moderated_by_admin_id'), NULL,
    'ADD COLUMN moderated_by_admin_id INT UNSIGNED NULL')
);
SET @move_ddl = IF(@move_changes = '', 'DO 0', CONCAT('ALTER TABLE `move_studio`.`reviews` ', @move_changes));
PREPARE move_ddl FROM @move_ddl;
EXECUTE move_ddl;
DEALLOCATE PREPARE move_ddl;

-- Resolve only exact, unambiguous matches for existing review labels.
-- A guest account or a staff member cannot be inferred from those labels.
UPDATE `move_studio`.`reviews` AS r
JOIN (
 SELECT CAST(name AS BINARY) AS service_label, MIN(id) AS service_id
 FROM `move_studio`.`services`
 GROUP BY CAST(name AS BINARY)
 HAVING COUNT(*) = 1
) AS s ON CAST(r.service_label AS BINARY) = s.service_label
SET r.service_id = s.service_id
WHERE @move_backfill_reviews AND r.service_id IS NULL AND r.service_label <> 'Визит в студию';

SET @move_changes = CONCAT_WS(', ',
 IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND CONSTRAINT_NAME = 'fk_move_reviews_service'), NULL,
    'ADD CONSTRAINT fk_move_reviews_service FOREIGN KEY (service_id) REFERENCES `move_studio`.`services`(id) ON DELETE SET NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND CONSTRAINT_NAME = 'fk_move_reviews_user'), NULL,
    'ADD CONSTRAINT fk_move_reviews_user FOREIGN KEY (user_id) REFERENCES `move_studio`.`users`(id) ON DELETE SET NULL'),
 IF(EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'move_studio'
              AND TABLE_NAME = 'reviews' AND CONSTRAINT_NAME = 'fk_move_reviews_moderator'), NULL,
    'ADD CONSTRAINT fk_move_reviews_moderator FOREIGN KEY (moderated_by_admin_id) REFERENCES `move_studio`.`admins`(id) ON DELETE SET NULL')
);
SET @move_ddl = IF(@move_changes = '', 'DO 0', CONCAT('ALTER TABLE `move_studio`.`reviews` ', @move_changes));
PREPARE move_ddl FROM @move_ddl;
EXECUTE move_ddl;
DEALLOCATE PREPARE move_ddl;

-- Demo data is installed only into an empty database. Once accounts or
-- site data exist, importing again leaves the catalog and reviews intact.
START TRANSACTION;
SET @move_seed_demo = NOT (
 EXISTS (SELECT 1 FROM `move_studio`.`services`) OR EXISTS (SELECT 1 FROM `move_studio`.`masters`)
 OR EXISTS (SELECT 1 FROM `move_studio`.`promos`) OR EXISTS (SELECT 1 FROM `move_studio`.`bookings`)
 OR EXISTS (SELECT 1 FROM `move_studio`.`reviews`) OR EXISTS (SELECT 1 FROM `move_studio`.`users`)
 OR EXISTS (SELECT 1 FROM `move_studio`.`admins`)
 OR EXISTS (SELECT 1 FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = 'move_studio' AND TABLE_NAME = 'site_migrations')
);

INSERT INTO `move_studio`.`services` (id,name,slug,category,minutes,price,summary,description,image)
 SELECT 1,'Расслабляющий массаж','relax','Расслабление',60,3400,'Мягкие, плавные движения по всему телу. Хороший выбор, когда хочется выдохнуть после насыщенной недели.','Мастер начнёт со спины и плеч, затем перейдёт к рукам и ногам. Темп спокойный, давление можно менять в любой момент.','hero.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 2,'Спортивный массаж','sport','Восстановление',60,3900,'Глубокая работа с мышцами, которые особенно нагружаются во время тренировок.','Перед сеансом обсудим вашу нагрузку и зоны, которым нужно больше внимания. Мастер подберёт интенсивность и оставит время на мягкое завершение.','sport.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 3,'Спина и шея','back','Локально',30,2200,'Короткий сеанс с фокусом на шее, плечах и спине. Удобно для тех, кто много времени проводит за столом.','Выберите зону вместе с мастером. В течение сеанса можно уточнить, где хочется более мягкого или более уверенного воздействия.','sport.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 4,'Массаж лица','face','Лицо',45,2900,'Ручная техника для лица, шеи и зоны декольте в спокойном ритме.','В начале мастер уточнит ваши пожелания и чувствительность кожи. Для сеанса используется лёгкое средство, которое можно обсудить заранее.','ritual.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 5,'Лимфодренажный массаж','light','Восстановление',60,3600,'Мягкая техника с размеренными движениями для тех, кому комфортно лёгкое прикосновение.','Мастер использует плавные движения и внимательно следит за обратной связью. Перед записью можно уточнить, подходит ли формат именно вам.','hero.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 6,'Ритуал для тела','ritual','Расслабление',90,4900,'Полтора часа в тёплом кабинете. Массаж всего тела с маслами и дополнительным вниманием к стопам и кистям.','Начнём с выбора аромата или нейтрального масла. После массажа можно спокойно собраться и выпить воды в зоне отдыха.','ritual.webp' WHERE @move_seed_demo;

INSERT INTO `move_studio`.`masters` (name,slug,specialty,experience,summary,description,image)
 SELECT 'Анна Соколова','anna','Расслабление и мягкие техники',8,'Анна подбирает спокойный темп и мягкую интенсивность. В работе любит уделять особое внимание плечам и шее.','Хороший выбор для первого визита и для тех, кто предпочитает деликатное воздействие. Перед сеансом Анна подробно объясняет, как он пройдёт.','anna.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 'Михаил Орлов','mikhail','Спортивный массаж и работа со спиной',7,'Михаил работает с привычными нагрузками: бегом, силовыми тренировками и долгой работой за компьютером.','Подбирает глубину воздействия по обратной связи и заранее согласует зоны, на которых стоит сосредоточиться.','mikhail.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 'Елена Волкова','elena','Массаж лица и техники для тела',6,'Елена сочетает размеренный темп и точные движения. Помогает выбрать между коротким сеансом и полноценным ритуалом.','Елена предпочитает мягкое воздействие и внимательно относится к пожеланиям по аромату масла и чувствительности кожи.','elena.webp' WHERE @move_seed_demo;

INSERT INTO `move_studio`.`promos` (name,badge,summary,price_label,description,service_id,image)
 SELECT 'Первое знакомство','−20%','Первый расслабляющий массаж 60 минут','2 720 ₽','Для новых гостей студии. Укажите акцию при записи, администратор применит её при подтверждении.',1,'hero.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 'Пять встреч с собой','5 сеансов','Абонемент на расслабляющий массаж','15 000 ₽','Пять сеансов по 60 минут. Срок действия 60 дней с первого посещения. Оформление и оплата в студии.',1,'studio.webp' WHERE @move_seed_demo
 UNION ALL
 SELECT 'Подарочный сертификат','Подарок','Массаж в подарок близкому человеку','от 3 000 ₽','Выберите номинал в студии. Получатель сам выберет услугу, мастера и время визита.',NULL,'ritual.webp' WHERE @move_seed_demo;

INSERT INTO `move_studio`.`reviews` (name,service_id,service_label,rating,body,published)
 SELECT 'Дарья М.',1,'Расслабляющий массаж',5,'После рабочего дня хотелось просто тишины. Анна спросила про интенсивность и оставила ровно столько времени, сколько мне нужно было, чтобы выдохнуть.',1 WHERE @move_seed_demo
 UNION ALL
 SELECT 'Алексей К.',2,'Спортивный массаж',5,'Записался после тренировочной недели. Михаил подробно уточнил нагрузку, а по ходу сеанса мы вместе отрегулировали интенсивность.',1 WHERE @move_seed_demo
 UNION ALL
 SELECT 'Марина В.',4,'Массаж лица',5,'Очень понравился спокойный ритм. Елена объяснила, как пройдёт сеанс, и предложила средство без аромата.',1 WHERE @move_seed_demo
 UNION ALL
 SELECT 'Ольга Л.',3,'Спина и шея',5,'Полчаса оказалось удобно выделить в обеденный перерыв. Мастер работал с шеей и плечами, как я и просила.',1 WHERE @move_seed_demo
 UNION ALL
 SELECT 'Ирина Н.',6,'Ритуал для тела',5,'Чудесный свет в кабинете, тёплое полотенце и полтора часа без телефона. Время пролетело незаметно.',1 WHERE @move_seed_demo
 UNION ALL
 SELECT 'Павел С.',2,'Спортивный массаж',4,'Понравилась возможность выбрать мастера и время заранее. На первом сеансе подробно обсудили, где лучше уменьшить давление.',1 WHERE @move_seed_demo;

-- Provision the demo login only if there are no administrators.
INSERT IGNORE INTO `move_studio`.`admins` (username,password_hash)
SELECT 'admin','$2a$12$lnim1InI3GrUJUndYU9n7O2xGVtR0Jt0HLnCqU4Z1syMqH2fWcBeC'
WHERE NOT EXISTS (SELECT 1 FROM `move_studio`.`admins`);
COMMIT;

-- The previous login-time initializer was the sole consumer of this marker.
DROP TABLE IF EXISTS `move_studio`.`site_migrations`;

-- Result of the import: verify the target schema and its actual foreign keys.
SELECT 'move_studio' AS target_database, COUNT(*) AS move_studio_foreign_keys
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'move_studio' AND TABLE_NAME IN ('bookings','promos','reviews')
  AND REFERENCED_TABLE_NAME IS NOT NULL AND REFERENCED_TABLE_SCHEMA = 'move_studio';

SELECT TABLE_NAME AS source_table, COLUMN_NAME AS source_column,
       REFERENCED_TABLE_NAME AS target_table, REFERENCED_COLUMN_NAME AS target_column
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'move_studio' AND TABLE_NAME IN ('bookings','promos','reviews')
  AND REFERENCED_TABLE_NAME IS NOT NULL AND REFERENCED_TABLE_SCHEMA = 'move_studio'
ORDER BY TABLE_NAME, COLUMN_NAME;
