-- =====================================================================
-- Thirukanitha (Drik) Transit Data: Jupiter (Guru), Saturn (Sani),
-- Rahu, Ketu   |  Range: 1 Jan 2025 - 31 Dec 2050  |  Dialect: PostgreSQL
-- Zodiac: Sidereal (Lahiri ayanamsa). Rahu/Ketu: MEAN node (as in Thirukanitha).
-- Times: IST (+05:30). Computed with Swiss Ephemeris (Moshier), spot-checked
-- against published Thirukanitha/Drik dates for 2025-2028.
--
-- Tables
--   planets          : 4 planets + Tamil names
--   rasis            : 12 rasis (English / Sanskrit / Tamil)
--   transit_periods  : which rasi a planet occupies, from-to  (gochara lookup)
--   transit_events   : dated alerts (sign change, vakra, nivarthi, nakshatra)
--   gochara_effects  : result of planet in house 1-12 from natal Moon
-- Views
--   v_current_transits, v_upcoming_alerts, v_rasi_transit_impact
--
-- NOTE: Ingress times match panchangs within minutes. Vakra/nivarthi
-- stations can differ by up to a day between panchangs (definition of
-- station). Verify near-term alerts against your chosen panchang.
-- =====================================================================

BEGIN;

DROP VIEW  IF EXISTS v_rasi_transit_impact;
DROP VIEW  IF EXISTS v_upcoming_alerts;
DROP VIEW  IF EXISTS v_current_transits;
DROP TABLE IF EXISTS gochara_effects;
DROP TABLE IF EXISTS transit_events;
DROP TABLE IF EXISTS transit_periods;
DROP TABLE IF EXISTS rasis;
DROP TABLE IF EXISTS planets;

-- ---------------------------------------------------------------------
-- Master tables
-- ---------------------------------------------------------------------
CREATE TABLE planets (
    code            VARCHAR(3)  PRIMARY KEY,
    name_en         VARCHAR(30) NOT NULL,
    name_ta         VARCHAR(40) NOT NULL,
    transit_name_en VARCHAR(40) NOT NULL,
    transit_name_ta VARCHAR(60) NOT NULL
);

CREATE TABLE rasis (
    rasi_no   SMALLINT    PRIMARY KEY CHECK (rasi_no BETWEEN 1 AND 12),
    name_en   VARCHAR(20) NOT NULL,   -- Western
    name_sa   VARCHAR(20) NOT NULL,   -- Sanskrit
    name_ta   VARCHAR(20) NOT NULL    -- Tamil
);

CREATE TABLE transit_periods (
    id          SERIAL PRIMARY KEY,
    planet_code VARCHAR(3)  NOT NULL REFERENCES planets(code),
    rasi_no     SMALLINT    NOT NULL REFERENCES rasis(rasi_no),
    start_at    TIMESTAMPTZ NOT NULL,
    end_at      TIMESTAMPTZ,                       -- NULL = not loaded yet
    calc_system VARCHAR(20) NOT NULL DEFAULT 'THIRUKANITHA',
    note        TEXT
);
CREATE INDEX ix_tp_planet_time ON transit_periods (planet_code, start_at, end_at);

CREATE TABLE transit_events (
    id              SERIAL PRIMARY KEY,
    planet_code     VARCHAR(3)  NOT NULL REFERENCES planets(code),
    event_type      VARCHAR(20) NOT NULL
                    CHECK (event_type IN ('SIGN_CHANGE','RETROGRADE_START','DIRECT_START','NAKSHATRA_CHANGE')),
    from_rasi_no    SMALLINT REFERENCES rasis(rasi_no),
    to_rasi_no      SMALLINT REFERENCES rasis(rasi_no),
    from_nakshatra  VARCHAR(30),
    to_nakshatra    VARCHAR(30),
    motion          VARCHAR(10) NOT NULL DEFAULT 'DIRECT' CHECK (motion IN ('DIRECT','RETROGRADE')),
    event_at        TIMESTAMPTZ NOT NULL,
    time_precision  VARCHAR(6)  NOT NULL DEFAULT 'MINUTE' CHECK (time_precision IN ('MINUTE','DAY')),
    title_en        VARCHAR(150) NOT NULL,
    title_ta        VARCHAR(200),
    description_en  TEXT,
    severity        VARCHAR(6)  NOT NULL DEFAULT 'MEDIUM' CHECK (severity IN ('HIGH','MEDIUM','LOW')),
    is_major        BOOLEAN     NOT NULL DEFAULT FALSE,
    alert_lead_days SMALLINT    NOT NULL DEFAULT 7,   -- notify this many days before
    calc_system     VARCHAR(20) NOT NULL DEFAULT 'THIRUKANITHA'
);
CREATE INDEX ix_te_time   ON transit_events (event_at);
CREATE INDEX ix_te_planet ON transit_events (planet_code, event_at);
CREATE INDEX ix_te_search ON transit_events
    USING GIN (to_tsvector('simple', coalesce(title_en,'') || ' ' || coalesce(title_ta,'') || ' ' || coalesce(description_en,'')));

CREATE TABLE gochara_effects (
    planet_code    VARCHAR(3) NOT NULL REFERENCES planets(code),
    house_no       SMALLINT   NOT NULL CHECK (house_no BETWEEN 1 AND 12),  -- from natal Moon rasi
    nature         VARCHAR(10) NOT NULL CHECK (nature IN ('GOOD','MIXED','ADVERSE')),
    phase_name_en  VARCHAR(60),
    phase_name_ta  VARCHAR(80),
    summary_en     TEXT NOT NULL,
    PRIMARY KEY (planet_code, house_no)
);

-- ---------------------------------------------------------------------
-- Seed: planets & rasis
-- ---------------------------------------------------------------------
INSERT INTO planets VALUES
 ('JUP','Jupiter','குரு','Guru Peyarchi','குரு பெயர்ச்சி'),
 ('SAT','Saturn','சனி','Sani Peyarchi','சனிப் பெயர்ச்சி'),
 ('RAH','Rahu','ராகு','Rahu-Ketu Peyarchi','ராகு-கேது பெயர்ச்சி'),
 ('KET','Ketu','கேது','Rahu-Ketu Peyarchi','ராகு-கேது பெயர்ச்சி');

INSERT INTO rasis VALUES
 (1,'Aries','Mesha','மேஷம்'),
 (2,'Taurus','Rishabha','ரிஷபம்'),
 (3,'Gemini','Mithuna','மிதுனம்'),
 (4,'Cancer','Kataka','கடகம்'),
 (5,'Leo','Simha','சிம்மம்'),
 (6,'Virgo','Kanya','கன்னி'),
 (7,'Libra','Thula','துலாம்'),
 (8,'Scorpio','Vrischika','விருச்சிகம்'),
 (9,'Sagittarius','Dhanus','தனுசு'),
 (10,'Capricorn','Makara','மகரம்'),
 (11,'Aquarius','Kumbha','கும்பம்'),
 (12,'Pisces','Meena','மீனம்');

