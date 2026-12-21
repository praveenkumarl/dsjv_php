-- jamakol.bhava definition

CREATE TABLE `bhava` (
  `id` tinyint(3) unsigned NOT NULL,
  `name_ta` varchar(60) NOT NULL,
  `significations_ta` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_category definition

CREATE TABLE `bhava_category` (
  `id` smallint(5) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name_ta` varchar(80) NOT NULL,
  `name_en` varchar(80) DEFAULT NULL,
  `group_ta` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha definition

CREATE TABLE `graha` (
  `id` tinyint(3) unsigned NOT NULL,
  `name_en` varchar(20) NOT NULL,
  `name_ta` varchar(40) NOT NULL,
  `name_sa` varchar(60) DEFAULT NULL,
  `nature_ta` varchar(80) DEFAULT NULL COMMENT 'சுப / பாப தன்மை',
  `gender_ta` varchar(30) DEFAULT NULL,
  `tattva_ta` varchar(30) DEFAULT NULL,
  `direction_ta` varchar(40) DEFAULT NULL,
  `day_ta` varchar(40) DEFAULT NULL,
  `dasa_years` tinyint(3) unsigned DEFAULT NULL COMMENT 'விம்சோத்தரி தசை ஆண்டுகள்',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra_karaka_category definition

CREATE TABLE `nakshatra_karaka_category` (
  `id` tinyint(3) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name_ta` varchar(60) NOT NULL,
  `name_en` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi_karaka_category definition

CREATE TABLE `rasi_karaka_category` (
  `id` smallint(5) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name_ta` varchar(80) NOT NULL,
  `name_en` varchar(80) DEFAULT NULL,
  `group_ta` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_detail definition

CREATE TABLE `bhava_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bhava_id` tinyint(3) unsigned NOT NULL,
  `category_id` smallint(5) unsigned NOT NULL,
  `item_ta` varchar(200) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bhava_cat` (`bhava_id`,`category_id`),
  KEY `idx_item` (`item_ta`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `bhava_detail_ibfk_1` FOREIGN KEY (`bhava_id`) REFERENCES `bhava` (`id`),
  CONSTRAINT `bhava_detail_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `bhava_category` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=504 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_karaka definition

CREATE TABLE `bhava_karaka` (
  `bhava_id` tinyint(3) unsigned NOT NULL,
  `graha_id` tinyint(3) unsigned NOT NULL,
  `role_ta` varchar(40) DEFAULT NULL,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`bhava_id`,`graha_id`),
  KEY `graha_id` (`graha_id`),
  CONSTRAINT `bhava_karaka_ibfk_1` FOREIGN KEY (`bhava_id`) REFERENCES `bhava` (`id`),
  CONSTRAINT `bhava_karaka_ibfk_2` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_relative_map definition

CREATE TABLE `bhava_relative_map` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `relative_ta` varchar(60) NOT NULL,
  `bhava_id` tinyint(3) unsigned NOT NULL COMMENT 'லக்னத்திலிருந்து இவ்வுறவைப் பார்க்கும் பாவம்',
  `derivation_ta` varchar(80) DEFAULT NULL COMMENT 'பாவாத் பாவம் வழி / குறிப்பு',
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rel` (`relative_ta`),
  KEY `bhava_id` (`bhava_id`),
  CONSTRAINT `bhava_relative_map_ibfk_1` FOREIGN KEY (`bhava_id`) REFERENCES `bhava` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_topic_map definition

CREATE TABLE `bhava_topic_map` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `topic_ta` varchar(80) NOT NULL COMMENT 'வாழ்க்கை விஷயம்',
  `bhava_id` tinyint(3) unsigned NOT NULL,
  `role_ta` varchar(20) NOT NULL COMMENT 'முதன்மை / துணை',
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_topic` (`topic_ta`),
  KEY `bhava_id` (`bhava_id`),
  CONSTRAINT `bhava_topic_map_ibfk_1` FOREIGN KEY (`bhava_id`) REFERENCES `bhava` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=96 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha_dignity definition

CREATE TABLE `graha_dignity` (
  `graha_id` tinyint(3) unsigned NOT NULL,
  `aatchi_ta` varchar(60) DEFAULT NULL,
  `moolathrikona_ta` varchar(60) DEFAULT NULL,
  `ucham_ta` varchar(80) DEFAULT NULL,
  `neecham_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`graha_id`),
  CONSTRAINT `graha_dignity_ibfk_1` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha_relation definition

CREATE TABLE `graha_relation` (
  `graha_id` tinyint(3) unsigned NOT NULL,
  `other_graha_id` tinyint(3) unsigned NOT NULL,
  `relation_ta` varchar(10) NOT NULL COMMENT 'நட்பு / பகை / சமம்',
  PRIMARY KEY (`graha_id`,`other_graha_id`),
  KEY `other_graha_id` (`other_graha_id`),
  CONSTRAINT `graha_relation_ibfk_1` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`),
  CONSTRAINT `graha_relation_ibfk_2` FOREIGN KEY (`other_graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha_relation_source definition

CREATE TABLE `graha_relation_source` (
  `graha_id` tinyint(3) unsigned NOT NULL,
  `other_graha_id` tinyint(3) unsigned NOT NULL,
  `relation_ta` varchar(10) NOT NULL,
  `source_ta` varchar(80) NOT NULL,
  PRIMARY KEY (`graha_id`,`other_graha_id`,`source_ta`),
  KEY `other_graha_id` (`other_graha_id`),
  CONSTRAINT `graha_relation_source_ibfk_1` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`),
  CONSTRAINT `graha_relation_source_ibfk_2` FOREIGN KEY (`other_graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha_source_attr definition

CREATE TABLE `graha_source_attr` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `graha_id` tinyint(3) unsigned NOT NULL,
  `attr_code` varchar(30) NOT NULL,
  `attr_ta` varchar(80) NOT NULL,
  `value_ta` varchar(300) NOT NULL,
  `source_ta` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attr` (`graha_id`,`attr_code`),
  CONSTRAINT `graha_source_attr_ibfk_1` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=107 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra definition

CREATE TABLE `nakshatra` (
  `id` tinyint(3) unsigned NOT NULL,
  `name_ta` varchar(30) NOT NULL,
  `name_en` varchar(30) DEFAULT NULL,
  `lord_id` tinyint(3) unsigned NOT NULL,
  `rasi_ta` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lord_id` (`lord_id`),
  CONSTRAINT `nakshatra_ibfk_1` FOREIGN KEY (`lord_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra_attr definition

CREATE TABLE `nakshatra_attr` (
  `nakshatra_id` tinyint(3) unsigned NOT NULL,
  `attr_code` varchar(20) NOT NULL,
  `attr_ta` varchar(40) NOT NULL,
  `value_ta` varchar(80) NOT NULL,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`nakshatra_id`,`attr_code`),
  CONSTRAINT `nakshatra_attr_ibfk_1` FOREIGN KEY (`nakshatra_id`) REFERENCES `nakshatra` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra_global_karaka definition

CREATE TABLE `nakshatra_global_karaka` (
  `nakshatra_id` tinyint(3) unsigned NOT NULL,
  `item_ta` varchar(120) NOT NULL,
  `item_en` varchar(120) DEFAULT NULL,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`nakshatra_id`),
  CONSTRAINT `nakshatra_global_karaka_ibfk_1` FOREIGN KEY (`nakshatra_id`) REFERENCES `nakshatra` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra_karaka_detail definition

CREATE TABLE `nakshatra_karaka_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nakshatra_id` tinyint(3) unsigned NOT NULL,
  `category_id` tinyint(3) unsigned NOT NULL,
  `item_ta` varchar(200) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nak` (`nakshatra_id`),
  KEY `idx_cat` (`category_id`),
  CONSTRAINT `nakshatra_karaka_detail_ibfk_1` FOREIGN KEY (`nakshatra_id`) REFERENCES `nakshatra` (`id`),
  CONSTRAINT `nakshatra_karaka_detail_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `nakshatra_karaka_category` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2876 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.nakshatra_theme definition

CREATE TABLE `nakshatra_theme` (
  `nakshatra_id` tinyint(3) unsigned NOT NULL,
  `theme_ta` varchar(300) DEFAULT NULL,
  `theme_en` varchar(300) DEFAULT NULL,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`nakshatra_id`),
  CONSTRAINT `nakshatra_theme_ibfk_1` FOREIGN KEY (`nakshatra_id`) REFERENCES `nakshatra` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi definition

CREATE TABLE `rasi` (
  `id` tinyint(3) unsigned NOT NULL,
  `name_ta` varchar(30) NOT NULL,
  `name_en` varchar(30) DEFAULT NULL,
  `lord_id` tinyint(3) unsigned NOT NULL,
  `tattva_ta` varchar(20) DEFAULT NULL,
  `modality_ta` varchar(20) DEFAULT NULL COMMENT 'சரம் / ஸ்திரம் / உபயம்',
  `gender_ta` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lord_id` (`lord_id`),
  CONSTRAINT `rasi_ibfk_1` FOREIGN KEY (`lord_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi_attribute definition

CREATE TABLE `rasi_attribute` (
  `rasi_id` tinyint(3) unsigned NOT NULL,
  `symbol_ta` varchar(80) DEFAULT NULL COMMENT 'ராசி சின்னம் / உருவம்',
  `direction_ta` varchar(20) DEFAULT NULL COMMENT 'திசை',
  `varna_ta` varchar(20) DEFAULT NULL COMMENT 'வர்ணம்',
  `pada_ta` varchar(80) DEFAULT NULL COMMENT 'கால் வகை (நாற்கால் / இருகால் / பல கால் / கால்களற்றது)',
  `udaya_ta` varchar(20) DEFAULT NULL COMMENT 'சீர்ஷோதயம் / பிருஷ்டோதயம் / உபயோதயம்',
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`rasi_id`),
  CONSTRAINT `rasi_attribute_ibfk_1` FOREIGN KEY (`rasi_id`) REFERENCES `rasi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi_graha_status definition

CREATE TABLE `rasi_graha_status` (
  `rasi_id` tinyint(3) unsigned NOT NULL,
  `graha_id` tinyint(3) unsigned NOT NULL,
  `status_ta` varchar(20) NOT NULL COMMENT 'ஆட்சி / மூலத்திரிகோணம் / உச்சம் / நீசம்',
  PRIMARY KEY (`rasi_id`,`graha_id`,`status_ta`),
  KEY `graha_id` (`graha_id`),
  CONSTRAINT `rasi_graha_status_ibfk_1` FOREIGN KEY (`rasi_id`) REFERENCES `rasi` (`id`),
  CONSTRAINT `rasi_graha_status_ibfk_2` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi_karaka_detail definition

CREATE TABLE `rasi_karaka_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rasi_id` tinyint(3) unsigned NOT NULL,
  `category_id` smallint(5) unsigned NOT NULL,
  `item_ta` varchar(200) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rasi_cat` (`rasi_id`,`category_id`),
  KEY `idx_item` (`item_ta`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `rasi_karaka_detail_ibfk_1` FOREIGN KEY (`rasi_id`) REFERENCES `rasi` (`id`),
  CONSTRAINT `rasi_karaka_detail_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `rasi_karaka_category` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=578 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.rasi_nakshatra_pada definition

CREATE TABLE `rasi_nakshatra_pada` (
  `rasi_id` tinyint(3) unsigned NOT NULL,
  `nakshatra_id` tinyint(3) unsigned NOT NULL,
  `pada_from` tinyint(3) unsigned NOT NULL,
  `pada_to` tinyint(3) unsigned NOT NULL,
  PRIMARY KEY (`rasi_id`,`nakshatra_id`),
  KEY `nakshatra_id` (`nakshatra_id`),
  CONSTRAINT `rasi_nakshatra_pada_ibfk_1` FOREIGN KEY (`rasi_id`) REFERENCES `rasi` (`id`),
  CONSTRAINT `rasi_nakshatra_pada_ibfk_2` FOREIGN KEY (`nakshatra_id`) REFERENCES `nakshatra` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.bhava_attribute definition

CREATE TABLE `bhava_attribute` (
  `bhava_id` tinyint(3) unsigned NOT NULL,
  `names_ta` varchar(120) DEFAULT NULL COMMENT 'பாவத்தின் பிற பெயர்கள்',
  `purushartha_ta` varchar(10) DEFAULT NULL COMMENT 'தர்மம் / அர்த்தம் / காமம் / மோட்சம்',
  `is_kendra` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'கேந்திரம் 1,4,7,10',
  `is_trikona` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'திரிகோணம் 1,5,9',
  `is_panaphara` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'பணபரம் 2,5,8,11',
  `is_apoklima` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'ஆபோக்லிமம் 3,6,9,12',
  `is_upachaya` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'உபசயம் 3,6,10,11',
  `is_dusthana` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'துஸ்தானம் / த்ரிக 6,8,12',
  `is_maraka` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'மாரக ஸ்தானம் 2,7',
  `natural_rasi_id` tinyint(3) unsigned NOT NULL COMMENT 'காலபுருஷ ராசி (பாவ எண் = ராசி எண்)',
  `digbala_direction_ta` varchar(10) DEFAULT NULL COMMENT 'திக்பல திசை (கேந்திரங்கள் மட்டும்)',
  `digbala_graha_ta` varchar(40) DEFAULT NULL COMMENT 'இங்கு திக்பலம் பெறும் கிரகங்கள்',
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`bhava_id`),
  KEY `natural_rasi_id` (`natural_rasi_id`),
  CONSTRAINT `bhava_attribute_ibfk_1` FOREIGN KEY (`bhava_id`) REFERENCES `bhava` (`id`),
  CONSTRAINT `bhava_attribute_ibfk_2` FOREIGN KEY (`natural_rasi_id`) REFERENCES `rasi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- jamakol.graha_karaka_detail definition

CREATE TABLE `graha_karaka_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `graha_id` tinyint(3) unsigned NOT NULL,
  `category_id` smallint(5) unsigned NOT NULL,
  `item_ta` varchar(200) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `source_ta` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_graha_cat` (`graha_id`,`category_id`),
  KEY `idx_item` (`item_ta`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `graha_karaka_detail_ibfk_1` FOREIGN KEY (`graha_id`) REFERENCES `graha` (`id`),
  CONSTRAINT `graha_karaka_detail_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `karaka_category` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1992 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;