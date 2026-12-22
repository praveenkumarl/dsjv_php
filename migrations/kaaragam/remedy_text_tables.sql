-- Text-maintenance tables for remedy cards that previously showed images only.

CREATE TABLE IF NOT EXISTS avayogi_remedy (
    id TINYINT UNSIGNED NOT NULL,
    yoga_name_ta VARCHAR(48) DEFAULT NULL,
    yoga_name_en VARCHAR(48) DEFAULT NULL,
    temple_ta VARCHAR(200) DEFAULT NULL,
    temple_en VARCHAR(200) DEFAULT NULL,
    remedy_ta TEXT DEFAULT NULL,
    remedy_en TEXT DEFAULT NULL,
    map_link VARCHAR(500) DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS karana_remedy (
    id TINYINT UNSIGNED NOT NULL,
    name_ta VARCHAR(40) NOT NULL,
    name_en VARCHAR(40) DEFAULT NULL,
    temple_ta VARCHAR(200) DEFAULT NULL,
    temple_en VARCHAR(200) DEFAULT NULL,
    remedy_ta TEXT DEFAULT NULL,
    remedy_en TEXT DEFAULT NULL,
    map_link VARCHAR(500) DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_karana_name (name_ta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mudakku_remedy (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subject_ta VARCHAR(40) NOT NULL,
    subject_en VARCHAR(40) DEFAULT NULL,
    house_no TINYINT UNSIGNED NOT NULL,
    temple_ta VARCHAR(200) DEFAULT NULL,
    temple_en VARCHAR(200) DEFAULT NULL,
    remedy_ta TEXT DEFAULT NULL,
    remedy_en TEXT DEFAULT NULL,
    map_link VARCHAR(500) DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_mudakku_subject_house (subject_ta, house_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO avayogi_remedy
    (id, yoga_name_ta, temple_ta, remedy_ta, map_link, image_path)
SELECT
    y.id,
    y.yogam,
    y.temple,
    y.remedy,
    y.google_map,
    CONCAT('images/avayogi_parigaaram/', y.id, '.png')
FROM yogi y
ORDER BY y.id
ON DUPLICATE KEY UPDATE
    yoga_name_ta = VALUES(yoga_name_ta),
    temple_ta = VALUES(temple_ta),
    remedy_ta = VALUES(remedy_ta),
    map_link = VALUES(map_link),
    image_path = VALUES(image_path);

INSERT INTO karana_remedy (id, name_ta, name_en, image_path) VALUES
    (1, 'கிம்ஸ்துக்கினம்', 'Kimstughna', 'images/karanam_gods/கிம்ஸ்துக்கினம்.jpg'),
    (2, 'பவ', 'Bava', 'images/karanam_gods/பவ.jpg'),
    (3, 'பாலவ', 'Balava', 'images/karanam_gods/பாலவ.jpg'),
    (4, 'கௌலவ', 'Kaulava', 'images/karanam_gods/கௌலவ.jpg'),
    (5, 'தைதுலை', 'Taitila', 'images/karanam_gods/தைதுலை.jpg'),
    (6, 'கரசை', 'Garaja', 'images/karanam_gods/கரசை.jpg'),
    (7, 'வணிசை', 'Vanija', 'images/karanam_gods/வணிசை.jpg'),
    (8, 'விஷ்டி', 'Vishti', 'images/karanam_gods/விஷ்டி.jpg'),
    (9, 'சகுனி', 'Shakuni', 'images/karanam_gods/சகுனி.jpg'),
    (10, 'சதுஷ்பாத', 'Chatushpada', 'images/karanam_gods/சதுஷ்பாத.jpg'),
    (11, 'நாகவ', 'Naga', 'images/karanam_gods/நாகவ.jpg'),
    (12, 'பத்தரை', NULL, 'images/karanam_gods/பத்தரை.jpg')
ON DUPLICATE KEY UPDATE
    name_en = VALUES(name_en),
    image_path = VALUES(image_path);