-- ---------------------------------------------------------------------
-- Seed: transit_periods (2025-2050)
-- ---------------------------------------------------------------------
INSERT INTO transit_periods (planet_code, rasi_no, start_at, end_at, note) VALUES
('JUP',2,'2025-01-01 00:00:00+05:30','2025-05-14 22:36:21+05:30','Range start'),
('JUP',3,'2025-05-14 22:36:21+05:30','2025-10-18 19:47:52+05:30',NULL),
('JUP',4,'2025-10-18 19:47:52+05:30','2025-12-05 17:25:51+05:30',NULL),
('JUP',3,'2025-12-05 17:25:51+05:30','2026-06-02 01:50:01+05:30',NULL),
('JUP',4,'2026-06-02 01:50:01+05:30','2026-10-31 12:02:10+05:30',NULL),
('JUP',5,'2026-10-31 12:02:10+05:30','2027-01-25 01:31:43+05:30',NULL),
('JUP',4,'2027-01-25 01:31:43+05:30','2027-06-26 05:18:57+05:30',NULL),
('JUP',5,'2027-06-26 05:18:57+05:30','2027-11-26 18:45:04+05:30',NULL),
('JUP',6,'2027-11-26 18:45:04+05:30','2028-02-28 19:17:21+05:30',NULL),
('JUP',5,'2028-02-28 19:17:21+05:30','2028-07-24 15:36:53+05:30',NULL),
('JUP',6,'2028-07-24 15:36:53+05:30','2028-12-26 13:39:36+05:30',NULL),
('JUP',7,'2028-12-26 13:39:36+05:30','2029-03-29 14:32:16+05:30',NULL),
('JUP',6,'2029-03-29 14:32:16+05:30','2029-08-25 01:01:24+05:30',NULL),
('JUP',7,'2029-08-25 01:01:24+05:30','2030-01-25 01:54:29+05:30',NULL),
('JUP',8,'2030-01-25 01:54:29+05:30','2030-05-01 14:17:21+05:30',NULL),
('JUP',7,'2030-05-01 14:17:21+05:30','2030-09-23 02:25:40+05:30',NULL),
('JUP',8,'2030-09-23 02:25:40+05:30','2031-02-17 15:07:20+05:30',NULL),
('JUP',9,'2031-02-17 15:07:20+05:30','2031-06-14 03:27:15+05:30',NULL),
('JUP',8,'2031-06-14 03:27:15+05:30','2031-10-15 16:08:55+05:30',NULL),
('JUP',9,'2031-10-15 16:08:55+05:30','2032-03-05 14:13:04+05:30',NULL),
('JUP',10,'2032-03-05 14:13:04+05:30','2032-08-12 19:34:15+05:30',NULL),
('JUP',9,'2032-08-12 19:34:15+05:30','2032-10-23 21:20:55+05:30',NULL),
('JUP',10,'2032-10-23 21:20:55+05:30','2033-03-18 02:38:46+05:30',NULL),
('JUP',11,'2033-03-18 02:38:46+05:30','2034-03-28 05:51:33+05:30',NULL),
('JUP',12,'2034-03-28 05:51:33+05:30','2035-04-06 11:59:44+05:30',NULL),
('JUP',1,'2035-04-06 11:59:44+05:30','2036-04-15 03:57:03+05:30',NULL),
('JUP',2,'2036-04-15 03:57:03+05:30','2036-09-09 23:53:57+05:30',NULL),
('JUP',3,'2036-09-09 23:53:57+05:30','2036-11-17 05:53:09+05:30',NULL),
('JUP',2,'2036-11-17 05:53:09+05:30','2037-04-26 15:13:53+05:30',NULL),
('JUP',3,'2037-04-26 15:13:53+05:30','2037-09-16 14:33:56+05:30',NULL),
('JUP',4,'2037-09-16 14:33:56+05:30','2038-01-17 18:05:38+05:30',NULL),
('JUP',3,'2038-01-17 18:05:38+05:30','2038-05-11 19:51:50+05:30',NULL),
('JUP',4,'2038-05-11 19:51:50+05:30','2038-10-07 13:20:09+05:30',NULL),
('JUP',5,'2038-10-07 13:20:09+05:30','2039-03-03 18:41:23+05:30',NULL),
('JUP',4,'2039-03-03 18:41:23+05:30','2039-06-02 06:07:02+05:30',NULL),
('JUP',5,'2039-06-02 06:07:02+05:30','2039-11-04 06:50:25+05:30',NULL),
('JUP',6,'2039-11-04 06:50:25+05:30','2040-04-06 09:48:33+05:30',NULL),
('JUP',5,'2040-04-06 09:48:33+05:30','2040-06-29 17:47:48+05:30',NULL),
('JUP',6,'2040-06-29 17:47:48+05:30','2040-12-03 21:13:58+05:30',NULL),
('JUP',7,'2040-12-03 21:13:58+05:30','2041-05-06 18:04:31+05:30',NULL),
('JUP',6,'2041-05-06 18:04:31+05:30','2041-07-31 05:43:00+05:30',NULL),
('JUP',7,'2041-07-31 05:43:00+05:30','2042-01-02 12:31:41+05:30',NULL),
('JUP',8,'2042-01-02 12:31:41+05:30','2042-06-10 04:44:07+05:30',NULL),
('JUP',7,'2042-06-10 04:44:07+05:30','2042-08-28 03:53:23+05:30',NULL),
('JUP',8,'2042-08-28 03:53:23+05:30','2043-01-27 20:31:08+05:30',NULL),
('JUP',9,'2043-01-27 20:31:08+05:30','2043-07-30 10:37:28+05:30',NULL),
('JUP',8,'2043-07-30 10:37:28+05:30','2043-09-11 13:43:27+05:30',NULL),
('JUP',9,'2043-09-11 13:43:27+05:30','2044-02-16 10:59:18+05:30',NULL),
('JUP',10,'2044-02-16 10:59:18+05:30','2045-03-02 00:50:09+05:30',NULL),
('JUP',11,'2045-03-02 00:50:09+05:30','2046-03-13 02:02:00+05:30',NULL),
('JUP',12,'2046-03-13 02:02:00+05:30','2047-03-21 22:21:21+05:30',NULL),
('JUP',1,'2047-03-21 22:21:21+05:30','2047-08-18 21:50:50+05:30',NULL),
('JUP',2,'2047-08-18 21:50:50+05:30','2047-10-11 07:19:07+05:30',NULL),
('JUP',1,'2047-10-11 07:19:07+05:30','2048-03-28 10:10:57+05:30',NULL),
('JUP',2,'2048-03-28 10:10:57+05:30','2048-08-13 02:30:16+05:30',NULL),
('JUP',3,'2048-08-13 02:30:16+05:30','2048-12-27 22:29:30+05:30',NULL),
('JUP',2,'2048-12-27 22:29:30+05:30','2049-04-03 13:41:30+05:30',NULL),
('JUP',3,'2049-04-03 13:41:30+05:30','2049-08-27 12:58:53+05:30',NULL),
('JUP',4,'2049-08-27 12:58:53+05:30','2050-03-08 01:39:21+05:30',NULL),
('JUP',3,'2050-03-08 01:39:21+05:30','2050-04-02 05:00:25+05:30',NULL),
('JUP',4,'2050-04-02 05:00:25+05:30','2050-09-19 10:39:55+05:30',NULL),
('JUP',5,'2050-09-19 10:39:55+05:30',NULL,'Continues beyond loaded range (ends after 2050)'),
('SAT',11,'2025-01-01 00:00:00+05:30','2025-03-29 21:44:40+05:30','Range start'),
('SAT',12,'2025-03-29 21:44:40+05:30','2027-06-03 05:28:14+05:30',NULL),
('SAT',1,'2027-06-03 05:28:14+05:30','2027-10-20 07:12:13+05:30',NULL),
('SAT',12,'2027-10-20 07:12:13+05:30','2028-02-23 19:24:14+05:30',NULL),
('SAT',1,'2028-02-23 19:24:14+05:30','2029-08-08 12:34:08+05:30',NULL),
('SAT',2,'2029-08-08 12:34:08+05:30','2029-10-05 16:50:44+05:30',NULL),
('SAT',1,'2029-10-05 16:50:44+05:30','2030-04-17 09:08:37+05:30',NULL),
('SAT',2,'2030-04-17 09:08:37+05:30','2032-05-31 03:01:08+05:30',NULL),
('SAT',3,'2032-05-31 03:01:08+05:30','2034-07-13 04:23:45+05:30',NULL),
('SAT',4,'2034-07-13 04:23:45+05:30','2036-08-27 20:36:44+05:30',NULL),
('SAT',5,'2036-08-27 20:36:44+05:30','2038-10-22 16:56:48+05:30',NULL),
('SAT',6,'2038-10-22 16:56:48+05:30','2039-04-05 21:03:15+05:30',NULL),
('SAT',5,'2039-04-05 21:03:15+05:30','2039-07-13 02:00:21+05:30',NULL),
('SAT',6,'2039-07-13 02:00:21+05:30','2041-01-28 03:12:06+05:30',NULL),
('SAT',7,'2041-01-28 03:12:06+05:30','2041-02-06 14:52:24+05:30',NULL),
('SAT',6,'2041-02-06 14:52:24+05:30','2041-09-26 06:22:11+05:30',NULL),
('SAT',7,'2041-09-26 06:22:11+05:30','2043-12-11 23:24:43+05:30',NULL),
('SAT',8,'2043-12-11 23:24:43+05:30','2044-06-23 07:42:44+05:30',NULL),
('SAT',7,'2044-06-23 07:42:44+05:30','2044-08-30 07:00:03+05:30',NULL),
('SAT',8,'2044-08-30 07:00:03+05:30','2046-12-08 00:15:11+05:30',NULL),
('SAT',9,'2046-12-08 00:15:11+05:30','2049-03-06 16:35:04+05:30',NULL),
('SAT',10,'2049-03-06 16:35:04+05:30','2049-07-10 01:23:00+05:30',NULL),
('SAT',9,'2049-07-10 01:23:00+05:30','2049-12-04 07:47:33+05:30',NULL),
('SAT',10,'2049-12-04 07:47:33+05:30',NULL,'Continues beyond loaded range (ends after 2050)'),
('RAH',12,'2025-01-01 00:00:00+05:30','2025-05-18 19:34:33+05:30','Range start'),
('RAH',11,'2025-05-18 19:34:33+05:30','2026-12-05 22:32:10+05:30',NULL),
('RAH',10,'2026-12-05 22:32:10+05:30','2028-06-24 01:29:48+05:30',NULL),
('RAH',9,'2028-06-24 01:29:48+05:30','2030-01-11 04:27:27+05:30',NULL),
('RAH',8,'2030-01-11 04:27:27+05:30','2031-07-31 07:25:07+05:30',NULL),
('RAH',7,'2031-07-31 07:25:07+05:30','2033-02-16 10:22:49+05:30',NULL),
('RAH',6,'2033-02-16 10:22:49+05:30','2034-09-05 13:20:32+05:30',NULL),
('RAH',5,'2034-09-05 13:20:32+05:30','2036-03-24 16:18:16+05:30',NULL),
('RAH',4,'2036-03-24 16:18:16+05:30','2037-10-11 19:16:02+05:30',NULL),
('RAH',3,'2037-10-11 19:16:02+05:30','2039-04-30 22:13:50+05:30',NULL),
('RAH',2,'2039-04-30 22:13:50+05:30','2040-11-17 01:11:38+05:30',NULL),
('RAH',1,'2040-11-17 01:11:38+05:30','2042-06-06 04:09:28+05:30',NULL),
('RAH',12,'2042-06-06 04:09:28+05:30','2043-12-24 07:07:20+05:30',NULL),
('RAH',11,'2043-12-24 07:07:20+05:30','2045-07-12 10:05:12+05:30',NULL),
('RAH',10,'2045-07-12 10:05:12+05:30','2047-01-29 13:03:07+05:30',NULL),
('RAH',9,'2047-01-29 13:03:07+05:30','2048-08-17 16:01:02+05:30',NULL),
('RAH',8,'2048-08-17 16:01:02+05:30','2050-03-06 18:58:59+05:30',NULL),
('RAH',7,'2050-03-06 18:58:59+05:30',NULL,'Continues beyond loaded range (ends after 2050)'),
('KET',6,'2025-01-01 00:00:00+05:30','2025-05-18 19:34:33+05:30','Range start'),
('KET',5,'2025-05-18 19:34:33+05:30','2026-12-05 22:32:10+05:30',NULL),
('KET',4,'2026-12-05 22:32:10+05:30','2028-06-24 01:29:48+05:30',NULL),
('KET',3,'2028-06-24 01:29:48+05:30','2030-01-11 04:27:27+05:30',NULL),
('KET',2,'2030-01-11 04:27:27+05:30','2031-07-31 07:25:07+05:30',NULL),
('KET',1,'2031-07-31 07:25:07+05:30','2033-02-16 10:22:49+05:30',NULL),
('KET',12,'2033-02-16 10:22:49+05:30','2034-09-05 13:20:32+05:30',NULL),
('KET',11,'2034-09-05 13:20:32+05:30','2036-03-24 16:18:16+05:30',NULL),
('KET',10,'2036-03-24 16:18:16+05:30','2037-10-11 19:16:02+05:30',NULL),
('KET',9,'2037-10-11 19:16:02+05:30','2039-04-30 22:13:50+05:30',NULL),
('KET',8,'2039-04-30 22:13:50+05:30','2040-11-17 01:11:38+05:30',NULL),
('KET',7,'2040-11-17 01:11:38+05:30','2042-06-06 04:09:28+05:30',NULL),
('KET',6,'2042-06-06 04:09:28+05:30','2043-12-24 07:07:20+05:30',NULL),
('KET',5,'2043-12-24 07:07:20+05:30','2045-07-12 10:05:12+05:30',NULL),
('KET',4,'2045-07-12 10:05:12+05:30','2047-01-29 13:03:07+05:30',NULL),
('KET',3,'2047-01-29 13:03:07+05:30','2048-08-17 16:01:02+05:30',NULL),
('KET',2,'2048-08-17 16:01:02+05:30','2050-03-06 18:58:59+05:30',NULL),
('KET',1,'2050-03-06 18:58:59+05:30',NULL,'Continues beyond loaded range (ends after 2050)');

