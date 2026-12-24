-- Packages, prices, add-ons, payments and renewal follow-ups.
-- Only creates new pkg_* tables and fills them. No existing table is changed, and
-- running it again changes nothing, so edits made in the app are kept.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS pkg_module (
  code varchar(20) NOT NULL PRIMARY KEY,
  name_en varchar(60) NOT NULL,
  name_ta varchar(80) NOT NULL,
  sort_order int NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pkg_category (
  code varchar(20) NOT NULL PRIMARY KEY,
  name varchar(60) NOT NULL,
  sort_order int NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code is the value stored in user.user_type
CREATE TABLE IF NOT EXISTS pkg_package (
  code varchar(20) NOT NULL PRIMARY KEY,
  name_en varchar(60) NOT NULL,
  name_ta varchar(80) NOT NULL,
  all_modules tinyint(1) NOT NULL DEFAULT 0,
  is_builtin tinyint(1) NOT NULL DEFAULT 0,
  active tinyint(1) NOT NULL DEFAULT 1,
  sort_order int NOT NULL DEFAULT 0,
  duration_days int NOT NULL DEFAULT 365
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pkg_package_module (
  package_code varchar(20) NOT NULL,
  module_code varchar(20) NOT NULL,
  PRIMARY KEY (package_code, module_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- price of a package, or of one module bought as an add-on; NULL means "not set yet"
CREATE TABLE IF NOT EXISTS pkg_price (
  item_type varchar(10) NOT NULL,
  item_code varchar(20) NOT NULL,
  category_code varchar(20) NOT NULL,
  new_price decimal(10,2) DEFAULT NULL,
  renewal_price decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (item_type, item_code, category_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- phone columns use the same collation as user.phone
CREATE TABLE IF NOT EXISTS pkg_user_module (
  phone varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  module_code varchar(20) NOT NULL,
  PRIMARY KEY (phone, module_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pkg_user_profile (
  phone varchar(20) COLLATE utf8mb4_general_ci NOT NULL PRIMARY KEY,
  category_code varchar(20) NOT NULL DEFAULT '',
  gender varchar(10) NOT NULL DEFAULT '',
  w_group varchar(30) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pkg_payment (
  id int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_rowid int NOT NULL,
  phone varchar(20) NOT NULL,
  name varchar(48) NOT NULL,
  gender varchar(10) NOT NULL DEFAULT '',
  place varchar(40) NOT NULL DEFAULT '',
  package_code varchar(20) NOT NULL,
  package_name varchar(200) NOT NULL,
  addons varchar(200) NOT NULL DEFAULT '',
  category_name varchar(60) NOT NULL DEFAULT '',
  pay_type varchar(10) NOT NULL,
  amount decimal(10,2) NOT NULL,
  sow_share decimal(10,2) NOT NULL,
  mani_share decimal(10,2) NOT NULL,
  praveen_share decimal(10,2) NOT NULL,
  paid_on date NOT NULL,
  valid_until date NOT NULL,
  w_group varchar(30) NOT NULL DEFAULT '',
  note varchar(200) NOT NULL DEFAULT '',
  cancelled tinyint(1) NOT NULL DEFAULT 0,
  -- what the user had before, so a cancelled entry can be put back
  previous_type varchar(20) NOT NULL DEFAULT '',
  previous_expiry date DEFAULT NULL,
  created_by varchar(20) NOT NULL DEFAULT '',
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY pkg_payment_date (pay_type, paid_on),
  KEY pkg_payment_user (user_rowid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pkg_followup (
  user_rowid int NOT NULL,
  due_date date NOT NULL,
  status varchar(30) NOT NULL,
  note varchar(200) NOT NULL DEFAULT '',
  updated_by varchar(20) NOT NULL DEFAULT '',
  updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_rowid, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WhatsApp groups members are added to; the newest is offered first
CREATE TABLE IF NOT EXISTS pkg_group (
  id int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name varchar(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO pkg_group (name) VALUES
  ('Group-I'), ('Group-II'), ('Group-III'), ('Group-IV'), ('Group-V'), ('Group-VI'), ('Group-VII');

INSERT IGNORE INTO pkg_module (code, name_en, name_ta, sort_order) VALUES
  ('guide', 'Muhurtham Guide', 'முகூர்த்த வழிகாட்டி', 1),
  ('panchang', 'Panchangam', 'பஞ்சாங்கம்', 2),
  ('hora', 'Hora', 'ஹோரை', 3),
  ('pancha_pakshi', 'Pancha Pakshi', 'பஞ்ச பட்சி', 4),
  ('tara', 'Thaara Palan', 'தாரா பலன்', 5),
  ('birth', 'Birth Chart', 'ஜாதகம்', 6),
  ('matching', 'Marriage Matching', 'திருமண பொருத்தம்', 7),
  ('jamakol', 'Jamakol', 'ஜாமக்கோள்', 8),
  ('prasannam', 'Prasannam', 'பிரசன்னம்', 9),
  ('numerology', 'Numerology', 'எண் கணிதம்', 10),
  ('planet', 'Planet Kaarakam', 'கிரக காரகம்', 11),
  ('rasi', 'Rasi Kaarakam', 'ராசி காரகம்', 12);

INSERT IGNORE INTO pkg_category (code, name, sort_order) VALUES
  ('STUDENT', 'DSJV Student', 1),
  ('OUTSIDER', 'Outsider', 2),
  ('SEVAI', 'DSJV Sevai Kulu', 3),
  ('NIRVAGA', 'DSJV Nirvaga Kulu', 4);

INSERT IGNORE INTO pkg_package (code, name_en, name_ta, all_modules, is_builtin, sort_order) VALUES
  ('PAID', 'Premium', 'பிரீமியம்', 1, 1, 1),
  ('MUHURTHAM', 'Muhurtham', 'முகூர்த்தம்', 0, 1, 2),
  ('BIRTH', 'Horoscope', 'ஜாதகம்', 0, 1, 3),
  ('MATCH', 'Matching', 'பொருத்தம்', 0, 1, 4),
  ('PANCHANG', 'Panchangam', 'பஞ்சாங்கம்', 0, 1, 9),
  ('JAMAKOL', 'Jamakol', 'ஜாமக்கோள்', 0, 1, 10),
  ('PRASANNAM', 'Prasannam', 'பிரசன்னம்', 0, 1, 13),
  ('NUMEROLOGY', 'Numerology', 'எண் கணிதம்', 0, 1, 14),
  ('ADMIN', 'Admin (Premium + administration)', 'நிர்வாகி', 1, 1, 15),
  ('SUPER', 'Super user (Premium + maintenance)', 'நிர்வாக அதிகாரி', 1, 1, 16);

-- the old combined packages stay for existing users but are no longer offered: users now tick
-- several packages, and anyone with more than one is stored as CUSTOM with their own modules
INSERT IGNORE INTO pkg_package (code, name_en, name_ta, all_modules, is_builtin, active, sort_order) VALUES
  ('CUSTOM', 'Multiple packages', 'பல தொகுப்புகள்', 0, 1, 0, 99),
  ('BIRTHMATCH', 'Horoscope + Matching', 'ஜாதகம் + பொருத்தம்', 0, 1, 0, 5),
  ('BIRTHPANCH', 'Horoscope + Panchangam', 'ஜாதகம் + பஞ்சாங்கம்', 0, 1, 0, 6),
  ('BIRTHPANCHMATCH', 'Horoscope + Panchangam + Matching', 'ஜாதகம் + பஞ்சாங்கம் + பொருத்தம்', 0, 1, 0, 7),
  ('BIRTHTHARA', 'Horoscope + Thaara', 'ஜாதகம் + தாரா', 0, 1, 0, 8),
  ('JAMAMATCH', 'Jamakol + Matching', 'ஜாமக்கோள் + பொருத்தம்', 0, 1, 0, 11),
  ('JAMABIRTH', 'Jamakol + Horoscope', 'ஜாமக்கோள் + ஜாதகம்', 0, 1, 0, 12);

INSERT IGNORE INTO pkg_package_module (package_code, module_code) VALUES
  ('MUHURTHAM', 'guide'),
  ('BIRTH', 'birth'),
  ('MATCH', 'matching'), ('MATCH', 'planet'),
  ('BIRTHMATCH', 'birth'), ('BIRTHMATCH', 'matching'), ('BIRTHMATCH', 'pancha_pakshi'),
  ('BIRTHPANCH', 'birth'), ('BIRTHPANCH', 'panchang'), ('BIRTHPANCH', 'pancha_pakshi'), ('BIRTHPANCH', 'tara'), ('BIRTHPANCH', 'hora'),
  ('BIRTHPANCHMATCH', 'birth'), ('BIRTHPANCHMATCH', 'matching'), ('BIRTHPANCHMATCH', 'panchang'), ('BIRTHPANCHMATCH', 'pancha_pakshi'), ('BIRTHPANCHMATCH', 'tara'), ('BIRTHPANCHMATCH', 'hora'), ('BIRTHPANCHMATCH', 'planet'),
  ('BIRTHTHARA', 'birth'), ('BIRTHTHARA', 'pancha_pakshi'), ('BIRTHTHARA', 'tara'), ('BIRTHTHARA', 'planet'),
  ('PANCHANG', 'panchang'), ('PANCHANG', 'pancha_pakshi'), ('PANCHANG', 'tara'), ('PANCHANG', 'hora'), ('PANCHANG', 'planet'),
  ('JAMAKOL', 'jamakol'), ('JAMAKOL', 'planet'),
  ('JAMAMATCH', 'jamakol'), ('JAMAMATCH', 'matching'), ('JAMAMATCH', 'planet'),
  ('JAMABIRTH', 'jamakol'), ('JAMABIRTH', 'birth'), ('JAMABIRTH', 'pancha_pakshi'), ('JAMABIRTH', 'planet'),
  ('PRASANNAM', 'prasannam'),
  ('NUMEROLOGY', 'numerology');

-- Prices taken from the 2024 register and the renewal sheet. Anything not listed is set in the app.
INSERT IGNORE INTO pkg_price (item_type, item_code, category_code, new_price, renewal_price) VALUES
  ('package', 'PAID', 'STUDENT', 3200, 1000), ('package', 'PAID', 'OUTSIDER', 4200, 1000),
  ('package', 'PAID', 'SEVAI', 1600, 1000), ('package', 'PAID', 'NIRVAGA', 1600, 1000),
  ('package', 'MUHURTHAM', 'STUDENT', 800, 500), ('package', 'MUHURTHAM', 'OUTSIDER', 800, 500),
  ('package', 'MUHURTHAM', 'SEVAI', 800, 500), ('package', 'MUHURTHAM', 'NIRVAGA', 800, 500),
  ('module', 'guide', 'STUDENT', 800, 500), ('module', 'guide', 'OUTSIDER', 800, 500),
  ('module', 'guide', 'SEVAI', 800, 500), ('module', 'guide', 'NIRVAGA', 800, 500),
  ('package', 'JAMAKOL', 'STUDENT', 800, NULL), ('package', 'JAMAKOL', 'OUTSIDER', 800, NULL),
  ('package', 'JAMAKOL', 'SEVAI', 800, NULL), ('package', 'JAMAKOL', 'NIRVAGA', 800, NULL),
  ('package', 'MATCH', 'STUDENT', 1600, 1000), ('package', 'MATCH', 'OUTSIDER', 1600, 1000),
  ('package', 'MATCH', 'SEVAI', 1600, 1000), ('package', 'MATCH', 'NIRVAGA', 1600, 1000),
  ('package', 'BIRTH', 'STUDENT', 1000, 1000), ('package', 'BIRTH', 'OUTSIDER', 1000, 1000),
  ('package', 'BIRTH', 'SEVAI', 1000, 1000), ('package', 'BIRTH', 'NIRVAGA', 1000, 1000),
  ('package', 'BIRTHPANCH', 'STUDENT', 1500, 1000), ('package', 'BIRTHPANCH', 'OUTSIDER', 1500, 1000),
  ('package', 'BIRTHPANCH', 'SEVAI', 1500, 1000), ('package', 'BIRTHPANCH', 'NIRVAGA', 1500, 1000);
