CREATE TABLE IF NOT EXISTS sankrantis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year SMALLINT NOT NULL,
  rasi_idx TINYINT NOT NULL,
  jd_ut DOUBLE NOT NULL,
  utc_dt DATETIME NOT NULL,
  engine_version VARCHAR(20) NOT NULL,
  UNIQUE KEY sankranti_jd_unique (jd_ut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lunations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  new_moon_jd DOUBLE NOT NULL,
  new_moon_utc DATETIME NOT NULL,
  full_moon_jd DOUBLE NOT NULL,
  sun_rasi_start TINYINT NOT NULL,
  sun_rasi_end TINYINT NOT NULL,
  lunar_month_idx TINYINT NOT NULL,
  is_adhika TINYINT(1) NOT NULL DEFAULT 0,
  skips_month TINYINT(1) NOT NULL DEFAULT 0,
  engine_version VARCHAR(20) NOT NULL,
  UNIQUE KEY lunation_new_moon_unique (new_moon_jd)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_lunar_months (
  idx TINYINT PRIMARY KEY,
  name_sa VARCHAR(40) NOT NULL,
  name_ta VARCHAR(40) NOT NULL,
  name_en VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @has_name_ta = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='ref_lunar_months' AND column_name='name_ta');
SET @ddl = IF(@has_name_ta=0,
  'ALTER TABLE ref_lunar_months ADD COLUMN name_ta VARCHAR(40) NULL',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;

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
ON DUPLICATE KEY UPDATE name_sa=VALUES(name_sa),name_ta=VALUES(name_ta),name_en=VALUES(name_en);

CREATE TABLE IF NOT EXISTS period_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rule_code VARCHAR(40) NOT NULL,
  weekday TINYINT NOT NULL,
  divisor TINYINT NOT NULL,
  segment_no TINYINT NOT NULL,
  is_night TINYINT(1) NOT NULL DEFAULT 0,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  source VARCHAR(255) NULL,
  UNIQUE KEY period_rule_unique (rule_code,weekday,segment_no,is_night)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gowri_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  weekday TINYINT NOT NULL,
  is_night TINYINT(1) NOT NULL,
  segment_no TINYINT NOT NULL,
  gowri_name VARCHAR(20) NOT NULL,
  quality ENUM('good','neutral','bad') NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  source VARCHAR(255) NULL,
  UNIQUE KEY gowri_rule_unique (weekday,is_night,segment_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS festival_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  name_ta VARCHAR(120) NOT NULL,
  name_en VARCHAR(120) NOT NULL,
  category ENUM('major','vratham','monthly','tamil_special','national','jayanthi') NOT NULL,
  rule_type ENUM('SOLAR_DAY','TITHI','NAKSHATRA','TITHI_NAK','VARA_TITHI','VARA_NAK','SANKRANTI','CUSTOM') NOT NULL,
  month_system ENUM('tamil','lunar','none') NOT NULL DEFAULT 'none',
  month_idx TINYINT NULL,
  tithi_idx TINYINT NULL,
  nakshatra_idx TINYINT NULL,
  weekday TINYINT NULL,
  tamil_day TINYINT NULL,
  kala ENUM('sunrise','madhyahna','aparahna','pradosham','sunset','moonrise','nishita','arunodaya','any_day','full_day') NOT NULL DEFAULT 'sunrise',
  tie_break_json JSON NULL,
  duration_days TINYINT NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  notes TEXT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  source VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS festival_occurrences (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  festival_id INT NOT NULL,
  location_id INT NOT NULL,
  greg_date DATE NOT NULL,
  day_no TINYINT NOT NULL DEFAULT 1,
  start_dt DATETIME NULL,
  end_dt DATETIME NULL,
  note VARCHAR(255) NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  warnings_json JSON NULL,
  UNIQUE KEY festival_occurrence_unique (festival_id,location_id,greg_date),
  FOREIGN KEY (festival_id) REFERENCES festival_rules(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS muhurtham_event_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name_ta VARCHAR(100) NULL,
  name_en VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS muhurtham_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_type_id INT NOT NULL,
  factor ENUM('tithi','nakshatra','weekday','yoga','karana','tamil_month','lunar_month','lagna','special') NOT NULL,
  value_idx INT NULL,
  value_code VARCHAR(40) NULL,
  effect ENUM('allow','prefer','avoid','forbid') NOT NULL,
  weight SMALLINT NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  scope ENUM('day','window') NOT NULL DEFAULT 'day',
  tradition VARCHAR(40) NOT NULL DEFAULT 'general',
  rule_set_version VARCHAR(20) NOT NULL DEFAULT 'general-0',
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  source VARCHAR(255) NULL,
  FOREIGN KEY (event_type_id) REFERENCES muhurtham_event_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS muhurtham_event_config (
  event_type_id INT PRIMARY KEY,
  min_window_minutes SMALLINT NOT NULL DEFAULT 30,
  allow_adhika TINYINT(1) NOT NULL DEFAULT 0,
  use_balam TINYINT(1) NOT NULL DEFAULT 1,
  use_lagna TINYINT(1) NOT NULL DEFAULT 0,
  rule_set_version VARCHAR(20) NOT NULL DEFAULT 'general-0',
  FOREIGN KEY (event_type_id) REFERENCES muhurtham_event_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS muhurtham_blackouts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_type_id INT NULL,
  name VARCHAR(100) NOT NULL,
  rule_type ENUM('tamil_month','date_range_by_sun_nakshatra','lunar_month','adhika','custom') NOT NULL,
  params_json JSON NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'unverified',
  FOREIGN KEY (event_type_id) REFERENCES muhurtham_event_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ref_nakshatra_varjyam (
  nakshatra_idx TINYINT PRIMARY KEY,
  start_ghati TINYINT NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'verified',
  source VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO ref_nakshatra_varjyam (nakshatra_idx,start_ghati,reference_status,source) VALUES
(1,51,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(2,25,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(3,31,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(4,41,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(5,15,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(6,22,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(7,31,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(8,21,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(9,33,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(10,31,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(11,21,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(12,19,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(13,22,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(14,21,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(15,15,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(16,15,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(17,11,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(18,15,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(19,57,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(20,25,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(21,21,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(22,11,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(23,11,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(24,19,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(25,17,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(26,25,'verified','Tamil Panchang Spec Part 2 section 4.2'),
(27,31,'verified','Tamil Panchang Spec Part 2 section 4.2');

CREATE TABLE IF NOT EXISTS ref_nakshatra_amrit (
  nakshatra_idx TINYINT PRIMARY KEY,
  start_ghati TINYINT NULL,
  length_ghatis TINYINT NOT NULL DEFAULT 4,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'needs_calibration',
  calibration_samples INT NOT NULL DEFAULT 0,
  source VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO ref_nakshatra_amrit (nakshatra_idx)
SELECT n FROM (
  SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27
) numbers;

CREATE TABLE IF NOT EXISTS nalla_neram_fixed (
  weekday TINYINT NOT NULL,
  is_night TINYINT(1) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  reference_status ENUM('verified','corroborated','unverified','needs_calibration') NOT NULL DEFAULT 'needs_calibration',
  source VARCHAR(255) NULL,
  PRIMARY KEY (weekday,is_night,start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS chandra_transitions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  jd_ut DOUBLE NOT NULL,
  utc_dt DATETIME NOT NULL,
  rasi_idx TINYINT NOT NULL,
  engine_version VARCHAR(20) NOT NULL,
  UNIQUE KEY chandra_transition_jd_unique (jd_ut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS panchang_segments (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  daily_id BIGINT NOT NULL,
  element ENUM('tithi','nakshatra','yoga','karana') NOT NULL,
  index_no TINYINT NOT NULL,
  pada TINYINT NULL,
  start_dt DATETIME NOT NULL,
  end_dt DATETIME NOT NULL,
  KEY panchang_segments_daily_element (daily_id,element)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @has_reference_status = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='period_rules' AND column_name='reference_status');
SET @ddl = IF(@has_reference_status=0,
  'ALTER TABLE period_rules ADD COLUMN reference_status ENUM(''verified'',''corroborated'',''unverified'',''needs_calibration'') NOT NULL DEFAULT ''unverified''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_source = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='period_rules' AND column_name='source');
SET @ddl = IF(@has_source=0,'ALTER TABLE period_rules ADD COLUMN source VARCHAR(255) NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;

SET @has_reference_status = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='gowri_rules' AND column_name='reference_status');
SET @ddl = IF(@has_reference_status=0,
  'ALTER TABLE gowri_rules ADD COLUMN reference_status ENUM(''verified'',''corroborated'',''unverified'',''needs_calibration'') NOT NULL DEFAULT ''unverified''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_source = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='gowri_rules' AND column_name='source');
SET @ddl = IF(@has_source=0,'ALTER TABLE gowri_rules ADD COLUMN source VARCHAR(255) NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;

SET @has_reference_status = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='festival_rules' AND column_name='reference_status');
SET @ddl = IF(@has_reference_status=0,
  'ALTER TABLE festival_rules ADD COLUMN reference_status ENUM(''verified'',''corroborated'',''unverified'',''needs_calibration'') NOT NULL DEFAULT ''unverified''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_source = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='festival_rules' AND column_name='source');
SET @ddl = IF(@has_source=0,'ALTER TABLE festival_rules ADD COLUMN source VARCHAR(255) NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;

SET @has_reference_status = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='festival_occurrences' AND column_name='reference_status');
SET @ddl = IF(@has_reference_status=0,
  'ALTER TABLE festival_occurrences ADD COLUMN reference_status ENUM(''verified'',''corroborated'',''unverified'',''needs_calibration'') NOT NULL DEFAULT ''unverified''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_warnings_json = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='festival_occurrences' AND column_name='warnings_json');
SET @ddl = IF(@has_warnings_json=0,'ALTER TABLE festival_occurrences ADD COLUMN warnings_json JSON NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;

SET @has_reference_status = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='reference_status');
SET @ddl = IF(@has_reference_status=0,
  'ALTER TABLE muhurtham_rules ADD COLUMN reference_status ENUM(''verified'',''corroborated'',''unverified'',''needs_calibration'') NOT NULL DEFAULT ''unverified''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_source = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='source');
SET @ddl = IF(@has_source=0,'ALTER TABLE muhurtham_rules ADD COLUMN source VARCHAR(255) NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_scope = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='scope');
SET @ddl = IF(@has_scope=0,
  'ALTER TABLE muhurtham_rules ADD COLUMN scope ENUM(''day'',''window'') NOT NULL DEFAULT ''day''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_tradition = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='tradition');
SET @ddl = IF(@has_tradition=0,
  'ALTER TABLE muhurtham_rules ADD COLUMN tradition VARCHAR(40) NOT NULL DEFAULT ''general''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_value_code = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='value_code');
SET @ddl = IF(@has_value_code=0,'ALTER TABLE muhurtham_rules ADD COLUMN value_code VARCHAR(40) NULL','SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
SET @has_rule_set_version = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='muhurtham_rules' AND column_name='rule_set_version');
SET @ddl = IF(@has_rule_set_version=0,
  'ALTER TABLE muhurtham_rules ADD COLUMN rule_set_version VARCHAR(20) NOT NULL DEFAULT ''general-0''',
  'SELECT 1');
PREPARE panchang_stmt FROM @ddl;
EXECUTE panchang_stmt;
DEALLOCATE PREPARE panchang_stmt;
ALTER TABLE muhurtham_rules MODIFY value_idx INT NULL;

INSERT INTO gowri_rules
(weekday,is_night,segment_no,gowri_name,quality,reference_status,source)
SELECT
  seq.weekday,
  IF(seq.period_type='night',1,0),
  cell.segment_no,
  cell.gowri_name,
  IF(cell.gowri_name IN ('Uthi','Amirdha','Laabam','Dhanam','Sugam'),'good','bad'),
  IF(seq.period_type='night' AND seq.weekday IN (0,3),'corroborated','verified'),
  'Tamil Panchang Spec Part 2 section 4.1'
FROM JSON_TABLE(
  '[{"weekday":0,"period_type":"day","names":["Uthi","Amirdha","Rogam","Laabam","Dhanam","Sugam","Soram","Visham"]},
    {"weekday":1,"period_type":"day","names":["Amirdha","Visham","Rogam","Laabam","Dhanam","Sugam","Soram","Uthi"]},
    {"weekday":2,"period_type":"day","names":["Rogam","Laabam","Dhanam","Sugam","Soram","Uthi","Visham","Amirdha"]},
    {"weekday":3,"period_type":"day","names":["Laabam","Dhanam","Sugam","Soram","Visham","Uthi","Amirdha","Rogam"]},
    {"weekday":4,"period_type":"day","names":["Dhanam","Sugam","Soram","Uthi","Amirdha","Visham","Rogam","Laabam"]},
    {"weekday":5,"period_type":"day","names":["Sugam","Soram","Uthi","Visham","Amirdha","Rogam","Laabam","Dhanam"]},
    {"weekday":6,"period_type":"day","names":["Soram","Uthi","Visham","Amirdha","Rogam","Laabam","Dhanam","Sugam"]},
    {"weekday":0,"period_type":"night","names":["Dhanam","Sugam","Soram","Visham","Uthi","Amirdha","Rogam","Laabam"]},
    {"weekday":1,"period_type":"night","names":["Sugam","Soram","Uthi","Amirdha","Visham","Rogam","Laabam","Dhanam"]},
    {"weekday":2,"period_type":"night","names":["Soram","Uthi","Visham","Amirdha","Rogam","Laabam","Dhanam","Sugam"]},
    {"weekday":3,"period_type":"night","names":["Uthi","Amirdha","Rogam","Laabam","Dhanam","Sugam","Soram","Visham"]},
    {"weekday":4,"period_type":"night","names":["Amirdha","Visham","Rogam","Laabam","Dhanam","Sugam","Soram","Uthi"]},
    {"weekday":5,"period_type":"night","names":["Rogam","Laabam","Dhanam","Sugam","Soram","Uthi","Visham","Amirdha"]},
    {"weekday":6,"period_type":"night","names":["Laabam","Dhanam","Sugam","Soram","Uthi","Visham","Amirdha","Rogam"]}]',
  '$[*]' COLUMNS (
    weekday TINYINT PATH '$.weekday',
    period_type VARCHAR(5) PATH '$.period_type',
    names JSON PATH '$.names'
  )
) AS seq
JOIN JSON_TABLE(seq.names, '$[*]' COLUMNS (
  segment_no FOR ORDINALITY,
  gowri_name VARCHAR(20) PATH '$'
)) AS cell
WHERE TRUE -- without this, ON DUPLICATE is read as the JOIN's condition
ON DUPLICATE KEY UPDATE
  gowri_name=VALUES(gowri_name),
  quality=VALUES(quality),
  reference_status=VALUES(reference_status),
  source=VALUES(source);

INSERT INTO period_rules
(rule_code,weekday,divisor,segment_no,is_night,reference_status,source)
SELECT 'DURMUHURTHAM',weekday,15,segment_no,0,'corroborated',
       'Tamil Panchang Spec Part 2 section 4.4; golden test pending'
FROM (
  SELECT 0 weekday,14 segment_no UNION ALL
  SELECT 1,9 UNION ALL SELECT 1,12 UNION ALL
  SELECT 2,4 UNION ALL SELECT 3,8 UNION ALL
  SELECT 4,6 UNION ALL SELECT 4,12 UNION ALL
  SELECT 5,4 UNION ALL SELECT 5,9 UNION ALL
  SELECT 6,1
) dur_slots
ON DUPLICATE KEY UPDATE
  divisor=VALUES(divisor),
  is_night=VALUES(is_night),
  reference_status=VALUES(reference_status),
  source=VALUES(source);

INSERT IGNORE INTO muhurtham_event_types (code,name_en) VALUES
('MARRIAGE','Marriage'),('GRIHA_PRAVESAM','House-warming'),('NAMAKARANAM','Name ceremony'),
('ANNAPRASANA','First feeding'),('KARNA_VEDHA','Ear piercing'),('UPANAYANAM','Thread ceremony'),
('VEHICLE','Vehicle purchase'),('BUSINESS_START','Business start'),('LAND_PURCHASE','Land purchase'),
('SEEMANTHAM','Seemantham'),('VIDYARAMBHAM','Beginning of learning'),('TRAVEL_START','Travel');

INSERT IGNORE INTO muhurtham_event_config
(event_type_id,min_window_minutes,allow_adhika,use_balam,use_lagna,rule_set_version)
SELECT id,30,0,1,0,'general-0' FROM muhurtham_event_types;

INSERT IGNORE INTO muhurtham_rules
(event_type_id,factor,value_idx,value_code,effect,weight,scope,tradition,rule_set_version,reference_status,source)
SELECT event_type_id,factor,value_idx,value_code,effect,weight,scope,'general','general-0','unverified',
       'Tamil Panchang Spec Part 2 section 6.6'
FROM (
  SELECT e.id event_type_id,'nakshatra' factor,n.idx value_idx,NULL value_code,'prefer' effect,10 weight,'window' scope
  FROM muhurtham_event_types e
  JOIN (SELECT 4 idx UNION ALL SELECT 5 UNION ALL SELECT 10 UNION ALL SELECT 12 UNION ALL SELECT 13
        UNION ALL SELECT 15 UNION ALL SELECT 17 UNION ALL SELECT 19 UNION ALL SELECT 21 UNION ALL SELECT 26 UNION ALL SELECT 27) n
  WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'tithi',t.idx,NULL,'prefer',IF(t.idx<16,6,3),'window'
  FROM muhurtham_event_types e
  JOIN (SELECT 2 idx UNION ALL SELECT 3 UNION ALL SELECT 5 UNION ALL SELECT 7 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 13
        UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 20 UNION ALL SELECT 22 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 28) t
  WHERE e.code='MARRIAGE'
  UNION ALL SELECT e.id,'tithi',30,NULL,'forbid',0,'window' FROM muhurtham_event_types e WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'tithi',t.idx,NULL,'avoid',-10,'window'
  FROM muhurtham_event_types e
  JOIN (SELECT 4 idx UNION ALL SELECT 9 UNION ALL SELECT 14 UNION ALL SELECT 19 UNION ALL SELECT 24 UNION ALL SELECT 29) t
  WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'tithi',t.idx,NULL,'avoid',-8,'window'
  FROM muhurtham_event_types e JOIN (SELECT 8 idx UNION ALL SELECT 23) t WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'weekday',d.idx,NULL,d.effect,6,'day'
  FROM muhurtham_event_types e
  JOIN (SELECT 1 idx,'prefer' effect UNION ALL SELECT 3,'prefer' UNION ALL SELECT 4,'prefer' UNION ALL SELECT 5,'prefer'
        UNION ALL SELECT 0,'avoid' UNION ALL SELECT 2,'avoid') d
  WHERE e.code='MARRIAGE'
  UNION ALL SELECT e.id,'yoga',NULL,'bad','avoid',-8,'window' FROM muhurtham_event_types e WHERE e.code='MARRIAGE'
  UNION ALL SELECT e.id,'karana',NULL,'Vishti','avoid',-10,'window' FROM muhurtham_event_types e WHERE e.code='MARRIAGE'
  UNION ALL SELECT e.id,'lunar_month',NULL,'adhika','forbid',0,'day' FROM muhurtham_event_types e WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'tamil_month',m.idx,NULL,'avoid',-15,'day'
  FROM muhurtham_event_types e JOIN (SELECT 4 idx UNION ALL SELECT 6 UNION ALL SELECT 9) m WHERE e.code='MARRIAGE'
  UNION ALL
  SELECT e.id,'nakshatra',n.idx,NULL,'prefer',10,'window'
  FROM muhurtham_event_types e
  JOIN (SELECT 4 idx UNION ALL SELECT 5 UNION ALL SELECT 12 UNION ALL SELECT 14 UNION ALL SELECT 17
        UNION ALL SELECT 21 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 26 UNION ALL SELECT 27) n
  WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL
  SELECT e.id,'tithi',t.idx,NULL,'prefer',6,'window'
  FROM muhurtham_event_types e JOIN (SELECT 2 idx UNION ALL SELECT 3 UNION ALL SELECT 5 UNION ALL SELECT 7 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 13) t
  WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL
  SELECT e.id,'tithi',t.idx,NULL,'avoid',-10,'window'
  FROM muhurtham_event_types e JOIN (SELECT 4 idx UNION ALL SELECT 9 UNION ALL SELECT 14 UNION ALL SELECT 19 UNION ALL SELECT 24 UNION ALL SELECT 29 UNION ALL SELECT 30) t
  WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL
  SELECT e.id,'weekday',d.idx,NULL,d.effect,6,'day'
  FROM muhurtham_event_types e
  JOIN (SELECT 1 idx,'prefer' effect UNION ALL SELECT 3,'prefer' UNION ALL SELECT 4,'prefer' UNION ALL SELECT 5,'prefer'
        UNION ALL SELECT 0,'avoid' UNION ALL SELECT 2,'avoid' UNION ALL SELECT 6,'avoid') d
  WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL SELECT e.id,'lunar_month',NULL,'adhika','forbid',0,'day' FROM muhurtham_event_types e WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL
  SELECT e.id,'tamil_month',m.idx,NULL,'avoid',-15,'day'
  FROM muhurtham_event_types e JOIN (SELECT 4 idx UNION ALL SELECT 6 UNION ALL SELECT 9) m WHERE e.code='GRIHA_PRAVESAM'
  UNION ALL
  SELECT e.id,r.factor,r.value_idx,r.value_code,r.effect,r.weight,r.scope
  FROM muhurtham_event_types e
  JOIN (
    SELECT 'tithi' factor,4 value_idx,NULL value_code,'avoid' effect,-6 weight,'window' scope
    UNION ALL SELECT 'tithi',9,NULL,'avoid',-6,'window'
    UNION ALL SELECT 'tithi',14,NULL,'avoid',-6,'window'
    UNION ALL SELECT 'tithi',19,NULL,'avoid',-6,'window'
    UNION ALL SELECT 'tithi',24,NULL,'avoid',-6,'window'
    UNION ALL SELECT 'tithi',29,NULL,'avoid',-6,'window'
    UNION ALL SELECT 'tithi',30,NULL,'avoid',-8,'window'
    UNION ALL SELECT 'karana',NULL,'Vishti','avoid',-10,'window'
    UNION ALL SELECT 'weekday',1,NULL,'prefer',4,'day'
    UNION ALL SELECT 'weekday',3,NULL,'prefer',4,'day'
    UNION ALL SELECT 'weekday',4,NULL,'prefer',4,'day'
    UNION ALL SELECT 'weekday',5,NULL,'prefer',4,'day'
    UNION ALL SELECT 'yoga',NULL,'bad','avoid',-6,'window'
    UNION ALL SELECT 'lunar_month',NULL,'adhika','avoid',-10,'day'
  ) r
  WHERE e.code IN ('NAMAKARANAM','ANNAPRASANA','KARNA_VEDHA','UPANAYANAM','VEHICLE',
    'BUSINESS_START','LAND_PURCHASE','SEEMANTHAM','VIDYARAMBHAM','TRAVEL_START')
) seeded_rules;
