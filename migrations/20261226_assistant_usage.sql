-- How many questions each member asked the page assistant, to limit cost. No question or
-- answer is stored. Only creates one new table; nothing existing is changed. Safe to run again.

CREATE TABLE IF NOT EXISTS assistant_usage (
  phone varchar(20) NOT NULL,
  day date NOT NULL,
  used int unsigned NOT NULL DEFAULT 0,
  minute_no int unsigned NOT NULL DEFAULT 0,
  minute_used int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (phone, day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
