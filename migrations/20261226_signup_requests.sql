-- New members who signed up in the app and say they have paid by UPI, waiting for an admin.
-- Only creates one new table; nothing existing is changed. Run after 20261225_upi_requests.sql.

CREATE TABLE IF NOT EXISTS pkg_signup (
  id int unsigned NOT NULL AUTO_INCREMENT,
  device_key varchar(48) NOT NULL,
  phone varchar(20) NOT NULL,
  name varchar(48) NOT NULL,
  place varchar(20) NOT NULL DEFAULT '',
  packages varchar(200) NOT NULL,
  package_name varchar(200) NOT NULL,
  category_code varchar(20) NOT NULL,
  amount decimal(10,2) NOT NULL,
  utr varchar(20) NOT NULL,
  -- the same value while the request counts; cleared when rejected so it can be sent again
  utr_live varchar(20) DEFAULT NULL,
  device_live varchar(48) DEFAULT NULL,
  phone_live varchar(20) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'sent',
  reason varchar(200) NOT NULL DEFAULT '',
  payment_id int unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  decided_at datetime DEFAULT NULL,
  decided_by varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY utr_live (utr_live),
  UNIQUE KEY device_live (device_live),
  UNIQUE KEY phone_live (phone_live),
  KEY device_key (device_key),
  KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
