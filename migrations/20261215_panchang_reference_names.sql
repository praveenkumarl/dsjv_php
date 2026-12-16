CREATE TABLE IF NOT EXISTS ref_tithis (
  idx TINYINT PRIMARY KEY,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL,
  paksha ENUM('shukla','krishna') NOT NULL,
  nature VARCHAR(20) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_nakshatras (
  idx TINYINT PRIMARY KEY,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL,
  lord VARCHAR(20) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_yogas (
  idx TINYINT PRIMARY KEY,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL,
  quality ENUM('good','neutral','bad') NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_karanas (
  idx TINYINT PRIMARY KEY,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL,
  is_vishti TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_lunar_months (
  idx TINYINT PRIMARY KEY,
  name_sa VARCHAR(40) NOT NULL,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @has_name_ta = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='ref_lunar_months' AND column_name='name_ta'
);
SET @ddl = IF(@has_name_ta=0,
  'ALTER TABLE ref_lunar_months ADD COLUMN name_ta VARCHAR(40) NULL',
  'SELECT 1');
PREPARE panchang_reference_stmt FROM @ddl;
EXECUTE panchang_reference_stmt;
DEALLOCATE PREPARE panchang_reference_stmt;

INSERT INTO ref_tithis (idx,name_ta,name_en,paksha,nature) VALUES
(1,'பிரதமை','Prathame','shukla','normal'),
(2,'துவிதியை','Dwithiya','shukla','normal'),
(3,'திருதியை','Thrithiya','shukla','normal'),
(4,'சதுர்த்தி','Chathurthi','shukla','normal'),
(5,'பஞ்சமி','Panchami','shukla','normal'),
(6,'சஷ்டி','Shashti','shukla','normal'),
(7,'சப்தமி','Saptami','shukla','normal'),
(8,'அஷ்டமி','Ashtami','shukla','normal'),
(9,'நவமி','Navami','shukla','normal'),
(10,'தசமி','Dashami','shukla','normal'),
(11,'ஏகாதசி','Ekadashi','shukla','normal'),
(12,'துவாதசி','Dwadashi','shukla','normal'),
(13,'திரயோதசி','Thrayodashi','shukla','normal'),
(14,'சதுர்த்தசி','Chaturdashi','shukla','normal'),
(15,'பௌர்ணமி','Poornima','shukla','purnima'),
(16,'பிரதமை','Prathame','krishna','normal'),
(17,'துவிதியை','Dwithiya','krishna','normal'),
(18,'திருதியை','Thrithiya','krishna','normal'),
(19,'சதுர்த்தி','Chathurthi','krishna','normal'),
(20,'பஞ்சமி','Panchami','krishna','normal'),
(21,'சஷ்டி','Shashti','krishna','normal'),
(22,'சப்தமி','Saptami','krishna','normal'),
(23,'அஷ்டமி','Ashtami','krishna','normal'),
(24,'நவமி','Navami','krishna','normal'),
(25,'தசமி','Dashami','krishna','normal'),
(26,'ஏகாதசி','Ekadashi','krishna','normal'),
(27,'துவாதசி','Dwadashi','krishna','normal'),
(28,'திரயோதசி','Thrayodashi','krishna','normal'),
(29,'சதுர்த்தசி','Chaturdashi','krishna','normal'),
(30,'அமாவாசை','Amavasya','krishna','amavasya')
ON DUPLICATE KEY UPDATE
  name_ta=VALUES(name_ta),name_en=VALUES(name_en),paksha=VALUES(paksha),nature=VALUES(nature);

INSERT INTO ref_nakshatras (idx,name_ta,name_en) VALUES
(1,'அசுவினி','Aswini'),
(2,'பரணி','Bharani'),
(3,'கிருத்திகை','Krithika'),
(4,'ரோகிணி','Rohini'),
(5,'மிருகசிரீஷம்','Mrigashirsha'),
(6,'திருவாதிரை','Arudra'),
(7,'புனர்பூசம்','Punarvasu'),
(8,'பூசம்','Pushyami'),
(9,'ஆயில்யம்','Ashlesha'),
(10,'மகம்','Magha'),
(11,'பூரம்','Poorva Phalguni'),
(12,'உத்திரம்','Uthra Phalguni'),
(13,'ஹஸ்தம்','Hastha'),
(14,'சித்திரை','Chitra'),
(15,'சுவாதி','Swaathi'),
(16,'விசாகம்','Vishaakha'),
(17,'அனுஷம்','Anuraadha'),
(18,'கேட்டை','Jyeshta'),
(19,'மூலம்','Moola'),
(20,'பூராடம்','Poorva Ashaada'),
(21,'உத்திராடம்','Uthra Ashaada'),
(22,'திருவோணம்','Shraavan'),
(23,'அவிட்டம்','Dhanishta'),
(24,'சதயம்','Shathabhisha'),
(25,'பூரட்டாதி','Poorva Bhadrapada'),
(26,'உத்திரட்டாதி','Uthra Bhadrapada'),
(27,'ரேவதி','Revathi')
ON DUPLICATE KEY UPDATE name_ta=VALUES(name_ta),name_en=VALUES(name_en);

INSERT INTO ref_yogas (idx,name_ta,name_en) VALUES
(1,'விஷ்கம்பம்','Vishkambha'),
(2,'ப்ரீதி','Prithi'),
(3,'ஆயுஷ்மான்','Ayushman'),
(4,'செளபாக்யம்','Saubhagya'),
(5,'சோபனம்','Sobhana'),
(6,'அதிகண்டம்','Atiganda'),
(7,'சுகர்மம்','Sukarman'),
(8,'திருதி','Dhrithi'),
(9,'சூலம்','Soola'),
(10,'கண்டம்','Ganda'),
(11,'விருத்தி','Vridhi'),
(12,'துருவம்','Dhruva'),
(13,'வ்யாகதம்','Vyaghata'),
(14,'ஹர்ஷணம்','Harshana'),
(15,'வஜ்ரம்','Vajra'),
(16,'சித்தி','Siddhi'),
(17,'வியதீபாதம்','Vyatipata'),
(18,'வரீயான்','Variyan'),
(19,'பரிகம்','Parigha'),
(20,'சிவம்','Siva'),
(21,'சித்தம்','Siddha'),
(22,'சாத்தியம்','Sadhya'),
(23,'சுபம்','Subha'),
(24,'சுப்பிரம்','Sukla'),
(25,'பிராம்மியம்','Bramha'),
(26,'ஐந்திரம்','Indra'),
(27,'வைதிருதி','Vaidhruthi')
ON DUPLICATE KEY UPDATE name_ta=VALUES(name_ta),name_en=VALUES(name_en);

INSERT INTO ref_karanas (idx,name_ta,name_en,is_vishti) VALUES
(1,'கிம்ஸ்துக்கினம்','Kimstughna',0),
(2,'பவ','Bava',0),(3,'பாலவ','Balava',0),(4,'கௌலவ','Kaulava',0),(5,'தைதுலை','Taitula',0),(6,'கரசை','Garaja',0),(7,'வணிசை','Vanija',0),(8,'பத்தரை','Vishti',1),
(9,'பவ','Bava',0),(10,'பாலவ','Balava',0),(11,'கௌலவ','Kaulava',0),(12,'தைதுலை','Taitula',0),(13,'கரசை','Garaja',0),(14,'வணிசை','Vanija',0),(15,'பத்தரை','Vishti',1),
(16,'பவ','Bava',0),(17,'பாலவ','Balava',0),(18,'கௌலவ','Kaulava',0),(19,'தைதுலை','Taitula',0),(20,'கரசை','Garaja',0),(21,'வணிசை','Vanija',0),(22,'பத்தரை','Vishti',1),
(23,'பவ','Bava',0),(24,'பாலவ','Balava',0),(25,'கௌலவ','Kaulava',0),(26,'தைதுலை','Taitula',0),(27,'கரசை','Garaja',0),(28,'வணிசை','Vanija',0),(29,'பத்தரை','Vishti',1),
(30,'பவ','Bava',0),(31,'பாலவ','Balava',0),(32,'கௌலவ','Kaulava',0),(33,'தைதுலை','Taitula',0),(34,'கரசை','Garaja',0),(35,'வணிசை','Vanija',0),(36,'பத்தரை','Vishti',1),
(37,'பவ','Bava',0),(38,'பாலவ','Balava',0),(39,'கௌலவ','Kaulava',0),(40,'தைதுலை','Taitula',0),(41,'கரசை','Garaja',0),(42,'வணிசை','Vanija',0),(43,'பத்தரை','Vishti',1),
(44,'பவ','Bava',0),(45,'பாலவ','Balava',0),(46,'கௌலவ','Kaulava',0),(47,'தைதுலை','Taitula',0),(48,'கரசை','Garaja',0),(49,'வணிசை','Vanija',0),(50,'பத்தரை','Vishti',1),
(51,'பவ','Bava',0),(52,'பாலவ','Balava',0),(53,'கௌலவ','Kaulava',0),(54,'தைதுலை','Taitula',0),(55,'கரசை','Garaja',0),(56,'வணிசை','Vanija',0),(57,'பத்தரை','Vishti',1),
(58,'சகுனி','Shakuni',0),
(59,'சதுஷ்பாத','Chatushpada',0),
(60,'நாகவ','Nagava',0)
ON DUPLICATE KEY UPDATE name_ta=VALUES(name_ta),name_en=VALUES(name_en),is_vishti=VALUES(is_vishti);

INSERT INTO ref_lunar_months (idx,name_sa,name_ta,name_en) VALUES
(1,'Chaitra','சைத்ரம்','Chaitra'),
(2,'Vaishakha','வைசாகம்','Vaishakha'),
(3,'Jyeshtha','ஜ்யேஷ்டம்','Jyeshtha'),
(4,'Ashadha','ஆஷாடம்','Ashadha'),
(5,'Shravana','ஸ்ராவணம்','Shravana'),
(6,'Bhadrapada','பாத்ரபதம்','Bhadrapada'),
(7,'Ashwayuja','ஆஸ்வயுஜம்','Ashwayuja'),
(8,'Kartika','கார்த்திகம்','Kartika'),
(9,'Margashirsha','மார்கசீர்ஷம்','Margashirsha'),
(10,'Pushya','புஷ்யம்','Pushya'),
(11,'Magha','மாகம்','Magha'),
(12,'Phalguna','பால்குணம்','Phalguna')
ON DUPLICATE KEY UPDATE
  name_sa=VALUES(name_sa),name_ta=VALUES(name_ta),name_en=VALUES(name_en);