-- ---------------------------------------------------------------------
-- Seed: transit_events (2025-2050)
-- ---------------------------------------------------------------------
INSERT INTO transit_events
 (planet_code, event_type, from_rasi_no, to_rasi_no, from_nakshatra, to_nakshatra, motion,
  event_at, time_precision, title_en, title_ta, description_en, severity, is_major, alert_lead_days)
VALUES
('JUP','DIRECT_START',2,2,NULL,NULL,'DIRECT','2025-02-04 15:24:14+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Rishabha','குரு வக்ர நிவர்த்தி (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',12,12,'Uttara Bhadrapada','Purva Bhadrapada','RETROGRADE','2025-03-16 21:54:49+05:30','MINUTE','Rahu enters Purva Bhadrapada nakshatra','ராகு பூரட்டாதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','SIGN_CHANGE',11,12,NULL,NULL,'DIRECT','2025-03-29 21:44:40+05:30','MINUTE','Sani Peyarchi: Saturn enters Meena (Pisces)','சனி பெயர்ச்சி: மீனம்','Moves from Kumbha to Meena.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2025-05-14 22:36:21+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mithuna (Gemini)','குரு பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2025-05-18 19:34:33+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kumbha, Ketu enters Simha','ராகு-கேது பெயர்ச்சி: ராகு கும்பம், கேது சிம்மம்','Rahu-Ketu axis shifts to Kumbha-Simha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',12,11,NULL,NULL,'RETROGRADE','2025-05-18 19:34:33+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kumbha, Ketu enters Simha','ராகு-கேது பெயர்ச்சி: ராகு கும்பம், கேது சிம்மம்','Rahu-Ketu axis shifts to Kumbha-Simha (mean node, Lahiri).','HIGH',TRUE,60),
('SAT','RETROGRADE_START',12,12,NULL,NULL,'RETROGRADE','2025-07-13 08:57:18+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Meena','சனி வக்ரம் (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2025-10-18 19:47:52+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',4,4,NULL,NULL,'RETROGRADE','2025-11-11 21:51:27+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kataka','குரு வக்ரம் (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',11,11,'Purva Bhadrapada','Shatabhisha','RETROGRADE','2025-11-23 12:33:45+05:30','MINUTE','Rahu enters Shatabhisha nakshatra','ராகு சதயம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',12,12,NULL,NULL,'DIRECT','2025-11-28 09:45:29+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Meena','சனி வக்ர நிவர்த்தி (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2025-12-05 17:25:51+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Mithuna (Gemini) while retrograde','குரு வக்ர கதியில் மிதுனம்','Retrograde re-entry from Kataka to Mithuna.','HIGH',TRUE,30),
('JUP','DIRECT_START',3,3,NULL,NULL,'DIRECT','2026-03-11 09:23:27+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Mithuna','குரு வக்ர நிவர்த்தி (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2026-06-02 01:50:01+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',12,12,NULL,NULL,'RETROGRADE','2026-07-27 00:27:51+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Meena','சனி வக்ரம் (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',11,11,'Shatabhisha','Dhanishta','RETROGRADE','2026-08-02 03:12:41+05:30','MINUTE','Rahu enters Dhanishta nakshatra','ராகு அவிட்டம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2026-10-31 12:02:10+05:30','MINUTE','Guru Peyarchi: Jupiter enters Simha (Leo)','குரு பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',5,4,NULL,NULL,'RETROGRADE','2026-12-05 22:32:10+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Makara, Ketu enters Kataka','ராகு-கேது பெயர்ச்சி: ராகு மகரம், கேது கடகம்','Rahu-Ketu axis shifts to Makara-Kataka (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',11,10,NULL,NULL,'RETROGRADE','2026-12-05 22:32:10+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Makara, Ketu enters Kataka','ராகு-கேது பெயர்ச்சி: ராகு மகரம், கேது கடகம்','Rahu-Ketu axis shifts to Makara-Kataka (mean node, Lahiri).','HIGH',TRUE,60),
('SAT','DIRECT_START',12,12,NULL,NULL,'DIRECT','2026-12-11 05:59:59+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Meena','சனி வக்ர நிவர்த்தி (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',5,5,NULL,NULL,'RETROGRADE','2026-12-13 06:00:53+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Simha','குரு வக்ரம் (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',5,4,NULL,NULL,'RETROGRADE','2027-01-25 01:31:43+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Kataka (Cancer) while retrograde','குரு வக்ர கதியில் கடகம்','Retrograde re-entry from Simha to Kataka.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',10,10,'Dhanishta','Shravana','RETROGRADE','2027-04-10 17:51:38+05:30','MINUTE','Rahu enters Shravana nakshatra','ராகு திருவோணம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','DIRECT_START',4,4,NULL,NULL,'DIRECT','2027-04-13 08:12:49+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kataka','குரு வக்ர நிவர்த்தி (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',12,1,NULL,NULL,'DIRECT','2027-06-03 05:28:14+05:30','MINUTE','Sani Peyarchi: Saturn enters Mesha (Aries)','சனி பெயர்ச்சி: மேஷம்','Moves from Meena to Mesha.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2027-06-26 05:18:57+05:30','MINUTE','Guru Peyarchi: Jupiter enters Simha (Leo)','குரு பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',1,1,NULL,NULL,'RETROGRADE','2027-08-09 22:54:28+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Mesha','சனி வக்ரம் (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('SAT','SIGN_CHANGE',1,12,NULL,NULL,'RETROGRADE','2027-10-20 07:12:13+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Meena (Pisces) while retrograde','சனி வக்ர கதியில் மீனம்','Retrograde re-entry from Mesha to Meena.','HIGH',TRUE,30),
('JUP','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2027-11-26 18:45:04+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kanya (Virgo)','குரு பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',10,10,'Shravana','Uttara Ashadha','RETROGRADE','2027-12-18 08:30:35+05:30','MINUTE','Rahu enters Uttara Ashadha nakshatra','ராகு உத்திராடம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',12,12,NULL,NULL,'DIRECT','2027-12-24 09:04:45+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Meena','சனி வக்ர நிவர்த்தி (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',6,6,NULL,NULL,'RETROGRADE','2028-01-12 13:47:40+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kanya','குரு வக்ரம் (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',12,1,NULL,NULL,'DIRECT','2028-02-23 19:24:14+05:30','MINUTE','Sani Peyarchi: Saturn enters Mesha (Aries)','சனி பெயர்ச்சி: மேஷம்','Moves from Meena to Mesha.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2028-02-28 19:17:21+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Simha (Leo) while retrograde','குரு வக்ர கதியில் சிம்மம்','Retrograde re-entry from Kanya to Simha.','HIGH',TRUE,30),
('JUP','DIRECT_START',5,5,NULL,NULL,'DIRECT','2028-05-14 01:57:11+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Simha','குரு வக்ர நிவர்த்தி (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2028-06-24 01:29:48+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Dhanus, Ketu enters Mithuna','ராகு-கேது பெயர்ச்சி: ராகு தனுசு, கேது மிதுனம்','Rahu-Ketu axis shifts to Dhanus-Mithuna (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',10,9,NULL,NULL,'RETROGRADE','2028-06-24 01:29:48+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Dhanus, Ketu enters Mithuna','ராகு-கேது பெயர்ச்சி: ராகு தனுசு, கேது மிதுனம்','Rahu-Ketu axis shifts to Dhanus-Mithuna (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2028-07-24 15:36:53+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kanya (Virgo)','குரு பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',1,1,NULL,NULL,'RETROGRADE','2028-08-23 03:44:34+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Mesha','சனி வக்ரம் (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',9,9,'Uttara Ashadha','Purva Ashadha','RETROGRADE','2028-08-25 23:09:32+05:30','MINUTE','Rahu enters Purva Ashadha nakshatra','ராகு பூராடம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2028-12-26 13:39:36+05:30','MINUTE','Guru Peyarchi: Jupiter enters Thula (Libra)','குரு பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,30),
('SAT','DIRECT_START',1,1,NULL,NULL,'DIRECT','2029-01-05 18:24:43+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Mesha','சனி வக்ர நிவர்த்தி (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',7,7,NULL,NULL,'RETROGRADE','2029-02-10 18:11:56+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Thula','குரு வக்ரம் (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',7,6,NULL,NULL,'RETROGRADE','2029-03-29 14:32:16+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Kanya (Virgo) while retrograde','குரு வக்ர கதியில் கன்னி','Retrograde re-entry from Thula to Kanya.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',9,9,'Purva Ashadha','Mula','RETROGRADE','2029-05-04 13:48:29+05:30','MINUTE','Rahu enters Mula nakshatra','ராகு மூலம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','DIRECT_START',6,6,NULL,NULL,'DIRECT','2029-06-14 03:11:28+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kanya','குரு வக்ர நிவர்த்தி (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',1,2,NULL,NULL,'DIRECT','2029-08-08 12:34:08+05:30','MINUTE','Sani Peyarchi: Saturn enters Rishabha (Taurus)','சனி பெயர்ச்சி: ரிஷபம்','Moves from Mesha to Rishabha.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2029-08-25 01:01:24+05:30','MINUTE','Guru Peyarchi: Jupiter enters Thula (Libra)','குரு பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',2,2,NULL,NULL,'RETROGRADE','2029-09-06 13:45:31+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Rishabha','சனி வக்ரம் (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('SAT','SIGN_CHANGE',2,1,NULL,NULL,'RETROGRADE','2029-10-05 16:50:44+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Mesha (Aries) while retrograde','சனி வக்ர கதியில் மேஷம்','Retrograde re-entry from Rishabha to Mesha.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',3,2,NULL,NULL,'RETROGRADE','2030-01-11 04:27:27+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Vrischika, Ketu enters Rishabha','ராகு-கேது பெயர்ச்சி: ராகு விருச்சிகம், கேது ரிஷபம்','Rahu-Ketu axis shifts to Vrischika-Rishabha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',9,8,NULL,NULL,'RETROGRADE','2030-01-11 04:27:27+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Vrischika, Ketu enters Rishabha','ராகு-கேது பெயர்ச்சி: ராகு விருச்சிகம், கேது ரிஷபம்','Rahu-Ketu axis shifts to Vrischika-Rishabha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',8,8,'Mula','Jyeshtha','RETROGRADE','2030-01-11 04:27:27+05:30','MINUTE','Rahu enters Jyeshtha nakshatra','ராகு கேட்டை நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',1,1,NULL,NULL,'DIRECT','2030-01-19 10:10:13+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Mesha','சனி வக்ர நிவர்த்தி (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2030-01-25 01:54:29+05:30','MINUTE','Guru Peyarchi: Jupiter enters Vrischika (Scorpio)','குரு பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',8,8,NULL,NULL,'RETROGRADE','2030-03-13 19:41:39+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Vrischika','குரு வக்ரம் (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',1,2,NULL,NULL,'DIRECT','2030-04-17 09:08:37+05:30','MINUTE','Sani Peyarchi: Saturn enters Rishabha (Taurus)','சனி பெயர்ச்சி: ரிஷபம்','Moves from Mesha to Rishabha.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2030-05-01 14:17:21+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Thula (Libra) while retrograde','குரு வக்ர கதியில் துலாம்','Retrograde re-entry from Vrischika to Thula.','HIGH',TRUE,30),
('JUP','DIRECT_START',7,7,NULL,NULL,'DIRECT','2030-07-15 07:29:24+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Thula','குரு வக்ர நிவர்த்தி (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',8,8,'Jyeshtha','Anuradha','RETROGRADE','2030-09-19 19:06:24+05:30','MINUTE','Rahu enters Anuradha nakshatra','ராகு அனுஷம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',2,2,NULL,NULL,'RETROGRADE','2030-09-21 02:26:09+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Rishabha','சனி வக்ரம் (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2030-09-23 02:25:40+05:30','MINUTE','Guru Peyarchi: Jupiter enters Vrischika (Scorpio)','குரு பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,30),
('SAT','DIRECT_START',2,2,NULL,NULL,'DIRECT','2031-02-02 08:37:14+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Rishabha','சனி வக்ர நிவர்த்தி (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',8,9,NULL,NULL,'DIRECT','2031-02-17 15:07:20+05:30','MINUTE','Guru Peyarchi: Jupiter enters Dhanus (Sagittarius)','குரு பெயர்ச்சி: தனுசு','Moves from Vrischika to Dhanus.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',9,9,NULL,NULL,'RETROGRADE','2031-04-15 17:19:25+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Dhanus','குரு வக்ரம் (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',8,8,'Anuradha','Vishakha','RETROGRADE','2031-05-29 09:45:22+05:30','MINUTE','Rahu enters Vishakha nakshatra','ராகு விசாகம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',9,8,NULL,NULL,'RETROGRADE','2031-06-14 03:27:15+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Vrischika (Scorpio) while retrograde','குரு வக்ர கதியில் விருச்சிகம்','Retrograde re-entry from Dhanus to Vrischika.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',2,1,NULL,NULL,'RETROGRADE','2031-07-31 07:25:07+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Thula, Ketu enters Mesha','ராகு-கேது பெயர்ச்சி: ராகு துலாம், கேது மேஷம்','Rahu-Ketu axis shifts to Thula-Mesha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2031-07-31 07:25:07+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Thula, Ketu enters Mesha','ராகு-கேது பெயர்ச்சி: ராகு துலாம், கேது மேஷம்','Rahu-Ketu axis shifts to Thula-Mesha (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','DIRECT_START',8,8,NULL,NULL,'DIRECT','2031-08-16 10:45:03+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Vrischika','குரு வக்ர நிவர்த்தி (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','RETROGRADE_START',2,2,NULL,NULL,'RETROGRADE','2031-10-05 15:47:31+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Rishabha','சனி வக்ரம் (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',8,9,NULL,NULL,'DIRECT','2031-10-15 16:08:55+05:30','MINUTE','Guru Peyarchi: Jupiter enters Dhanus (Sagittarius)','குரு பெயர்ச்சி: தனுசு','Moves from Vrischika to Dhanus.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',7,7,'Vishakha','Swati','RETROGRADE','2032-02-05 00:24:21+05:30','MINUTE','Rahu enters Swati nakshatra','ராகு சுவாதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',2,2,NULL,NULL,'DIRECT','2032-02-16 12:48:50+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Rishabha','சனி வக்ர நிவர்த்தி (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',9,10,NULL,NULL,'DIRECT','2032-03-05 14:13:04+05:30','MINUTE','Guru Peyarchi: Jupiter enters Makara (Capricorn)','குரு பெயர்ச்சி: மகரம்','Moves from Dhanus to Makara.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',10,10,NULL,NULL,'RETROGRADE','2032-05-19 20:10:58+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Makara','குரு வக்ரம் (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2032-05-31 03:01:08+05:30','MINUTE','Sani Peyarchi: Saturn enters Mithuna (Gemini)','சனி பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',10,9,NULL,NULL,'RETROGRADE','2032-08-12 19:34:15+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Dhanus (Sagittarius) while retrograde','குரு வக்ர கதியில் தனுசு','Retrograde re-entry from Makara to Dhanus.','HIGH',TRUE,30),
('JUP','DIRECT_START',9,9,NULL,NULL,'DIRECT','2032-09-18 01:25:27+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Dhanus','குரு வக்ர நிவர்த்தி (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',7,7,'Swati','Chitra','RETROGRADE','2032-10-13 15:03:19+05:30','MINUTE','Rahu enters Chitra nakshatra','ராகு சித்திரை நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',3,3,NULL,NULL,'RETROGRADE','2032-10-19 03:43:31+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Mithuna','சனி வக்ரம் (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',9,10,NULL,NULL,'DIRECT','2032-10-23 21:20:55+05:30','MINUTE','Guru Peyarchi: Jupiter enters Makara (Capricorn)','குரு பெயர்ச்சி: மகரம்','Moves from Dhanus to Makara.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',1,12,NULL,NULL,'RETROGRADE','2033-02-16 10:22:49+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kanya, Ketu enters Meena','ராகு-கேது பெயர்ச்சி: ராகு கன்னி, கேது மீனம்','Rahu-Ketu axis shifts to Kanya-Meena (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',7,6,NULL,NULL,'RETROGRADE','2033-02-16 10:22:49+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kanya, Ketu enters Meena','ராகு-கேது பெயர்ச்சி: ராகு கன்னி, கேது மீனம்','Rahu-Ketu axis shifts to Kanya-Meena (mean node, Lahiri).','HIGH',TRUE,60),
('SAT','DIRECT_START',3,3,NULL,NULL,'DIRECT','2033-03-01 21:33:50+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Mithuna','சனி வக்ர நிவர்த்தி (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',10,11,NULL,NULL,'DIRECT','2033-03-18 02:38:46+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kumbha (Aquarius)','குரு பெயர்ச்சி: கும்பம்','Moves from Makara to Kumbha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',6,6,'Chitra','Hasta','RETROGRADE','2033-06-22 05:42:18+05:30','MINUTE','Rahu enters Hasta nakshatra','ராகு அஸ்தம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','RETROGRADE_START',11,11,NULL,NULL,'RETROGRADE','2033-06-26 02:50:08+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kumbha','குரு வக்ரம் (கும்பம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','DIRECT_START',11,11,NULL,NULL,'DIRECT','2033-10-23 12:55:11+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kumbha','குரு வக்ர நிவர்த்தி (கும்பம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','RETROGRADE_START',3,3,NULL,NULL,'RETROGRADE','2033-11-02 12:22:10+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Mithuna','சனி வக்ரம் (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',6,6,'Hasta','Uttara Phalguni','RETROGRADE','2034-02-28 20:21:17+05:30','MINUTE','Rahu enters Uttara Phalguni nakshatra','ராகு உத்திரம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',3,3,NULL,NULL,'DIRECT','2034-03-16 08:26:15+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Mithuna','சனி வக்ர நிவர்த்தி (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',11,12,NULL,NULL,'DIRECT','2034-03-28 05:51:33+05:30','MINUTE','Guru Peyarchi: Jupiter enters Meena (Pisces)','குரு பெயர்ச்சி: மீனம்','Moves from Kumbha to Meena.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2034-07-13 04:23:45+05:30','MINUTE','Sani Peyarchi: Saturn enters Kataka (Cancer)','சனி பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,60),
('JUP','RETROGRADE_START',12,12,NULL,NULL,'RETROGRADE','2034-08-03 09:05:44+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Meena','குரு வக்ரம் (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',12,11,NULL,NULL,'RETROGRADE','2034-09-05 13:20:32+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Simha, Ketu enters Kumbha','ராகு-கேது பெயர்ச்சி: ராகு சிம்மம், கேது கும்பம்','Rahu-Ketu axis shifts to Simha-Kumbha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2034-09-05 13:20:32+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Simha, Ketu enters Kumbha','ராகு-கேது பெயர்ச்சி: ராகு சிம்மம், கேது கும்பம்','Rahu-Ketu axis shifts to Simha-Kumbha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',5,5,'Uttara Phalguni','Purva Phalguni','RETROGRADE','2034-11-07 11:00:17+05:30','MINUTE','Rahu enters Purva Phalguni nakshatra','ராகு பூரம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',4,4,NULL,NULL,'RETROGRADE','2034-11-16 16:51:39+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Kataka','சனி வக்ரம் (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',12,12,NULL,NULL,'DIRECT','2034-11-29 08:23:13+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Meena','குரு வக்ர நிவர்த்தி (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','DIRECT_START',4,4,NULL,NULL,'DIRECT','2035-03-30 19:12:29+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Kataka','சனி வக்ர நிவர்த்தி (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',12,1,NULL,NULL,'DIRECT','2035-04-06 11:59:44+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mesha (Aries)','குரு பெயர்ச்சி: மேஷம்','Moves from Meena to Mesha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',5,5,'Purva Phalguni','Magha','RETROGRADE','2035-07-17 01:39:16+05:30','MINUTE','Rahu enters Magha nakshatra','ராகு மகம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','RETROGRADE_START',1,1,NULL,NULL,'RETROGRADE','2035-09-09 19:28:43+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Mesha','குரு வக்ரம் (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','RETROGRADE_START',4,4,NULL,NULL,'RETROGRADE','2035-11-30 15:52:26+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Kataka','சனி வக்ரம் (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',1,1,NULL,NULL,'DIRECT','2036-01-05 09:38:22+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Mesha','குரு வக்ர நிவர்த்தி (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',11,10,NULL,NULL,'RETROGRADE','2036-03-24 16:18:16+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kataka, Ketu enters Makara','ராகு-கேது பெயர்ச்சி: ராகு கடகம், கேது மகரம்','Rahu-Ketu axis shifts to Kataka-Makara (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',5,4,NULL,NULL,'RETROGRADE','2036-03-24 16:18:16+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kataka, Ketu enters Makara','ராகு-கேது பெயர்ச்சி: ராகு கடகம், கேது மகரம்','Rahu-Ketu axis shifts to Kataka-Makara (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',4,4,'Magha','Ashlesha','RETROGRADE','2036-03-24 16:18:16+05:30','MINUTE','Rahu enters Ashlesha nakshatra','ராகு ஆயில்யம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',4,4,NULL,NULL,'DIRECT','2036-04-13 04:28:14+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Kataka','சனி வக்ர நிவர்த்தி (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',1,2,NULL,NULL,'DIRECT','2036-04-15 03:57:03+05:30','MINUTE','Guru Peyarchi: Jupiter enters Rishabha (Taurus)','குரு பெயர்ச்சி: ரிஷபம்','Moves from Mesha to Rishabha.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2036-08-27 20:36:44+05:30','MINUTE','Sani Peyarchi: Saturn enters Simha (Leo)','சனி பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2036-09-09 23:53:57+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mithuna (Gemini)','குரு பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',3,3,NULL,NULL,'RETROGRADE','2036-10-14 06:50:27+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Mithuna','குரு வக்ரம் (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',3,2,NULL,NULL,'RETROGRADE','2036-11-17 05:53:09+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Rishabha (Taurus) while retrograde','குரு வக்ர கதியில் ரிஷபம்','Retrograde re-entry from Mithuna to Rishabha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',4,4,'Ashlesha','Pushya','RETROGRADE','2036-12-01 06:57:17+05:30','MINUTE','Rahu enters Pushya nakshatra','ராகு பூசம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',5,5,NULL,NULL,'RETROGRADE','2036-12-13 08:05:08+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Simha','சனி வக்ரம் (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',2,2,NULL,NULL,'DIRECT','2037-02-09 13:33:25+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Rishabha','குரு வக்ர நிவர்த்தி (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2037-04-26 15:13:53+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mithuna (Gemini)','குரு பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,30),
('SAT','DIRECT_START',5,5,NULL,NULL,'DIRECT','2037-04-27 10:30:58+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Simha','சனி வக்ர நிவர்த்தி (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',4,4,'Pushya','Punarvasu','RETROGRADE','2037-08-09 21:36:17+05:30','MINUTE','Rahu enters Punarvasu nakshatra','ராகு புனர்பூசம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2037-09-16 14:33:56+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',10,9,NULL,NULL,'RETROGRADE','2037-10-11 19:16:02+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Mithuna, Ketu enters Dhanus','ராகு-கேது பெயர்ச்சி: ராகு மிதுனம், கேது தனுசு','Rahu-Ketu axis shifts to Mithuna-Dhanus (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2037-10-11 19:16:02+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Mithuna, Ketu enters Dhanus','ராகு-கேது பெயர்ச்சி: ராகு மிதுனம், கேது தனுசு','Rahu-Ketu axis shifts to Mithuna-Dhanus (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','RETROGRADE_START',4,4,NULL,NULL,'RETROGRADE','2037-11-16 07:37:19+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kataka','குரு வக்ரம் (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','RETROGRADE_START',5,5,NULL,NULL,'RETROGRADE','2037-12-26 16:28:00+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Simha','சனி வக்ரம் (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2038-01-17 18:05:38+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Mithuna (Gemini) while retrograde','குரு வக்ர கதியில் மிதுனம்','Retrograde re-entry from Kataka to Mithuna.','HIGH',TRUE,30),
('JUP','DIRECT_START',3,3,NULL,NULL,'DIRECT','2038-03-15 23:44:56+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Mithuna','குரு வக்ர நிவர்த்தி (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',3,3,'Punarvasu','Ardra','RETROGRADE','2038-04-18 12:15:18+05:30','MINUTE','Rahu enters Ardra nakshatra','ராகு திருவாதிரை நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',5,5,NULL,NULL,'DIRECT','2038-05-11 12:33:18+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Simha','சனி வக்ர நிவர்த்தி (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2038-05-11 19:51:50+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('JUP','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2038-10-07 13:20:09+05:30','MINUTE','Guru Peyarchi: Jupiter enters Simha (Leo)','குரு பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2038-10-22 16:56:48+05:30','MINUTE','Sani Peyarchi: Saturn enters Kanya (Virgo)','சனி பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,60),
('JUP','RETROGRADE_START',5,5,NULL,NULL,'RETROGRADE','2038-12-17 13:51:29+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Simha','குரு வக்ரம் (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',3,3,'Ardra','Mrigashira','RETROGRADE','2038-12-26 02:54:19+05:30','MINUTE','Rahu enters Mrigashira nakshatra','ராகு மிருகசீரிடம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',6,6,NULL,NULL,'RETROGRADE','2039-01-08 16:29:05+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Kanya','சனி வக்ரம் (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',5,4,NULL,NULL,'RETROGRADE','2039-03-03 18:41:23+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Kataka (Cancer) while retrograde','குரு வக்ர கதியில் கடகம்','Retrograde re-entry from Simha to Kataka.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2039-04-05 21:03:15+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Simha (Leo) while retrograde','சனி வக்ர கதியில் சிம்மம்','Retrograde re-entry from Kanya to Simha.','HIGH',TRUE,30),
('JUP','DIRECT_START',4,4,NULL,NULL,'DIRECT','2039-04-17 20:35:38+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kataka','குரு வக்ர நிவர்த்தி (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',9,8,NULL,NULL,'RETROGRADE','2039-04-30 22:13:50+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Rishabha, Ketu enters Vrischika','ராகு-கேது பெயர்ச்சி: ராகு ரிஷபம், கேது விருச்சிகம்','Rahu-Ketu axis shifts to Rishabha-Vrischika (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',3,2,NULL,NULL,'RETROGRADE','2039-04-30 22:13:50+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Rishabha, Ketu enters Vrischika','ராகு-கேது பெயர்ச்சி: ராகு ரிஷபம், கேது விருச்சிகம்','Rahu-Ketu axis shifts to Rishabha-Vrischika (mean node, Lahiri).','HIGH',TRUE,60),
('SAT','DIRECT_START',5,5,NULL,NULL,'DIRECT','2039-05-25 09:31:09+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Simha','சனி வக்ர நிவர்த்தி (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2039-06-02 06:07:02+05:30','MINUTE','Guru Peyarchi: Jupiter enters Simha (Leo)','குரு பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2039-07-13 02:00:21+05:30','MINUTE','Sani Peyarchi: Saturn enters Kanya (Virgo)','சனி பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',2,2,'Mrigashira','Rohini','RETROGRADE','2039-09-03 17:33:20+05:30','MINUTE','Rahu enters Rohini nakshatra','ராகு ரோகிணி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2039-11-04 06:50:25+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kanya (Virgo)','குரு பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',6,6,NULL,NULL,'RETROGRADE','2040-01-16 18:29:48+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kanya','குரு வக்ரம் (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','RETROGRADE_START',6,6,NULL,NULL,'RETROGRADE','2040-01-21 09:20:35+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Kanya','சனி வக்ரம் (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2040-04-06 09:48:33+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Simha (Leo) while retrograde','குரு வக்ர கதியில் சிம்மம்','Retrograde re-entry from Kanya to Simha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',2,2,'Rohini','Krittika','RETROGRADE','2040-05-12 08:12:22+05:30','MINUTE','Rahu enters Krittika nakshatra','ராகு கார்த்திகை நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','DIRECT_START',5,5,NULL,NULL,'DIRECT','2040-05-18 09:48:32+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Simha','குரு வக்ர நிவர்த்தி (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','DIRECT_START',6,6,NULL,NULL,'DIRECT','2040-06-06 23:59:49+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Kanya','சனி வக்ர நிவர்த்தி (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',5,6,NULL,NULL,'DIRECT','2040-06-29 17:47:48+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kanya (Virgo)','குரு பெயர்ச்சி: கன்னி','Moves from Simha to Kanya.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2040-11-17 01:11:38+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Mesha, Ketu enters Thula','ராகு-கேது பெயர்ச்சி: ராகு மேஷம், கேது துலாம்','Rahu-Ketu axis shifts to Mesha-Thula (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',2,1,NULL,NULL,'RETROGRADE','2040-11-17 01:11:38+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Mesha, Ketu enters Thula','ராகு-கேது பெயர்ச்சி: ராகு மேஷம், கேது துலாம்','Rahu-Ketu axis shifts to Mesha-Thula (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2040-12-03 21:13:58+05:30','MINUTE','Guru Peyarchi: Jupiter enters Thula (Libra)','குரு பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',1,1,'Krittika','Bharani','RETROGRADE','2041-01-18 22:51:24+05:30','MINUTE','Rahu enters Bharani nakshatra','ராகு பரணி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2041-01-28 03:12:06+05:30','MINUTE','Sani Peyarchi: Saturn enters Thula (Libra)','சனி பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,60),
('SAT','RETROGRADE_START',7,7,NULL,NULL,'RETROGRADE','2041-02-01 20:52:40+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Thula','சனி வக்ரம் (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('SAT','SIGN_CHANGE',7,6,NULL,NULL,'RETROGRADE','2041-02-06 14:52:24+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Kanya (Virgo) while retrograde','சனி வக்ர கதியில் கன்னி','Retrograde re-entry from Thula to Kanya.','HIGH',TRUE,30),
('JUP','RETROGRADE_START',7,7,NULL,NULL,'RETROGRADE','2041-02-15 01:35:03+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Thula','குரு வக்ரம் (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',7,6,NULL,NULL,'RETROGRADE','2041-05-06 18:04:31+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Kanya (Virgo) while retrograde','குரு வக்ர கதியில் கன்னி','Retrograde re-entry from Thula to Kanya.','HIGH',TRUE,30),
('JUP','DIRECT_START',6,6,NULL,NULL,'DIRECT','2041-06-18 12:11:01+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kanya','குரு வக்ர நிவர்த்தி (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','DIRECT_START',6,6,NULL,NULL,'DIRECT','2041-06-20 07:03:06+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Kanya','சனி வக்ர நிவர்த்தி (கன்னி)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2041-07-31 05:43:00+05:30','MINUTE','Guru Peyarchi: Jupiter enters Thula (Libra)','குரு பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,30),
('SAT','SIGN_CHANGE',6,7,NULL,NULL,'DIRECT','2041-09-26 06:22:11+05:30','MINUTE','Sani Peyarchi: Saturn enters Thula (Libra)','சனி பெயர்ச்சி: துலாம்','Moves from Kanya to Thula.','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',1,1,'Bharani','Ashwini','RETROGRADE','2041-09-27 13:30:26+05:30','MINUTE','Rahu enters Ashwini nakshatra','ராகு அசுவினி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2042-01-02 12:31:41+05:30','MINUTE','Guru Peyarchi: Jupiter enters Vrischika (Scorpio)','குரு பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',7,7,NULL,NULL,'RETROGRADE','2042-02-14 03:37:20+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Thula','சனி வக்ரம் (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',8,8,NULL,NULL,'RETROGRADE','2042-03-18 07:55:52+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Vrischika','குரு வக்ரம் (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',7,6,NULL,NULL,'RETROGRADE','2042-06-06 04:09:28+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Meena, Ketu enters Kanya','ராகு-கேது பெயர்ச்சி: ராகு மீனம், கேது கன்னி','Rahu-Ketu axis shifts to Meena-Kanya (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',1,12,NULL,NULL,'RETROGRADE','2042-06-06 04:09:28+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Meena, Ketu enters Kanya','ராகு-கேது பெயர்ச்சி: ராகு மீனம், கேது கன்னி','Rahu-Ketu axis shifts to Meena-Kanya (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',12,12,'Ashwini','Revati','RETROGRADE','2042-06-06 04:09:28+05:30','MINUTE','Rahu enters Revati nakshatra','ராகு ரேவதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2042-06-10 04:44:07+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Thula (Libra) while retrograde','குரு வக்ர கதியில் துலாம்','Retrograde re-entry from Vrischika to Thula.','HIGH',TRUE,30),
('SAT','DIRECT_START',7,7,NULL,NULL,'DIRECT','2042-07-03 06:34:05+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Thula','சனி வக்ர நிவர்த்தி (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',7,7,NULL,NULL,'DIRECT','2042-07-19 18:36:25+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Thula','குரு வக்ர நிவர்த்தி (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2042-08-28 03:53:23+05:30','MINUTE','Guru Peyarchi: Jupiter enters Vrischika (Scorpio)','குரு பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,30),
('JUP','SIGN_CHANGE',8,9,NULL,NULL,'DIRECT','2043-01-27 20:31:08+05:30','MINUTE','Guru Peyarchi: Jupiter enters Dhanus (Sagittarius)','குரு பெயர்ச்சி: தனுசு','Moves from Vrischika to Dhanus.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',12,12,'Revati','Uttara Bhadrapada','RETROGRADE','2043-02-12 18:48:31+05:30','MINUTE','Rahu enters Uttara Bhadrapada nakshatra','ராகு உத்திரட்டாதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',7,7,NULL,NULL,'RETROGRADE','2043-02-26 05:09:52+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Thula','சனி வக்ரம் (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',9,9,NULL,NULL,'RETROGRADE','2043-04-20 09:29:06+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Dhanus','குரு வக்ரம் (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','DIRECT_START',7,7,NULL,NULL,'DIRECT','2043-07-16 00:13:52+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Thula','சனி வக்ர நிவர்த்தி (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',9,8,NULL,NULL,'RETROGRADE','2043-07-30 10:37:28+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Vrischika (Scorpio) while retrograde','குரு வக்ர கதியில் விருச்சிகம்','Retrograde re-entry from Dhanus to Vrischika.','HIGH',TRUE,30),
('JUP','DIRECT_START',8,8,NULL,NULL,'DIRECT','2043-08-21 00:14:40+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Vrischika','குரு வக்ர நிவர்த்தி (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',8,9,NULL,NULL,'DIRECT','2043-09-11 13:43:27+05:30','MINUTE','Guru Peyarchi: Jupiter enters Dhanus (Sagittarius)','குரு பெயர்ச்சி: தனுசு','Moves from Vrischika to Dhanus.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',12,12,'Uttara Bhadrapada','Purva Bhadrapada','RETROGRADE','2043-10-22 09:27:34+05:30','MINUTE','Rahu enters Purva Bhadrapada nakshatra','ராகு பூரட்டாதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2043-12-11 23:24:43+05:30','MINUTE','Sani Peyarchi: Saturn enters Vrischika (Scorpio)','சனி பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,60),
('KET','SIGN_CHANGE',6,5,NULL,NULL,'RETROGRADE','2043-12-24 07:07:20+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kumbha, Ketu enters Simha','ராகு-கேது பெயர்ச்சி: ராகு கும்பம், கேது சிம்மம்','Rahu-Ketu axis shifts to Kumbha-Simha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',12,11,NULL,NULL,'RETROGRADE','2043-12-24 07:07:20+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Kumbha, Ketu enters Simha','ராகு-கேது பெயர்ச்சி: ராகு கும்பம், கேது சிம்மம்','Rahu-Ketu axis shifts to Kumbha-Simha (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',9,10,NULL,NULL,'DIRECT','2044-02-16 10:59:18+05:30','MINUTE','Guru Peyarchi: Jupiter enters Makara (Capricorn)','குரு பெயர்ச்சி: மகரம்','Moves from Dhanus to Makara.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',8,8,NULL,NULL,'RETROGRADE','2044-03-09 02:59:06+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Vrischika','சனி வக்ரம் (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',10,10,NULL,NULL,'RETROGRADE','2044-05-24 19:17:45+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Makara','குரு வக்ரம் (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2044-06-23 07:42:44+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Thula (Libra) while retrograde','சனி வக்ர கதியில் துலாம்','Retrograde re-entry from Vrischika to Thula.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',11,11,'Purva Bhadrapada','Shatabhisha','RETROGRADE','2044-06-30 00:06:37+05:30','MINUTE','Rahu enters Shatabhisha nakshatra','ராகு சதயம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',7,7,NULL,NULL,'DIRECT','2044-07-27 13:14:38+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Thula','சனி வக்ர நிவர்த்தி (துலாம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('SAT','SIGN_CHANGE',7,8,NULL,NULL,'DIRECT','2044-08-30 07:00:03+05:30','MINUTE','Sani Peyarchi: Saturn enters Vrischika (Scorpio)','சனி பெயர்ச்சி: விருச்சிகம்','Moves from Thula to Vrischika.','HIGH',TRUE,60),
('JUP','DIRECT_START',10,10,NULL,NULL,'DIRECT','2044-09-22 20:23:35+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Makara','குரு வக்ர நிவர்த்தி (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',10,11,NULL,NULL,'DIRECT','2045-03-02 00:50:09+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kumbha (Aquarius)','குரு பெயர்ச்சி: கும்பம்','Moves from Makara to Kumbha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',11,11,'Shatabhisha','Dhanishta','RETROGRADE','2045-03-08 14:45:41+05:30','MINUTE','Rahu enters Dhanishta nakshatra','ராகு அவிட்டம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',8,8,NULL,NULL,'RETROGRADE','2045-03-20 23:35:22+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Vrischika','சனி வக்ரம் (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',11,11,NULL,NULL,'RETROGRADE','2045-07-01 05:40:07+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kumbha','குரு வக்ரம் (கும்பம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('KET','SIGN_CHANGE',5,4,NULL,NULL,'RETROGRADE','2045-07-12 10:05:12+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Makara, Ketu enters Kataka','ராகு-கேது பெயர்ச்சி: ராகு மகரம், கேது கடகம்','Rahu-Ketu axis shifts to Makara-Kataka (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',11,10,NULL,NULL,'RETROGRADE','2045-07-12 10:05:12+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Makara, Ketu enters Kataka','ராகு-கேது பெயர்ச்சி: ராகு மகரம், கேது கடகம்','Rahu-Ketu axis shifts to Makara-Kataka (mean node, Lahiri).','HIGH',TRUE,60),
('SAT','DIRECT_START',8,8,NULL,NULL,'DIRECT','2045-08-08 21:42:08+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Vrischika','சனி வக்ர நிவர்த்தி (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',11,11,NULL,NULL,'DIRECT','2045-10-28 10:31:26+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Kumbha','குரு வக்ர நிவர்த்தி (கும்பம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('RAH','NAKSHATRA_CHANGE',10,10,'Dhanishta','Shravana','RETROGRADE','2045-11-15 05:24:44+05:30','MINUTE','Rahu enters Shravana nakshatra','ராகு திருவோணம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',11,12,NULL,NULL,'DIRECT','2046-03-13 02:02:00+05:30','MINUTE','Guru Peyarchi: Jupiter enters Meena (Pisces)','குரு பெயர்ச்சி: மீனம்','Moves from Kumbha to Meena.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',8,8,NULL,NULL,'RETROGRADE','2046-04-01 19:59:47+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Vrischika','சனி வக்ரம் (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',10,10,'Shravana','Uttara Ashadha','RETROGRADE','2046-07-24 20:03:48+05:30','MINUTE','Rahu enters Uttara Ashadha nakshatra','ராகு உத்திராடம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','RETROGRADE_START',12,12,NULL,NULL,'RETROGRADE','2046-08-08 09:28:33+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Meena','குரு வக்ரம் (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','DIRECT_START',8,8,NULL,NULL,'DIRECT','2046-08-21 00:48:30+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Vrischika','சனி வக்ர நிவர்த்தி (விருச்சிகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','DIRECT_START',12,12,NULL,NULL,'DIRECT','2046-12-04 06:51:13+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Meena','குரு வக்ர நிவர்த்தி (மீனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',8,9,NULL,NULL,'DIRECT','2046-12-08 00:15:11+05:30','MINUTE','Sani Peyarchi: Saturn enters Dhanus (Sagittarius)','சனி பெயர்ச்சி: தனுசு','Moves from Vrischika to Dhanus.','HIGH',TRUE,60),
('KET','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2047-01-29 13:03:07+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Dhanus, Ketu enters Mithuna','ராகு-கேது பெயர்ச்சி: ராகு தனுசு, கேது மிதுனம்','Rahu-Ketu axis shifts to Dhanus-Mithuna (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',10,9,NULL,NULL,'RETROGRADE','2047-01-29 13:03:07+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Dhanus, Ketu enters Mithuna','ராகு-கேது பெயர்ச்சி: ராகு தனுசு, கேது மிதுனம்','Rahu-Ketu axis shifts to Dhanus-Mithuna (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',12,1,NULL,NULL,'DIRECT','2047-03-21 22:21:21+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mesha (Aries)','குரு பெயர்ச்சி: மேஷம்','Moves from Meena to Mesha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',9,9,'Uttara Ashadha','Purva Ashadha','RETROGRADE','2047-04-02 10:42:53+05:30','MINUTE','Rahu enters Purva Ashadha nakshatra','ராகு பூராடம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',9,9,NULL,NULL,'RETROGRADE','2047-04-13 16:20:11+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Dhanus','சனி வக்ரம் (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',1,2,NULL,NULL,'DIRECT','2047-08-18 21:50:50+05:30','MINUTE','Guru Peyarchi: Jupiter enters Rishabha (Taurus)','குரு பெயர்ச்சி: ரிஷபம்','Moves from Mesha to Rishabha.','HIGH',TRUE,30),
('SAT','DIRECT_START',9,9,NULL,NULL,'DIRECT','2047-09-02 00:28:29+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Dhanus','சனி வக்ர நிவர்த்தி (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',2,2,NULL,NULL,'RETROGRADE','2047-09-14 17:45:19+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Rishabha','குரு வக்ரம் (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',2,1,NULL,NULL,'RETROGRADE','2047-10-11 07:19:07+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Mesha (Aries) while retrograde','குரு வக்ர கதியில் மேஷம்','Retrograde re-entry from Rishabha to Mesha.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',9,9,'Purva Ashadha','Mula','RETROGRADE','2047-12-10 01:21:57+05:30','MINUTE','Rahu enters Mula nakshatra','ராகு மூலம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','DIRECT_START',1,1,NULL,NULL,'DIRECT','2048-01-10 08:08:27+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Mesha','குரு வக்ர நிவர்த்தி (மேஷம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',1,2,NULL,NULL,'DIRECT','2048-03-28 10:10:57+05:30','MINUTE','Guru Peyarchi: Jupiter enters Rishabha (Taurus)','குரு பெயர்ச்சி: ரிஷபம்','Moves from Mesha to Rishabha.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',9,9,NULL,NULL,'RETROGRADE','2048-04-24 13:16:29+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Dhanus','சனி வக்ரம் (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2048-08-13 02:30:16+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mithuna (Gemini)','குரு பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,30),
('KET','SIGN_CHANGE',3,2,NULL,NULL,'RETROGRADE','2048-08-17 16:01:02+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Vrischika, Ketu enters Rishabha','ராகு-கேது பெயர்ச்சி: ராகு விருச்சிகம், கேது ரிஷபம்','Rahu-Ketu axis shifts to Vrischika-Rishabha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',9,8,NULL,NULL,'RETROGRADE','2048-08-17 16:01:02+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Vrischika, Ketu enters Rishabha','ராகு-கேது பெயர்ச்சி: ராகு விருச்சிகம், கேது ரிஷபம்','Rahu-Ketu axis shifts to Vrischika-Rishabha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',8,8,'Mula','Jyeshtha','RETROGRADE','2048-08-17 16:01:02+05:30','MINUTE','Rahu enters Jyeshtha nakshatra','ராகு கேட்டை நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','DIRECT_START',9,9,NULL,NULL,'DIRECT','2048-09-12 22:58:07+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Dhanus','சனி வக்ர நிவர்த்தி (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',3,3,NULL,NULL,'RETROGRADE','2048-10-18 21:27:44+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Mithuna','குரு வக்ரம் (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',3,2,NULL,NULL,'RETROGRADE','2048-12-27 22:29:30+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Rishabha (Taurus) while retrograde','குரு வக்ர கதியில் ரிஷபம்','Retrograde re-entry from Mithuna to Rishabha.','HIGH',TRUE,30),
('JUP','DIRECT_START',2,2,NULL,NULL,'DIRECT','2049-02-14 06:15:35+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Rishabha','குரு வக்ர நிவர்த்தி (ரிஷபம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',9,10,NULL,NULL,'DIRECT','2049-03-06 16:35:04+05:30','MINUTE','Sani Peyarchi: Saturn enters Makara (Capricorn)','சனி பெயர்ச்சி: மகரம்','Moves from Dhanus to Makara.','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',2,3,NULL,NULL,'DIRECT','2049-04-03 13:41:30+05:30','MINUTE','Guru Peyarchi: Jupiter enters Mithuna (Gemini)','குரு பெயர்ச்சி: மிதுனம்','Moves from Rishabha to Mithuna.','HIGH',TRUE,30),
('RAH','NAKSHATRA_CHANGE',8,8,'Jyeshtha','Anuradha','RETROGRADE','2049-04-26 06:40:07+05:30','MINUTE','Rahu enters Anuradha nakshatra','ராகு அனுஷம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('SAT','RETROGRADE_START',10,10,NULL,NULL,'RETROGRADE','2049-05-06 13:52:45+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Makara','சனி வக்ரம் (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('SAT','SIGN_CHANGE',10,9,NULL,NULL,'RETROGRADE','2049-07-10 01:23:00+05:30','MINUTE','Sani Vakra Peyarchi: Saturn re-enters Dhanus (Sagittarius) while retrograde','சனி வக்ர கதியில் தனுசு','Retrograde re-entry from Makara to Dhanus.','HIGH',TRUE,30),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2049-08-27 12:58:53+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('SAT','DIRECT_START',9,9,NULL,NULL,'DIRECT','2049-09-24 21:06:23+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Dhanus','சனி வக்ர நிவர்த்தி (தனுசு)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',4,4,NULL,NULL,'RETROGRADE','2049-11-20 18:03:53+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Kataka','குரு வக்ரம் (கடகம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('SAT','SIGN_CHANGE',9,10,NULL,NULL,'DIRECT','2049-12-04 07:47:33+05:30','MINUTE','Sani Peyarchi: Saturn enters Makara (Capricorn)','சனி பெயர்ச்சி: மகரம்','Moves from Dhanus to Makara.','HIGH',TRUE,60),
('RAH','NAKSHATRA_CHANGE',8,8,'Anuradha','Vishakha','RETROGRADE','2050-01-02 21:19:13+05:30','MINUTE','Rahu enters Vishakha nakshatra','ராகு விசாகம் நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('KET','SIGN_CHANGE',2,1,NULL,NULL,'RETROGRADE','2050-03-06 18:58:59+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Thula, Ketu enters Mesha','ராகு-கேது பெயர்ச்சி: ராகு துலாம், கேது மேஷம்','Rahu-Ketu axis shifts to Thula-Mesha (mean node, Lahiri).','HIGH',TRUE,60),
('RAH','SIGN_CHANGE',8,7,NULL,NULL,'RETROGRADE','2050-03-06 18:58:59+05:30','MINUTE','Rahu-Ketu Peyarchi: Rahu enters Thula, Ketu enters Mesha','ராகு-கேது பெயர்ச்சி: ராகு துலாம், கேது மேஷம்','Rahu-Ketu axis shifts to Thula-Mesha (mean node, Lahiri).','HIGH',TRUE,60),
('JUP','SIGN_CHANGE',4,3,NULL,NULL,'RETROGRADE','2050-03-08 01:39:21+05:30','MINUTE','Guru Vakra Peyarchi: Jupiter re-enters Mithuna (Gemini) while retrograde','குரு வக்ர கதியில் மிதுனம்','Retrograde re-entry from Kataka to Mithuna.','HIGH',TRUE,30),
('JUP','DIRECT_START',3,3,NULL,NULL,'DIRECT','2050-03-20 14:43:50+05:30','MINUTE','Guru Nivarthi: Jupiter turns direct in Mithuna','குரு வக்ர நிவர்த்தி (மிதுனம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7),
('JUP','SIGN_CHANGE',3,4,NULL,NULL,'DIRECT','2050-04-02 05:00:25+05:30','MINUTE','Guru Peyarchi: Jupiter enters Kataka (Cancer)','குரு பெயர்ச்சி: கடகம்','Moves from Mithuna to Kataka.','HIGH',TRUE,30),
('SAT','RETROGRADE_START',10,10,NULL,NULL,'RETROGRADE','2050-05-18 19:31:43+05:30','MINUTE','Sani Vakra: Saturn turns retrograde in Makara','சனி வக்ரம் (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('RAH','NAKSHATRA_CHANGE',7,7,'Vishakha','Swati','RETROGRADE','2050-09-11 11:58:18+05:30','MINUTE','Rahu enters Swati nakshatra','ராகு சுவாதி நட்சத்திரத்தில்','Ketu enters the opposite nakshatra at the same time.','LOW',FALSE,3),
('JUP','SIGN_CHANGE',4,5,NULL,NULL,'DIRECT','2050-09-19 10:39:55+05:30','MINUTE','Guru Peyarchi: Jupiter enters Simha (Leo)','குரு பெயர்ச்சி: சிம்மம்','Moves from Kataka to Simha.','HIGH',TRUE,30),
('SAT','DIRECT_START',10,10,NULL,NULL,'DIRECT','2050-10-06 18:54:50+05:30','MINUTE','Sani Nivarthi: Saturn turns direct in Makara','சனி வக்ர நிவர்த்தி (மகரம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,10),
('JUP','RETROGRADE_START',5,5,NULL,NULL,'RETROGRADE','2050-12-21 18:36:05+05:30','MINUTE','Guru Vakra: Jupiter turns retrograde in Simha','குரு வக்ரம் (சிம்மம்)','Station time can differ by up to a day between panchangs.','MEDIUM',FALSE,7);

-- ---------------------------------------------------------------------
-- Seed: gochara_effects  (classical transit-from-Moon rules, generalised)
--  Jupiter good: 2,5,7,9,11 | Saturn good: 3,6,11
--  Rahu good: 3,6,10,11     | Ketu good: 3,6,11
-- ---------------------------------------------------------------------
INSERT INTO gochara_effects VALUES
-- Jupiter
('JUP',1,'ADVERSE','Janma Guru','ஜென்ம குரு','Jupiter over natal Moon: mental restlessness, expenses, health care needed.'),
('JUP',2,'GOOD',   NULL,NULL,'Wealth, family harmony, speech and savings improve.'),
('JUP',3,'ADVERSE',NULL,NULL,'Obstacles, travel strain, loss of position possible.'),
('JUP',4,'ADVERSE',NULL,NULL,'Domestic unease, vehicle/property worries, mental disturbance.'),
('JUP',5,'GOOD',   NULL,NULL,'Children, learning, merit and intellectual gains.'),
('JUP',6,'ADVERSE',NULL,NULL,'Debts, disputes, health and enemy troubles.'),
('JUP',7,'GOOD',   NULL,NULL,'Marriage prospects, partnerships, travel and gains.'),
('JUP',8,'ADVERSE','Ashtama Guru','அஷ்டம குரு','Delays, setbacks, health and financial caution.'),
('JUP',9,'GOOD',   NULL,NULL,'Fortune, spiritual growth, support from elders and teachers.'),
('JUP',10,'ADVERSE',NULL,NULL,'Job and status instability; workload and changes.'),
('JUP',11,'GOOD',  NULL,NULL,'Income, fulfilment of desires, friends and social gains.'),
('JUP',12,'ADVERSE','Viraya Guru','விரய குரு','Higher expenses, travel and spiritual/charity spending.'),
-- Saturn
('SAT',1,'ADVERSE','Ezharai Sani - Janma Sani','ஏழரைச் சனி - ஜென்ம சனி','Middle phase: pressure on health, mind and responsibilities.'),
('SAT',2,'ADVERSE','Ezharai Sani - Paadha Sani','ஏழரைச் சனி - பாத சனி','Final phase: family/finance strain easing gradually.'),
('SAT',3,'GOOD',   NULL,NULL,'Courage, effort bears fruit, relief from earlier troubles.'),
('SAT',4,'ADVERSE','Arthashtama Sani','அர்த்தாஷ்டம சனி','Domestic and mental unease, property or vehicle worries.'),
('SAT',5,'MIXED',  'Pancham Sani','பஞ்சம சனி','Concerns about children, studies and judgement; go steady.'),
('SAT',6,'GOOD',   NULL,NULL,'Victory over rivals and debts, improved health and service.'),
('SAT',7,'MIXED',  'Kandaka Sani','கண்டக சனி','Strain in partnerships and travel; patience needed.'),
('SAT',8,'ADVERSE','Ashtama Sani','அஷ்டம சனி','Obstacles, health and financial caution; avoid risks.'),
('SAT',9,'MIXED',  NULL,NULL,'Delays in fortune and father-related matters; discipline pays off.'),
('SAT',10,'MIXED', 'Kandaka Sani','கண்டக சனி','Workload and career pressure; steady effort needed.'),
('SAT',11,'GOOD',  NULL,NULL,'Gains, income and long-pending matters settle.'),
('SAT',12,'ADVERSE','Ezharai Sani - Viraya Sani','ஏழரைச் சனி - விரய சனி','First phase: expenses, sleep and foreign matters, start of Sade Sati.'),
-- Rahu
('RAH',1,'ADVERSE',NULL,NULL,'Confusion, health and identity concerns.'),
('RAH',2,'ADVERSE',NULL,NULL,'Family and speech issues, money leakages.'),
('RAH',3,'GOOD',   NULL,NULL,'Courage, initiative and success in efforts.'),
('RAH',4,'ADVERSE',NULL,NULL,'Mental unrest, domestic disturbance.'),
('RAH',5,'ADVERSE',NULL,NULL,'Concerns about children, studies and judgement.'),
('RAH',6,'GOOD',   NULL,NULL,'Victory over rivals, debts reduce, good health.'),
('RAH',7,'ADVERSE',NULL,NULL,'Strain in relationships and partnerships.'),
('RAH',8,'ADVERSE',NULL,NULL,'Sudden events, health caution, avoid risky ventures.'),
('RAH',9,'ADVERSE',NULL,NULL,'Delays in luck, father and mentor related matters.'),
('RAH',10,'GOOD',  NULL,NULL,'Career growth, status and recognition.'),
('RAH',11,'GOOD',  NULL,NULL,'Strong income, network and fulfilment of desires.'),
('RAH',12,'ADVERSE',NULL,NULL,'Expenses, losses, foreign and hidden matters.'),
-- Ketu
('KET',1,'ADVERSE',NULL,NULL,'Detachment, health or identity worries.'),
('KET',2,'ADVERSE',NULL,NULL,'Speech and family strain, financial caution.'),
('KET',3,'GOOD',   NULL,NULL,'Courage and effort are rewarded.'),
('KET',4,'ADVERSE',NULL,NULL,'Mental unrest, home and property worries.'),
('KET',5,'ADVERSE',NULL,NULL,'Concerns about children and studies; spiritual turn.'),
('KET',6,'GOOD',   NULL,NULL,'Overcoming enemies, debts and illness.'),
('KET',7,'ADVERSE',NULL,NULL,'Partnership and marriage friction.'),
('KET',8,'ADVERSE',NULL,NULL,'Sudden changes, health caution.'),
('KET',9,'ADVERSE',NULL,NULL,'Obstacles in fortune and father/mentor matters.'),
('KET',10,'ADVERSE',NULL,NULL,'Career instability or detachment from work.'),
('KET',11,'GOOD',  NULL,NULL,'Gains, spiritual progress and fulfilment.'),
('KET',12,'MIXED', NULL,NULL,'Expenses but spiritual liberation; good for retreats.');

-- ---------------------------------------------------------------------
-- Views
-- ---------------------------------------------------------------------
-- Where is each planet right now?
CREATE VIEW v_current_transits AS
SELECT p.planet_code, pl.name_en AS planet_en, pl.name_ta AS planet_ta,
       p.rasi_no, r.name_en AS rasi_en, r.name_ta AS rasi_ta,
       p.start_at, p.end_at
FROM transit_periods p
JOIN planets pl ON pl.code = p.planet_code
JOIN rasis   r  ON r.rasi_no = p.rasi_no
WHERE p.start_at <= now() AND (p.end_at IS NULL OR p.end_at > now());

-- Alerts whose notify window is open now
CREATE VIEW v_upcoming_alerts AS
SELECT e.*, (e.event_at::date - CURRENT_DATE) AS days_to_event
FROM transit_events e
WHERE e.event_at >= now()
  AND e.event_at - (e.alert_lead_days || ' days')::interval <= now();

-- Transit impact for every natal Moon rasi (join on moon_rasi_no)
CREATE VIEW v_rasi_transit_impact AS
SELECT m.rasi_no AS moon_rasi_no, m.name_ta AS moon_rasi_ta,
       p.planet_code, p.rasi_no AS transit_rasi_no, p.start_at, p.end_at,
       ((p.rasi_no - m.rasi_no + 12) % 12) + 1 AS house_no,
       g.nature, g.phase_name_en, g.phase_name_ta, g.summary_en
FROM transit_periods p
CROSS JOIN rasis m
JOIN gochara_effects g
  ON g.planet_code = p.planet_code
 AND g.house_no = ((p.rasi_no - m.rasi_no + 12) % 12) + 1;

COMMIT;

-- =====================================================================
-- USAGE EXAMPLES
-- =====================================================================
-- 1) Alerts to push now:
--    SELECT * FROM v_upcoming_alerts ORDER BY event_at;
--
-- 2) Next 12 months of major alerts:
--    SELECT event_at, title_en, title_ta FROM transit_events
--    WHERE is_major AND event_at BETWEEN now() AND now() + interval '12 months'
--    ORDER BY event_at;
--
-- 3) Search (English or Tamil):
--    SELECT * FROM transit_events
--    WHERE to_tsvector('simple', coalesce(title_en,'')||' '||coalesce(title_ta,'')||' '||coalesce(description_en,''))
--          @@ plainto_tsquery('simple', 'rahu');
--
-- 4) Birth chart: today's transit results for a Moon rasi (e.g. Dhanusu = 9):
--    SELECT planet_code, house_no, nature, phase_name_ta, summary_en
--    FROM v_rasi_transit_impact
--    WHERE moon_rasi_no = 9 AND start_at <= now() AND (end_at IS NULL OR end_at > now());
--
-- 5) Transit on any date (e.g. user's custom date):
--    SELECT * FROM transit_periods
--    WHERE planet_code = 'SAT' AND start_at <= '2027-07-01' AND (end_at IS NULL OR end_at > '2027-07-01');
-- =====================================================================
