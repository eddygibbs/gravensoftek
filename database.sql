-- =====================================================================
--  GRAVENSOFT TECH — DATABASE SCHEMA + SEED CONTENT
--  MySQL / MariaDB
--
--  Import (WAMP shell) — the charset flag matters, without it the
--  em dashes and curly quotes in the seed content are stored mangled:
--    mysql -u root -p --default-character-set=utf8mb4 < database.sql
--  or open phpMyAdmin -> Import -> choose this file.
--
--  Default administrator — CHANGE THE PASSWORD AFTER FIRST LOGIN:
--    email:    admin@gravensoft.tech
--    password: Gravensoft@2026
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `gravensoft`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gravensoft`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `project_images`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `team_members`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `site_settings`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users — administrators / editors of the CMS
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  `status`        ENUM('active','disabled') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories — shared taxonomy, scoped by `kind`
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(140) NOT NULL,
  `kind`        ENUM('post','project','service') NOT NULL DEFAULT 'post',
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_kind_slug` (`kind`,`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- posts — Insights articles
-- ---------------------------------------------------------------------
CREATE TABLE `posts` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(220) NOT NULL,
  `slug`             VARCHAR(240) NOT NULL,
  `excerpt`          VARCHAR(500) NULL DEFAULT NULL,
  `content`          LONGTEXT NULL,
  `featured_image`   VARCHAR(255) NULL DEFAULT NULL,
  `visual`           VARCHAR(40) NOT NULL DEFAULT 'editorial',
  `category_id`      INT UNSIGNED NULL DEFAULT NULL,
  `tags`             VARCHAR(255) NULL DEFAULT NULL,
  `author_id`        INT UNSIGNED NULL DEFAULT NULL,
  `author_name`      VARCHAR(120) NULL DEFAULT NULL,
  `status`           ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `is_sample`        TINYINT(1) NOT NULL DEFAULT 0,
  `featured`         TINYINT(1) NOT NULL DEFAULT 0,
  `reading_minutes`  SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  `published_at`     DATETIME NULL DEFAULT NULL,
  `seo_title`        VARCHAR(220) NULL DEFAULT NULL,
  `seo_description`  VARCHAR(320) NULL DEFAULT NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `idx_posts_status_date` (`status`,`published_at`),
  KEY `fk_posts_category` (`category_id`),
  KEY `fk_posts_author` (`author_id`),
  CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_author`   FOREIGN KEY (`author_id`)   REFERENCES `users` (`id`)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- projects — portfolio and capability demonstrations
--   nature : real client work, a demo build, or a concept study
--   stage  : delivery stage shown as a badge
--   visual : key of the built-in product mock-up rendered when no image
--            has been uploaded (see includes/visuals.php)
-- ---------------------------------------------------------------------
CREATE TABLE `projects` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              VARCHAR(200) NOT NULL,
  `slug`              VARCHAR(220) NOT NULL,
  `short_description` VARCHAR(500) NULL DEFAULT NULL,
  `full_description`  LONGTEXT NULL,
  `category_id`       INT UNSIGNED NULL DEFAULT NULL,
  `filters`           VARCHAR(255) NULL DEFAULT NULL,
  `image`             VARCHAR(255) NULL DEFAULT NULL,
  `visual`            VARCHAR(40) NOT NULL DEFAULT 'dashboard',
  `technology`        VARCHAR(300) NULL DEFAULT NULL,
  `project_type`      VARCHAR(120) NULL DEFAULT NULL,
  `nature`            ENUM('demo','concept','real') NOT NULL DEFAULT 'demo',
  `stage`             ENUM('concept','demo','in_development','completed') NOT NULL DEFAULT 'completed',
  `featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `external_url`      VARCHAR(255) NULL DEFAULT NULL,
  `display_order`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `status`            ENUM('draft','published') NOT NULL DEFAULT 'published',
  `published_at`      DATETIME NULL DEFAULT NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_slug` (`slug`),
  KEY `idx_projects_status_order` (`status`,`display_order`),
  KEY `fk_projects_category` (`category_id`),
  CONSTRAINT `fk_projects_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `project_images` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id`    INT UNSIGNED NOT NULL,
  `image_path`    VARCHAR(255) NOT NULL,
  `caption`       VARCHAR(255) NULL DEFAULT NULL,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_project_images_project` (`project_id`),
  CONSTRAINT `fk_project_images_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- services
-- ---------------------------------------------------------------------
CREATE TABLE `services` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              VARCHAR(200) NOT NULL,
  `slug`              VARCHAR(220) NOT NULL,
  `category`          VARCHAR(120) NULL DEFAULT NULL,
  `short_description` VARCHAR(500) NULL DEFAULT NULL,
  `full_description`  LONGTEXT NULL,
  `capabilities`      TEXT NULL,
  `icon`              VARCHAR(80) NULL DEFAULT NULL,
  `image`             VARCHAR(255) NULL DEFAULT NULL,
  `visual`            VARCHAR(40) NOT NULL DEFAULT 'software',
  `featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `display_order`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `status`            ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_status_order` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- team_members
--   is_placeholder = 1 marks an unfilled seat; those are never shown on
--   the public site.
-- ---------------------------------------------------------------------
CREATE TABLE `team_members` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(140) NOT NULL,
  `role`           VARCHAR(160) NOT NULL,
  `bio`            TEXT NULL,
  `photo`          VARCHAR(255) NULL DEFAULT NULL,
  `skills`         VARCHAR(400) NULL DEFAULT NULL,
  `email`          VARCHAR(190) NULL DEFAULT NULL,
  `linkedin`       VARCHAR(255) NULL DEFAULT NULL,
  `other_link`     VARCHAR(255) NULL DEFAULT NULL,
  `is_placeholder` TINYINT(1) NOT NULL DEFAULT 0,
  `display_order`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `status`         ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_team_status_order` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- contact_messages — project enquiries submitted from contact.php
-- ---------------------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(140) NOT NULL,
  `email`        VARCHAR(190) NOT NULL,
  `phone`        VARCHAR(60) NULL DEFAULT NULL,
  `company`      VARCHAR(190) NULL DEFAULT NULL,
  `project_type` VARCHAR(120) NULL DEFAULT NULL,
  `budget`       VARCHAR(80) NULL DEFAULT NULL,
  `message`      TEXT NOT NULL,
  `status`       ENUM('unread','read','contacted','archived') NOT NULL DEFAULT 'unread',
  `ip_address`   VARCHAR(45) NULL DEFAULT NULL,
  `admin_note`   TEXT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_status_date` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- site_settings — key/value store for everything the admin can edit
-- ---------------------------------------------------------------------
CREATE TABLE `site_settings` (
  `setting_key`   VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  `setting_group` VARCHAR(40) NOT NULL DEFAULT 'general',
  `label`         VARCHAR(140) NOT NULL,
  `input_type`    ENUM('text','textarea','email','url','image') NOT NULL DEFAULT 'text',
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
--  SEED DATA
-- =====================================================================

-- Default administrator. Hash below is password_hash('Gravensoft@2026', PASSWORD_DEFAULT).
INSERT INTO `users` (`id`,`name`,`email`,`password_hash`,`role`,`status`) VALUES
(1,'Gravensoft Administrator','admin@gravensoft.tech','$2y$10$9GjA4.FfWCQxpOuIs3g.LOhOOVjxjEPn/4LCvpy4ROZFTlC0yJ0mC','admin','active');

INSERT INTO `categories` (`id`,`name`,`slug`,`kind`,`description`) VALUES
(1,'AI & Business Technology','ai-business-technology','post','How intelligent systems change the way organisations operate.'),
(2,'IoT & Engineering','iot-engineering','post','Sensors, devices and the architecture that connects them.'),
(3,'Digital Transformation','digital-transformation','post','Process, systems and organisational change.'),
(4,'Software & Africa','software-africa','post','Building software for real conditions on the continent.'),
(5,'Software & Business','software-business','post','Practical guidance for organisations commissioning software.'),
(6,'AI & Data','ai-data','post','Data, analytics and decision systems.'),
(7,'Software','software','project',NULL),
(8,'Artificial Intelligence','ai','project',NULL),
(9,'IoT & Smart Technology','iot','project',NULL),
(10,'Data','data','project',NULL),
(11,'Digital Experience','digital-experience','project',NULL);

-- ---------------------------------------------------------------------
-- Services
-- ---------------------------------------------------------------------
INSERT INTO `services`
(`id`,`name`,`slug`,`category`,`short_description`,`full_description`,`capabilities`,`icon`,`visual`,`featured`,`display_order`,`status`) VALUES
(1,'Digital Products','digital-products','Software',
 'Web and mobile products designed around the way people actually work, then engineered to hold up in production.',
 'We take a product from problem statement to running software: discovery, interface design, architecture, build, launch and iteration. The output is a product your team can operate, not a prototype that needs a developer standing next to it.',
 'Product discovery & scoping\nInterface and interaction design\nWeb application development\nMobile applications\nAPIs and integrations\nOngoing product iteration',
 'bi-window-stack','software',1,1,'published'),
(2,'Software Development','software-development','Software',
 'Custom business systems for organisations whose operations do not fit into off-the-shelf software.',
 'Schools, clinics, property managers and distributors each run on their own logic. We model that logic properly — records, roles, permissions, workflows, reporting — and build a system around it that stays maintainable as the organisation grows.',
 'Business management systems\nSchool and institution platforms\nProperty and tenancy systems\nInventory and operations tools\nReporting and role-based access\nMigration from spreadsheets and legacy tools',
 'bi-code-slash','systems',1,2,'published'),
(3,'AI & Data','ai-data','Intelligence',
 'Analytics, forecasting and decision support built on the data an organisation already produces.',
 'Most organisations are already sitting on useful data and reading none of it. We build the pipeline that cleans and consolidates it, then the interfaces that turn it into decisions — dashboards, alerts, forecasts and models that answer a specific operational question.',
 'Data pipelines and consolidation\nOperational dashboards\nForecasting and trend models\nDocument and text processing\nDecision-support tooling\nModel integration into existing products',
 'bi-graph-up','ai',1,3,'published'),
(4,'IoT & Smart Technology','iot-smart-technology','Engineering',
 'Connected devices, sensor networks and automation — from board-level prototype to a dashboard someone can act on.',
 'We design the whole chain: the sensor, the microcontroller firmware, the transport, the ingestion service and the interface that makes the readings useful. Hardware that reports nothing anyone reads is not a solution, so we build the last mile as carefully as the first.',
 'Sensor and device prototyping\nEmbedded firmware\nTelemetry and ingestion services\nMonitoring dashboards and alerting\nAutomation and control logic\nField deployment support',
 'bi-cpu','iot',1,4,'published'),
(5,'Branding & Digital Experience','branding-digital-experience','Design',
 'Identity, interface and digital communication built as one coherent system rather than a set of unrelated files.',
 'A brand is a working system: type, colour, layout, tone and the rules that hold them together across a product, a proposal and a social post. We build that system and the assets that come out of it.',
 'Brand identity and visual systems\nDesign systems and UI kits\nMarketing and product websites\nPresentation and document templates\nContent and campaign assets\nBrand guidelines',
 'bi-palette','brand',0,5,'published'),
(6,'ICT & Digital Transformation','ict-digital-transformation','Consulting',
 'Process design, systems strategy and the technical groundwork that makes new software actually get adopted.',
 'Transformation projects rarely fail on technology. They fail because the process underneath was never designed, or because nobody was trained to run the new system. We work on both — mapping the process first, then selecting, integrating and rolling out the systems that support it.',
 'Process mapping and redesign\nSystems and technology strategy\nInfrastructure and network planning\nIntegration between existing systems\nStaff training and handover\nTechnical advisory and support',
 'bi-diagram-3','transformation',0,6,'published');

-- ---------------------------------------------------------------------
-- Projects
-- ---------------------------------------------------------------------
INSERT INTO `projects`
(`id`,`name`,`slug`,`short_description`,`full_description`,`category_id`,`filters`,`visual`,`technology`,`project_type`,`nature`,`stage`,`featured`,`display_order`,`status`,`published_at`) VALUES
(1,'Farm Intelligence Platform','farm-intelligence-platform',
 'A platform that brings farm records, weather data and agronomic guidance into one view, so decisions are made on evidence instead of memory.',
 'The platform combines three streams that normally live apart: what the farm records itself (plots, plantings, inputs, yields), what the environment reports (rainfall, temperature, forecast windows) and what agronomic models suggest. Those are joined per plot and surfaced as a season timeline, so a manager can see what was planted, what it cost, what the weather did and what the yield came to.\n\nThe design work concentrated on the seasonal view. Agricultural data is only meaningful in sequence, and a conventional table hides that completely.',
 8,'ai,data','farm','PHP, MySQL, Chart.js, Weather APIs','Data platform','demo','completed',1,1,'published','2026-02-10 09:00:00'),
(2,'Smart Waste Network','smart-waste-network',
 'Connected bins that report fill level and let collection routes be planned against real demand rather than a fixed weekly schedule.',
 'Each unit carries an ultrasonic sensor and a low-power microcontroller that reports fill percentage on an interval. The ingestion service stores readings, flags units above threshold and groups them geographically into a suggested route.\n\nThe interesting engineering problem is not the sensor — it is the operations screen. A collection supervisor needs one glance to know which bins matter today, so the interface leads with an ordered priority list and treats the map as support.',
 9,'iot,data','waste','ESP32, MQTT, Node.js, Leaflet','Connected system','demo','completed',1,2,'published','2026-01-22 09:00:00'),
(3,'Property Operations Platform','property-operations-platform',
 'Units, tenancies, payments, maintenance and reporting for property managers who have outgrown a spreadsheet.',
 'The system models the relationships properly — a property holds units, a unit holds a tenancy, a tenancy generates a payment schedule, and maintenance requests attach to units rather than to people. That structure is what makes reliable arrears reporting possible.\n\nThe rent ledger was designed first and everything else was built around it, because in property management the ledger is the part that has to be exactly right.',
 7,'software','property','PHP, MySQL, Bootstrap, Mobile Money APIs','Business system','demo','completed',1,3,'published','2026-01-05 09:00:00'),
(4,'Institution Management Suite','institution-management-suite',
 'Student records, staff, timetables, fees and results for schools and training institutions.',
 'An institution runs several parallel systems — admissions, academics, finance, staffing — and most software forces them into one flat structure. This suite keeps them as separate modules over a shared identity layer, so a student record threads through admissions, results and the fee ledger without duplication.\n\nRole-based access was treated as a first-class requirement: a bursar, a class teacher and a head of school see genuinely different systems.',
 7,'software','institution','PHP, MySQL, PDF reporting, SMS gateway','Business system','demo','completed',0,4,'published','2025-12-12 09:00:00'),
(5,'Intelligent Business Dashboard','intelligent-business-dashboard',
 'An analytics layer that reads an organisation''s operational data and answers the questions its managers actually ask.',
 'The dashboard sits on top of existing operational databases rather than replacing them. It consolidates, models the important measures once, and then presents them as a small number of screens designed around real decisions: what is moving, what is stalling, what needs attention this week.\n\nRestraint was the design principle. The concept deliberately shows a handful of well-chosen figures instead of a wall of charts.',
 10,'ai,data','dashboard','Python, PostgreSQL, REST API, D3','Analytics','demo','completed',0,5,'published','2025-11-28 09:00:00'),
(6,'Connected Security Prototype','connected-security-prototype',
 'A sensor-based monitoring concept: door, motion and power sensors reporting to a single alert timeline.',
 'A concept study rather than a build. It works through the architecture of a small premises-monitoring system — the sensor set, the gateway, the event model, the escalation rules and the interface a responder would use at two in the morning.\n\nThe event timeline is the core idea. Security alerts are only useful in sequence and with context, so the concept treats the log as the primary interface rather than an afterthought.',
 9,'iot','security','ESP32, LoRa, MQTT, Web dashboard','Concept study','concept','in_development',0,6,'published','2025-11-04 09:00:00');

-- ---------------------------------------------------------------------
-- Insights — sample editorial. Authorship is attributed to the company,
-- not to invented individuals.
-- ---------------------------------------------------------------------
INSERT INTO `posts`
(`id`,`title`,`slug`,`excerpt`,`content`,`visual`,`category_id`,`tags`,`author_id`,`author_name`,`status`,`is_sample`,`featured`,`reading_minutes`,`published_at`,`seo_title`,`seo_description`) VALUES
(1,'How AI is changing business software in Africa','how-ai-is-changing-business-software-in-africa',
 'The useful applications are not the dramatic ones. They are the small, repetitive decisions that currently sit in someone''s head and stop the moment that person is unavailable.',
 '<p>Most conversations about artificial intelligence on the continent skip straight to the largest possible version of the idea. That is understandable, and it is also why so few of those conversations end in working software.</p><h2>Start where the decisions repeat</h2><p>The highest-value place to apply a model is rarely the most visible one. It is the decision an organisation makes forty times a day, always the same way, always by the same person, and never in writing. Which orders get flagged for review. Which accounts look like they are about to fall behind. Which stock line is quietly running down.</p><p>Those decisions are already being made — just informally, and only when that person is at their desk. Encoding them is a smaller technical problem than it sounds, and it produces something an organisation can immediately feel.</p><h2>The data problem is usually a process problem</h2><p>Organisations often say they lack the data for intelligent systems. In our experience the data exists; what is missing is a process that records it consistently. Three branches enter the same field three different ways, dates are stored as text, and the export changes shape every month.</p><p>That is fixable, and fixing it produces value on its own. Clean, consistently captured operational data improves ordinary reporting long before any model touches it.</p><h2>Design for intermittent conditions</h2><p>Connectivity is not uniform, and neither is power. A system that only works when the link is good is not a system — it is a demonstration. Practical intelligent software on the continent buffers locally, syncs when it can, and degrades to something still useful when it cannot.</p><h2>What this means for a business commissioning software</h2><p>Ask for a specific decision to be improved rather than for intelligence in the abstract. The scope stays honest, the result is measurable, and the system that comes out of it is one your team will actually keep using.</p>',
 'ai',1,'AI, business systems, Africa, automation',1,'Gravensoft Tech','published',0,1,6,'2026-03-04 09:00:00',
 'How AI Is Changing Business Software in Africa | Gravensoft Tech',
 'Where artificial intelligence produces real operational value for African businesses — and why the smallest, most repetitive decisions are usually the right place to start.'),
(2,'From sensors to decisions: understanding IoT systems','from-sensors-to-decisions-understanding-iot-systems',
 'A sensor that reports faithfully into a screen nobody reads has solved nothing. The engineering that matters happens after the reading arrives.',
 '<p>It is easy to be impressed by the hardware end of a connected system. A board on a bench, a live reading climbing on a serial monitor — it feels like the hard part is done. It is not.</p><h2>Four layers, not one</h2><p>Any working IoT deployment has four distinct layers, and each one can sink the project independently. There is the device — sensor, power, enclosure, firmware. There is transport, which has to survive the actual network conditions of the site. There is ingestion, where readings are validated, stored and made queryable. And there is the interface, where a human decides to do something.</p><p>Teams routinely spend eighty percent of their effort on the first layer and then discover the project fails at the fourth.</p><h2>Readings are not information</h2><p>A fill level of 68% means nothing on its own. Compared against the same bin last Tuesday, against a collection threshold, and against the eleven other bins on that route, it becomes a decision: go there today, not tomorrow.</p><p>Designing that comparison is the real work. It determines what you store, at what interval, and how far back — which in turn determines your power budget and your data model. Interface decisions travel backwards into hardware decisions.</p><h2>Design for the field, not the bench</h2><p>Devices lose power. Networks drop for six hours. Sensors drift, and eventually one gets knocked out of alignment by a truck. A system that assumes clean input will produce confident nonsense. Buffer readings locally, timestamp at the device, mark gaps honestly, and make a silent device visible in the interface rather than letting it disappear.</p><h2>Start with the screen</h2><p>We now sketch the operations screen before specifying the hardware. Whoever will use the system daily should be able to look at that sketch and say what they would do differently on Monday. If they cannot, the specification is not finished — no matter how good the board looks on the bench.</p>',
 'iot',2,'IoT, sensors, embedded, architecture',1,'Gravensoft Tech','published',0,1,7,'2026-02-18 09:00:00',
 'From Sensors to Decisions: Understanding IoT Systems | Gravensoft Tech',
 'The four layers of a working IoT system, why most projects fail at the last one, and how to design connected technology that survives real field conditions.'),
(3,'Why digital transformation fails without process design','why-digital-transformation-fails-without-process-design',
 'Software applied to an undesigned process does not fix the process. It makes its problems faster, permanent and considerably harder to argue with.',
 '<p>Organisations rarely abandon a transformation project because the software did not work. They abandon it because the software worked exactly as specified, and the specification described a process nobody had examined in years.</p><h2>Automating the current mess</h2><p>Every established organisation has processes that exist for historical reasons — a form that is filled in twice because two departments once disagreed, an approval that was added after one incident in 2014 and never removed. Digitising these faithfully hard-codes them. Worse, it removes the informal judgement that was quietly compensating for them.</p><h2>Map before you build</h2><p>Mapping a process properly takes days, not months, and it consistently surfaces three things: steps that produce no output anyone uses, steps duplicated across departments, and steps that exist only to correct an earlier step. Removing those before writing code is the cheapest improvement available in the whole project.</p><h2>Adoption is a design problem</h2><p>A system that takes an experienced clerk longer than their current method will lose, regardless of how much better it is at the organisational level. Individual users optimise for their own day. If the new system costs them time, they will keep a parallel spreadsheet, and within a month the official data is fiction.</p><p>This is a design requirement, not a training problem. The most-used screens have to be genuinely faster than what they replace.</p><h2>The handover determines the outcome</h2><p>The riskiest moment in a transformation project is the week after the implementers leave. If nobody internally can add a user, correct a record or explain what a field means, the system starts decaying immediately. Documentation, real training and a named internal owner do more for a project''s long-term survival than any feature on the roadmap.</p>',
 'transformation',3,'digital transformation, process design, adoption',1,'Gravensoft Tech','published',0,0,6,'2026-02-02 09:00:00',
 'Why Digital Transformation Fails Without Process Design | Gravensoft Tech',
 'Transformation projects fail on process and adoption far more often than on technology. What to map, what to remove and what to hand over.'),
(4,'Building software for real-world African businesses','building-software-for-real-world-african-businesses',
 'The constraints are specific: intermittent power, uneven connectivity, mixed device quality and mobile money. Software built without them in mind fails in week two.',
 '<p>Software written for stable offices and fast fibre behaves badly elsewhere. The failures are not dramatic — a form loses ten minutes of typing, a sync silently stops, a report takes four minutes on the machine the accountant actually has. Each is small. Together they decide whether a system is used.</p><h2>Assume the connection will drop</h2><p>Treat a lost connection as a normal state rather than an error. Long forms should save progress locally. Actions should queue and reconcile. The interface should show sync status plainly, because users trust a system that admits it is behind far more than one that pretends everything is fine.</p><h2>Build for the device that is actually there</h2><p>The target is often a mid-range Android phone on a shared connection, or a desktop that has been in service for seven years. That rules out heavy frameworks and image-heavy interfaces, and it rewards server-rendered pages, small payloads and modest JavaScript. It is a real engineering constraint and it produces better software.</p><h2>Payments mean mobile money</h2><p>Mobile money is the default, and it has its own semantics — asynchronous confirmation, partial payments, reference mismatches, reversals. A ledger designed around card payments will not model this correctly. Design the payment records around how money actually moves, or spend the next year reconciling by hand.</p><h2>Language, names and formats</h2><p>Names do not fit neat first-and-last fields. Addresses are frequently descriptive rather than numbered. Dates get entered in several formats by different branches. Validation that is too strict pushes users into typing nonsense to get past the form, which is worse than the messy input you were trying to prevent.</p><h2>The result travels well</h2><p>Systems built under these constraints tend to be fast, resilient and cheap to run. That is not a compromise. It is a competitive characteristic, and it holds up just as well in markets where the constraints are looser.</p>',
 'software',4,'software engineering, Africa, offline-first, mobile money',1,'Gravensoft Tech','published',0,0,7,'2026-01-15 09:00:00',
 'Building Software for Real-World African Businesses | Gravensoft Tech',
 'Practical engineering constraints for software built in Uganda and across Africa — connectivity, devices, mobile money and data entry realities.'),
(5,'What to consider before building a custom management system','what-to-consider-before-building-a-custom-management-system',
 'Custom software is the right answer less often than vendors suggest and more often than spreadsheets admit. Here is how to tell which side you are on.',
 '<p>Before commissioning a custom system it is worth establishing whether you need one. The honest answer is sometimes no — and a firm that tells you so early is worth more than one that does not.</p><h2>When off-the-shelf wins</h2><p>If your process is genuinely standard — ordinary bookkeeping, ordinary payroll, ordinary email — buy it. Established products have absorbed years of edge cases you have not thought of yet, and they cost a fraction of a build.</p><h2>When custom is justified</h2><p>Custom software earns its cost when your operating model is the thing that differentiates you, when you are running several disconnected tools and reconciling them manually, when an off-the-shelf product covers seventy percent and the missing thirty is the part that matters, or when the manual workaround has quietly become someone''s entire job.</p><h2>Know your process before the first meeting</h2><p>Arrive able to describe how work moves through the organisation today, including the parts that are embarrassing. The undocumented workarounds are usually the most important requirements in the room. A team that cannot describe its current process will spend the first third of the budget discovering it.</p><h2>Budget for the second year</h2><p>The build is not the whole cost. There is hosting, backup, support, training as staff turn over, and changes as the organisation shifts. A plan that ends at launch is not a plan. Ask what year two looks like before you sign.</p><h2>Ask who owns it</h2><p>Establish at the outset who owns the source code, where the data lives, how you export it and what happens if the relationship ends. A firm confident in its work will answer plainly. Ownership questions are much cheaper to settle before the build than after it.</p>',
 'systems',5,'custom software, procurement, business systems',1,'Gravensoft Tech','published',0,0,6,'2025-12-20 09:00:00',
 'What to Consider Before Building a Custom Management System | Gravensoft Tech',
 'How to decide between off-the-shelf and custom software, what to prepare before the first meeting, and the ownership questions to settle early.'),
(6,'The rise of intelligent dashboards','the-rise-of-intelligent-dashboards',
 'A dashboard crowded with charts is a way of avoiding a decision. The good ones answer a small number of questions clearly and say what changed.',
 '<p>Most dashboards are built by adding every chart anyone requested and shipping the result. The outcome is a screen that is checked daily for a fortnight and then never again.</p><h2>A dashboard is an argument</h2><p>A good operational screen makes a claim: this is how the business is doing, here is what changed, here is what needs attention. That requires editing — deciding what not to show — and editing is the part that usually gets skipped because every stakeholder wants their metric on the page.</p><h2>Comparison over absolutes</h2><p>A number by itself is close to meaningless. 4.2 million in sales is only informative next to last month, next to target, or next to the same week last year. Every headline figure should carry its comparison, and the comparison should be as visible as the number.</p><h2>Where intelligence actually helps</h2><p>The genuinely useful application of a model in this context is not prediction. It is attention. Which of these forty measures is behaving unusually right now? A modest anomaly check that surfaces three lines worth looking at beats a forecasting model nobody trusts.</p><h2>Design for the glance</h2><p>Managers look at these screens for twenty seconds between other tasks. That is the real design brief. One clear hierarchy, the most important figure largest, comparisons attached, colour used only where it carries meaning — and nothing on the page that has not earned its position.</p>',
 'data',6,'dashboards, analytics, data visualisation, decision support',1,'Gravensoft Tech','published',0,0,5,'2025-12-02 09:00:00',
 'The Rise of Intelligent Dashboards | Gravensoft Tech',
 'What separates a dashboard that gets used from one that gets ignored — editing, comparison, anomaly detection and designing for a twenty-second glance.');

-- ---------------------------------------------------------------------
-- Team
-- ---------------------------------------------------------------------
INSERT INTO `team_members`
(`id`,`name`,`role`,`bio`,`skills`,`is_placeholder`,`display_order`,`status`) VALUES
(1,'Benard','AI Engineering & Web Applications Lead','Benard leads the studio''s AI and web application work: retrieval systems, model integration and the PHP and JavaScript platforms they run inside. Benard scopes most engagements personally, stays on them through delivery and teaches the Academy''s AI and full-stack tracks.','Applied AI, Python, PHP, MySQL, System architecture',0,1,'published'),
(2,'Gibson','Robotics & IoT Engineer','Gibson designs the hardware side of Gravensoft''s connected systems: sensor nodes, motor control, firmware and the telemetry that carries a reading from a field in Wakiso to a dashboard in Kampala. Gibson also runs the Academy''s robotics and IoT labs.','ESP32, Embedded C, Robotics, MQTT, Sensor design',0,2,'published'),
(3,'Imran','React & Mobile Engineer','Imran builds the interfaces people actually touch: React web apps and React Native mobile apps, from component architecture to offline sync and app-store release. Imran also teaches the Academy''s React and mobile courses.','React, TypeScript, React Native, Next.js, UI engineering',0,3,'published');

-- ---------------------------------------------------------------------
-- Site settings
-- ---------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`,`setting_value`,`setting_group`,`label`,`input_type`,`display_order`) VALUES
('company_name','Gravensoft Tech','general','Company name','text',1),
('company_tagline','Technology built to move the real world.','general','Tagline','text',2),
('company_description','Gravensoft Tech is a technology company based in Kampala, Uganda providing digital products, software development, AI and data solutions, IoT and smart technology, branding and digital experience, and ICT and digital transformation services.','general','Company description','textarea',3),
('logo_path','assets/images/logo-mark.png','general','Logo','image',4),
('favicon_path','assets/images/favicon-64.png','general','Favicon','image',5),
('contact_email','hello@gravensoft.tech','contact','Contact email','email',1),
('contact_phone','+256 700 000 000','contact','Contact phone','text',2),
('contact_city','Kampala','contact','City','text',3),
('contact_country','Uganda','contact','Country','text',4),
('contact_address','Kampala, Uganda','contact','Address line','text',5),
('social_linkedin','https://www.linkedin.com/company/gravensoft-tech','social','LinkedIn','url',1),
('social_x','https://x.com/gravensofttech','social','X / Twitter','url',2),
('social_instagram','https://www.instagram.com/gravensofttech','social','Instagram','url',3),
('social_github','','social','GitHub','url',4),
('hero_headline','We build technology that turns ideas into working systems.','home','Hero headline','textarea',1),
('hero_description','Gravensoft Tech is a Kampala-based engineering and design studio. We design digital products, build the business systems organisations run on, and connect the devices and data behind them.','home','Hero description','textarea',2),
('hero_cta_label','Start a project','home','Hero button label','text',3),
('hero_cta_link','contact.php','home','Hero button link','text',4),
('hero_secondary_label','See our work','home','Hero secondary link label','text',5),
('hero_secondary_link','projects.php','home','Hero secondary link','text',6),
('footer_statement','Let''s build what''s next.','footer','Footer statement','text',1),
('footer_note','Gravensoft Tech — engineering and design, built in Kampala.','footer','Footer note','text',2),
('seo_default_title','Gravensoft Tech | Digital Products, Software, AI & IoT in Uganda','seo','Default SEO title','text',1),
('seo_default_description','Gravensoft Tech is a Uganda-based technology company building digital products, custom business software, AI and data systems, IoT and smart technology, and digital transformation for organisations across East Africa and beyond.','seo','Default SEO description','textarea',2),
('site_url','http://localhost/gravensoft','seo','Public site URL (used for canonical tags and structured data)','url',3),
('mail_enabled','0','mail','Email notifications enabled (0 = store enquiries in the database only)','text',1),
('mail_to','','mail','Notification recipient (only used when email is enabled)','email',2);
