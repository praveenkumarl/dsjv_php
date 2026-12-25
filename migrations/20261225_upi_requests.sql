-- Renewal by UPI: what members say they have paid, waiting for an admin to check.
-- Only creates two new tables; nothing existing is changed. Run after 20261224_packages_payments.sql.

CREATE TABLE IF NOT EXISTS pkg_request (
  id int unsigned NOT NULL AUTO_INCREMENT,
  user_rowid int NOT NULL,
  phone varchar(20) NOT NULL,
  name varchar(48) NOT NULL,
  packages varchar(200) NOT NULL,
  addons varchar(200) NOT NULL DEFAULT '',
  package_name varchar(200) NOT NULL,
  category_code varchar(20) NOT NULL DEFAULT '',
  amount decimal(10,2) NOT NULL,
  utr varchar(20) NOT NULL,
  -- the same reference while it counts; cleared when rejected so it can be sent again
  utr_live varchar(20) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'sent',
  reason varchar(200) NOT NULL DEFAULT '',
  payment_id int unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  decided_at datetime DEFAULT NULL,
  decided_by varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY utr_live (utr_live),
  KEY user_rowid (user_rowid),
  KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pkg_setting (
  name varchar(30) NOT NULL,
  value varchar(200) NOT NULL,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
