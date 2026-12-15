-- Database Bakfietsgarage Amersfoort (CMS)
-- Importeren: phpMyAdmin > nieuwe database 'bakfietsgarage' (utf8mb4_unicode_ci) > Importeren > dit bestand.
-- Bevat de tabellen en de startinhoud. Geen accounts: maak die met
--   php setup.php --email=... --password=...

SET NAMES utf8mb4;

CREATE TABLE `login_attempts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `opening_hours` (
  `day` int NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'closed',
  `time_from` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `time_to` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `page_versions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `pages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `intro_nl` text COLLATE utf8mb4_unicode_ci,
  `intro_en` text COLLATE utf8mb4_unicode_ci,
  `body_nl` text COLLATE utf8mb4_unicode_ci,
  `body_en` text COLLATE utf8mb4_unicode_ci,
  `seo_title_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `seo_title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_nl` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_en` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blocks` mediumtext COLLATE utf8mb4_unicode_ci,
  `draft` mediumtext COLLATE utf8mb4_unicode_ci,
  `updated_at` datetime NOT NULL,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `password_resets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `photos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `file` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alt_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `alt_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `file` (`file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `price_groups` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name_nl` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `name_en` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `prices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `group_id` int DEFAULT NULL,
  `title_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `text_nl` text COLLATE utf8mb4_unicode_ci,
  `text_en` text COLLATE utf8mb4_unicode_ci,
  `price` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  `active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `services` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `text_nl` text COLLATE utf8mb4_unicode_ci,
  `text_en` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
  `active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `settings` (
  `setting_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Startinhoud

INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (1,'home','Dé bakfietsspecialist van Amersfoort','The cargo bike specialist in Amersfoort','Onderhoud en reparatie van Urban Arrow, Gazelle Makki, Lovens, Carqon en Winora. Officieel servicepunt van Urban Arrow, Gazelle Makki en Lovens in Amersfoort, Vathorst en Nieuwland.','Maintenance and repair of Urban Arrow, Gazelle Makki, Lovens, Carqon and Winora. Official service point for Urban Arrow, Gazelle Makki and Lovens in Amersfoort, Vathorst and Nieuwland.','## Waarom Bakfietsgarage Amersfoort?\n\n- Specialist in bakfietsen\n- Officieel servicepunt van Urban Arrow, Gazelle Makki en Lovens\n- Ervaring met de elektrische systemen van Bosch\n- Ook onderhoud en reparatie van leasebakfietsen\n- Schadebeoordeling en schaderapporten voor verzekeraars\n- Persoonlijke aandacht voor jou en jouw bakfiets\n- Snelle service en duidelijke communicatie\n- Actief in Amersfoort, Vathorst en Nieuwland\n\nWij werken alleen op afspraak. Zo hebben we altijd tijd voor jouw bakfiets.','## Why Bakfietsgarage Amersfoort?\n\n- Cargo bike specialists\n- Official service point for Urban Arrow, Gazelle Makki and Lovens\n- Experienced with Bosch electric systems\n- Maintenance and repair of lease cargo bikes too\n- Damage assessments and damage reports for insurers\n- Personal attention for you and your cargo bike\n- Fast service and clear communication\n- Serving Amersfoort, Vathorst and Nieuwland\n\nWe work by appointment only, so we always have time for your cargo bike.','','','Bakfiets onderhoud en reparatie in Amersfoort, Vathorst en Nieuwland: Urban Arrow, Gazelle Makki, Lovens, Carqon en Winora.','Cargo bike maintenance and repair in Amersfoort, Vathorst and Nieuwland: Urban Arrow, Gazelle Makki, Lovens, Carqon and Winora.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (2,'diensten','Onderhoud en reparatie','Maintenance and repair','Van een servicebeurt tot het oplossen van een storing of het herstellen van schade: wij zorgen dat je bakfiets veilig en soepel blijft rijden.','From a service to fixing a fault or repairing damage: we keep your cargo bike riding safely and smoothly.','Regelmatig onderhoud verlengt de levensduur van je bakfiets en voorkomt dure reparaties. Laat je bakfiets daarom op tijd controleren door een specialist.\n\n## Ook voor leasebakfietsen\n\nHeb je je bakfiets via een leaseconstructie? Ook dan kun je bij ons terecht. Wij verzorgen onderhoud en reparaties aan bakfietsen die zijn geleased via onder andere:\n\n- Lease a Bike\n- LeaseGemak\n- Fietslease\n\n## Schade aan je bakfiets?\n\nIs je bakfiets beschadigd door een aanrijding, valpartij of ander ongeval? Wij beoordelen de schade en stellen een schaderapport op voor de verzekeraar. Daarin staan de schade en de reparaties die nodig zijn, zodat je het verder met je verzekering kunt afhandelen. Daarna repareren we je bakfiets.\n\n## Jouw bakfiets verdient goed onderhoud\n\nWacht niet tot een klein probleem een grote reparatie wordt. Met regelmatig onderhoud blijft je bakfiets betrouwbaar en veilig. Heb je een reparatie nodig, wil je een onderhoudsbeurt plannen of heb je schade aan je bakfiets? Neem gerust contact met ons op.','Regular maintenance extends the life of your cargo bike and prevents expensive repairs. Have it checked by a specialist in time.\n\n## Lease cargo bikes too\n\nDid you get your cargo bike through a lease? You are welcome here too. We maintain and repair cargo bikes leased through, among others:\n\n- Lease a Bike\n- LeaseGemak\n- Fietslease\n\n## Damage to your cargo bike?\n\nWas your cargo bike damaged in a collision, a fall or another accident? We assess the damage and write a damage report for your insurer. It describes the damage and the repairs needed, so you can settle it with your insurance. Then we repair your cargo bike.\n\n## Your cargo bike deserves good maintenance\n\nDo not wait until a small problem becomes a big repair. Regular maintenance keeps your cargo bike reliable and safe. Need a repair, want to book a service or has your cargo bike been damaged? Feel free to get in touch.','','','Onderhoud, reparatie en schadeherstel van bakfietsen in Amersfoort, ook leasebakfietsen. Met schaderapport voor je verzekeraar en Bosch accu- en motorcontrole.','Servicing, repair and damage repair of cargo bikes in Amersfoort, lease bikes included. With a damage report for your insurer and Bosch battery and motor checks.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (3,'prijzen','Prijzen','Prices','Duidelijke prijzen voor onderhoud en servicebeurten.','Clear prices for maintenance and servicing.','## Onderhoudsbeurt Standaard: voor de regelmatige fietser\n\nGebruik jij je bakfiets dagelijks voor korte ritten, zoals kinderen naar school brengen of boodschappen doen? Met de Standaard onderhoudsbeurt blijft je fiets in topconditie en voorkom je verrassingen.\n\n- Ideaal voor regelmatig gebruik\n- Voorkomt slijtage en verlengt de levensduur\n\n## APK-keuring of onderhoud voor je bakfiets?\n\n[Neem contact met ons op](contact) en maak een afspraak. Als je je bakfiets komt brengen, krijg je eerst een offerte.','## Standard service: for the regular cyclist\n\nDo you use your cargo bike every day for short trips, like taking the kids to school or doing the shopping? With the Standard service your bike stays in top condition and you avoid surprises.\n\n- Ideal for regular use\n- Prevents wear and extends its lifespan\n\n## Safety inspection (APK) or maintenance for your cargo bike?\n\n[Get in touch](contact) and make an appointment. When you bring in your cargo bike, you first get a quote.','','','Prijzen voor bakfiets onderhoud en servicebeurten bij Bakfietsgarage Amersfoort.','Prices for cargo bike maintenance and servicing at Bakfietsgarage Amersfoort.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (4,'merken','Onze merken','Our brands','Wij onderhouden en repareren de bekende bakfietsmerken. Van Urban Arrow, Gazelle Makki en Lovens zijn we officieel servicepunt.','We maintain and repair the well-known cargo bike brands. We are an official service point for Urban Arrow, Gazelle Makki and Lovens.','Rijd je op een ander merk? Neem contact op, dan kijken we of we je kunnen helpen.','Riding a different brand? Get in touch and we will see if we can help.','','','Onderhoud en reparatie van Urban Arrow, Gazelle Makki, Lovens, Carqon en Winora bakfietsen in Amersfoort.','Maintenance and repair of Urban Arrow, Gazelle Makki, Lovens, Carqon and Winora cargo bikes in Amersfoort.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (5,'service','Haal- en brengservice','Pickup and delivery','Geen tijd om langs te komen? Wij halen je bakfiets op en brengen hem weer terug.','No time to drop by? We pick up your cargo bike and bring it back.','Je maakt een afspraak en wij halen je bakfiets bij je op. Na het onderhoud of de reparatie brengen we hem weer terug.\n\nNeem contact op voor de mogelijkheden in jouw wijk.','Make an appointment and we will collect your cargo bike from your home. After the maintenance or repair, we bring it back.\n\nGet in touch to check the options in your area.','','','Haal- en brengservice voor je bakfiets in Amersfoort, Vathorst en Nieuwland.','Pickup and delivery service for your cargo bike in Amersfoort, Vathorst and Nieuwland.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (6,'over-ons','Over ons','About us','Bakfietsgarage Amersfoort is de bakfietswerkplaats van Fiets Boek aan de Arnhemseweg.','Bakfietsgarage Amersfoort is the cargo bike workshop of Fiets Boek on the Arnhemseweg.','Wij weten hoe belangrijk je bakfiets is: voor de kinderen, de boodschappen of je werk. Daarom zorgen we voor een snelle en zorgvuldige reparatie, zodat je weer veilig de weg op kunt.\n\nBakfietsgarage Amersfoort is onderdeel van Fiets Boek Fietsenwinkel Amersfoort.','We know how important your cargo bike is: for the kids, the shopping or your work. That is why we repair it quickly and carefully, so you can get back on the road safely.\n\nBakfietsgarage Amersfoort is part of Fiets Boek bicycle shop in Amersfoort.','','','Bakfietsgarage Amersfoort, de bakfietswerkplaats van Fiets Boek aan de Arnhemseweg in Amersfoort.','Bakfietsgarage Amersfoort, the cargo bike workshop of Fiets Boek on the Arnhemseweg in Amersfoort.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `pages` (`id`, `page_key`, `title_nl`, `title_en`, `intro_nl`, `intro_en`, `body_nl`, `body_en`, `seo_title_nl`, `seo_title_en`, `meta_nl`, `meta_en`, `image`, `blocks`, `draft`, `updated_at`, `updated_by`) VALUES (7,'contact','Contact en afspraak maken','Contact and appointments','Wij werken alleen op afspraak. Bel, app of mail ons en we plannen je bakfiets in.','We work by appointment only. Call, message or email us and we will book in your cargo bike.','','','','','Maak een afspraak bij Bakfietsgarage Amersfoort. Bel, app of mail ons.','Make an appointment at Bakfietsgarage Amersfoort. Call, message or email us.',NULL,NULL,NULL,'2026-12-15 13:04:31',NULL);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (1,'Onderhoud en servicebeurten','Maintenance and servicing','Een complete controle en afstelling, zodat je bakfiets veilig en betrouwbaar blijft.','A full check and adjustment, so your cargo bike stays safe and reliable.',10,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (2,'Reparatie van elektrische bakfietsen','Electric cargo bike repair','Snelle en vakkundige reparatie van je elektrische bakfiets.','Fast and expert repair of your electric cargo bike.',20,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (3,'Storingen opsporen','Fault diagnosis','Doet je bakfiets het niet goed? Wij zoeken uit wat er mis is en lossen het op.','Something not working right? We find out what is wrong and fix it.',30,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (4,'Remmen, banden en aandrijving','Brakes, tyres and drivetrain','Vervangen en afstellen van remmen, banden, ketting en andere onderdelen.','Replacing and adjusting brakes, tyres, chain and other parts.',40,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (5,'Accu- en motorcontrole (Bosch)','Battery and motor check (Bosch)','Uitlezen en controleren van de Bosch accu en motor.','Reading out and checking the Bosch battery and motor.',50,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (6,'Schadeherstel en schaderapport','Damage repair and damage report','Schade door een aanrijding of valpartij? Wij beoordelen de schade, maken een schaderapport voor de verzekeraar en repareren je bakfiets.','Damage from a collision or a fall? We assess the damage, write a damage report for your insurer and repair your cargo bike.',60,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (7,'Leasebakfietsen','Lease cargo bikes','Onderhoud en reparatie van leasebakfietsen, onder andere van Lease a Bike, LeaseGemak en Fietslease.','Maintenance and repair of lease cargo bikes, including Lease a Bike, LeaseGemak and Fietslease.',70,1);
INSERT INTO `services` (`id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `sort_order`, `active`) VALUES (8,'Haal- en brengservice','Pickup and delivery','Wij halen je bakfiets op en brengen hem na het onderhoud weer terug.','We collect your cargo bike and bring it back after the work is done.',80,1);
INSERT INTO `price_groups` (`id`, `name_nl`, `name_en`, `sort_order`) VALUES (1,'Onderhoud','Maintenance',10);
INSERT INTO `price_groups` (`id`, `name_nl`, `name_en`, `sort_order`) VALUES (2,'Reparatie','Repair',20);
INSERT INTO `price_groups` (`id`, `name_nl`, `name_en`, `sort_order`) VALUES (3,'Haal- en brengservice','Pickup and delivery',30);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (1,1,'Onderhoudsbeurt Standaard','Standard service','Voor de regelmatige fietser','For the regular cyclist','€ 149',10,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (2,1,'Grote servicebeurt','Full service','Complete onderhoudsbeurt van je bakfiets.','Complete maintenance of your cargo bike.','',20,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (3,1,'APK-keuring','Safety inspection (APK)','Je krijgt eerst een offerte als je je bakfiets komt brengen.','You first get a quote when you bring in your cargo bike.','',30,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (4,1,'Accu- en motorcontrole (Bosch)','Battery and motor check (Bosch)','Uitlezen en controleren van het elektrische systeem.','Reading out and checking the electric system.','',40,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (5,2,'Arbeid per kwartier','Labour per 15 minutes','Exclusief onderdelen','Excluding parts','',50,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (6,2,'Band vervangen','Tyre replacement','Voor of achter','Front or rear','',60,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (7,2,'Remblokken vervangen','Brake pad replacement','Per rem','Per brake','',70,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (8,2,'Storing opsporen','Fault diagnosis','','','',80,1);
INSERT INTO `prices` (`id`, `group_id`, `title_nl`, `title_en`, `text_nl`, `text_en`, `price`, `sort_order`, `active`) VALUES (9,3,'Haal- en brengservice','Pickup and delivery','Ophalen en terugbrengen van je bakfiets.','Collecting and returning your cargo bike.','',90,1);
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (1,'closed','','');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (2,'open','09:00','17:00');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (3,'open','09:00','17:00');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (4,'closed','','');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (5,'open','09:00','17:00');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (6,'open','09:00','16:00');
INSERT INTO `opening_hours` (`day`, `status`, `time_from`, `time_to`) VALUES (7,'closed','','');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('address_line1','Arnhemseweg 44-46');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('address_line2','3817 CJ Amersfoort');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('contact_bar_en','By appointment only');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('contact_bar_nl','Alleen op afspraak');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('db_version','2');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('email','info@fiets-boek.nl');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('home_price','1');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('notice_active','0');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('notice_en','');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('notice_from','');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('notice_nl','');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('notice_until','');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('opening_hours_en','Monday: closed\nTuesday: 09:00 – 17:00\nWednesday: 09:00 – 17:00\nThursday: closed\nFriday: 09:00 – 17:00\nSaturday: 09:00 – 16:00\nSunday: closed');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('opening_hours_nl','Maandag: gesloten\nDinsdag: 09.00 – 17.00\nWoensdag: 09.00 – 17.00\nDonderdag: gesloten\nVrijdag: 09.00 – 17.00\nZaterdag: 09.00 – 16.00\nZondag: gesloten');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('phone','033-7505833');
INSERT INTO `settings` (`setting_key`, `value`) VALUES ('whatsapp','033-7505833');
