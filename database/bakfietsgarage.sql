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
CREATE TABLE `pages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `page_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_nl` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title_en` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `intro_nl` text COLLATE utf8mb4_unicode_ci,
  `intro_en` text COLLATE utf8mb4_unicode_ci,
  `body_nl` text COLLATE utf8mb4_unicode_ci,
  `body_en` text COLLATE utf8mb4_unicode_ci,
  `meta_nl` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `meta_en` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL,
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
CREATE TABLE `prices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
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
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Startinhoud

INSERT INTO `pages` VALUES (1,'home','Dé bakfietsspecialist van Amersfoort','The cargo bike specialist in Amersfoort','Onderhoud en reparatie van Urban Arrow, Gazelle Makki en Lovens. Officieel servicepunt voor Amersfoort, Vathorst en Nieuwland.','Maintenance and repair of Urban Arrow, Gazelle Makki and Lovens. Official service point for Amersfoort, Vathorst and Nieuwland.','## Waarom Bakfietsgarage Amersfoort?\n\n- Specialist in bakfietsen\n- Officieel servicepunt van Urban Arrow, Gazelle Makki en Lovens\n- Ervaring met de elektrische systemen van Bosch\n- Snelle service en duidelijke communicatie\n- Actief in Amersfoort, Vathorst en Nieuwland\n\nWij werken alleen op afspraak. Zo hebben we altijd tijd voor jouw bakfiets.','## Why Bakfietsgarage Amersfoort?\n\n- Cargo bike specialists\n- Official service point for Urban Arrow, Gazelle Makki and Lovens\n- Experienced with Bosch electric systems\n- Fast service and clear communication\n- Serving Amersfoort, Vathorst and Nieuwland\n\nWe work by appointment only, so we always have time for your cargo bike.','Bakfiets onderhoud en reparatie in Amersfoort, Vathorst en Nieuwland. Officieel servicepunt van Urban Arrow, Gazelle Makki en Lovens.','Cargo bike maintenance and repair in Amersfoort, Vathorst and Nieuwland. Official service point for Urban Arrow, Gazelle Makki and Lovens.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (2,'diensten','Onderhoud en reparatie','Maintenance and repair','Van een servicebeurt tot het oplossen van een storing: wij zorgen dat je bakfiets veilig en soepel blijft rijden.','From a service to fixing a fault: we keep your cargo bike riding safely and smoothly.','Regelmatig onderhoud verlengt de levensduur van je bakfiets en voorkomt dure reparaties. Laat je bakfiets daarom op tijd controleren door een specialist.','Regular maintenance extends the life of your cargo bike and prevents expensive repairs. Have it checked by a specialist in time.','Onderhoud, servicebeurten en reparatie van elektrische bakfietsen in Amersfoort. Remmen, banden, aandrijving en Bosch accu- en motorcontrole.','Servicing and repair of electric cargo bikes in Amersfoort. Brakes, tyres, drivetrain and Bosch battery and motor checks.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (3,'prijzen','Prijzen','Prices','Duidelijke prijzen voor onderhoud en servicebeurten.','Clear prices for maintenance and servicing.','Twijfel je wat je bakfiets nodig heeft? Neem contact op, dan denken we met je mee.','Not sure what your cargo bike needs? Get in touch and we will help you decide.','Prijzen voor bakfiets onderhoud en servicebeurten bij Bakfietsgarage Amersfoort.','Prices for cargo bike maintenance and servicing at Bakfietsgarage Amersfoort.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (4,'merken','Onze merken','Our brands','Wij zijn officieel servicepunt van drie bakfietsmerken. Door die focus kennen we deze fietsen door en door.','We are an official service point for three cargo bike brands. That focus means we know these bikes inside out.','Rijd je op een ander merk? Neem contact op, dan kijken we of we je kunnen helpen.','Riding a different brand? Get in touch and we will see if we can help.','Officieel servicepunt van Urban Arrow, Gazelle Makki en Lovens bakfietsen in Amersfoort.','Official service point for Urban Arrow, Gazelle Makki and Lovens cargo bikes in Amersfoort.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (5,'service','Haal- en brengservice','Pickup and delivery','Geen tijd om langs te komen? Wij halen je bakfiets op en brengen hem weer terug.','No time to drop by? We pick up your cargo bike and bring it back.','Je maakt een afspraak en wij halen je bakfiets bij je op. Na het onderhoud of de reparatie brengen we hem weer terug.\n\nNeem contact op voor de mogelijkheden in jouw wijk.','Make an appointment and we will collect your cargo bike from your home. After the maintenance or repair, we bring it back.\n\nGet in touch to check the options in your area.','Haal- en brengservice voor je bakfiets in Amersfoort, Vathorst en Nieuwland.','Pickup and delivery service for your cargo bike in Amersfoort, Vathorst and Nieuwland.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (6,'over-ons','Over ons','About us','Bakfietsgarage Amersfoort is de bakfietswerkplaats van Fiets Boek aan de Arnhemseweg.','Bakfietsgarage Amersfoort is the cargo bike workshop of Fiets Boek on the Arnhemseweg.','Wij weten hoe belangrijk je bakfiets is: voor de kinderen, de boodschappen of je werk. Daarom zorgen we voor een snelle en zorgvuldige reparatie, zodat je weer veilig de weg op kunt.\n\nBakfietsgarage Amersfoort is onderdeel van Fiets Boek Fietsenwinkel Amersfoort.','We know how important your cargo bike is: for the kids, the shopping or your work. That is why we repair it quickly and carefully, so you can get back on the road safely.\n\nBakfietsgarage Amersfoort is part of Fiets Boek bicycle shop in Amersfoort.','Bakfietsgarage Amersfoort, de bakfietswerkplaats van Fiets Boek aan de Arnhemseweg in Amersfoort.','Bakfietsgarage Amersfoort, the cargo bike workshop of Fiets Boek on the Arnhemseweg in Amersfoort.',NULL,'2026-12-01 11:38:59');
INSERT INTO `pages` VALUES (7,'contact','Contact en afspraak maken','Contact and appointments','Wij werken alleen op afspraak. Bel, app of mail ons en we plannen je bakfiets in.','We work by appointment only. Call, message or email us and we will book in your cargo bike.','','','Maak een afspraak bij Bakfietsgarage Amersfoort. Bel, app of mail ons.','Make an appointment at Bakfietsgarage Amersfoort. Call, message or email us.',NULL,'2026-12-01 11:38:59');
INSERT INTO `services` VALUES (1,'Onderhoud en servicebeurten','Maintenance and servicing','Een complete controle en afstelling, zodat je bakfiets veilig en betrouwbaar blijft.','A full check and adjustment, so your cargo bike stays safe and reliable.',10,1);
INSERT INTO `services` VALUES (2,'Reparatie van elektrische bakfietsen','Electric cargo bike repair','Snelle en vakkundige reparatie van je elektrische bakfiets.','Fast and expert repair of your electric cargo bike.',20,1);
INSERT INTO `services` VALUES (3,'Storingen opsporen','Fault diagnosis','Doet je bakfiets het niet goed? Wij zoeken uit wat er mis is en lossen het op.','Something not working right? We find out what is wrong and fix it.',30,1);
INSERT INTO `services` VALUES (4,'Remmen, banden en aandrijving','Brakes, tyres and drivetrain','Vervangen en afstellen van remmen, banden, ketting en andere onderdelen.','Replacing and adjusting brakes, tyres, chain and other parts.',40,1);
INSERT INTO `services` VALUES (5,'Accu- en motorcontrole (Bosch)','Battery and motor check (Bosch)','Uitlezen en controleren van de Bosch accu en motor.','Reading out and checking the Bosch battery and motor.',50,1);
INSERT INTO `services` VALUES (6,'Haal- en brengservice','Pickup and delivery','Wij halen je bakfiets op en brengen hem na het onderhoud weer terug.','We collect your cargo bike and bring it back after the work is done.',60,1);
INSERT INTO `prices` VALUES (1,'Kleine servicebeurt','Basic service','Controle en afstelling van remmen, versnellingen en banden.','Check and adjustment of brakes, gears and tyres.','',10,1);
INSERT INTO `prices` VALUES (2,'Grote servicebeurt','Full service','Complete onderhoudsbeurt van je bakfiets.','Complete maintenance of your cargo bike.','',20,1);
INSERT INTO `prices` VALUES (3,'Accu- en motorcontrole (Bosch)','Battery and motor check (Bosch)','Uitlezen en controleren van het elektrische systeem.','Reading out and checking the electric system.','',30,1);
INSERT INTO `prices` VALUES (4,'Haal- en brengservice','Pickup and delivery','Ophalen en terugbrengen van je bakfiets.','Collecting and returning your cargo bike.','',40,1);
INSERT INTO `settings` VALUES ('address_line1','Arnhemseweg 44-46');
INSERT INTO `settings` VALUES ('address_line2','3817 CJ Amersfoort');
INSERT INTO `settings` VALUES ('email','info@fiets-boek.nl');
INSERT INTO `settings` VALUES ('opening_hours_en','Monday: closed\nTuesday: 09:00 – 17:00\nWednesday: 09:00 – 17:00\nThursday: closed\nFriday: 09:00 – 17:00\nSaturday: 09:00 – 16:00\nSunday: closed');
INSERT INTO `settings` VALUES ('opening_hours_nl','Maandag: gesloten\nDinsdag: 09.00 – 17.00\nWoensdag: 09.00 – 17.00\nDonderdag: gesloten\nVrijdag: 09.00 – 17.00\nZaterdag: 09.00 – 16.00\nZondag: gesloten');
INSERT INTO `settings` VALUES ('phone','033-7505833');
INSERT INTO `settings` VALUES ('whatsapp','033-7505833');
