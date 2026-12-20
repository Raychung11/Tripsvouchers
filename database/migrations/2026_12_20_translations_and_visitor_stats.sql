-- Voucher Goodie — database update, 20 Dec 2026
--
-- Adds two NEW tables. It drops nothing, renames nothing and does not
-- change any existing table or row. Safe to run more than once.
--
--   campaign_translations  campaign description + terms in BM / EN / CN
--   campaign_daily_stats   per campaign, per day, per traffic source:
--                          page views, claim-form opens and claims.
--                          Counts only: no phone numbers, names, IPs or
--                          cookies are stored.
--
-- Run on Hostinger:  mysql <database> < database/migrations/2026_12_20_translations_and_visitor_stats.sql

CREATE TABLE IF NOT EXISTS campaign_translations (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  campaign_id  BIGINT UNSIGNED NOT NULL,
  lang         CHAR(2) NOT NULL,                     -- ms, en, zh
  description  TEXT NULL,
  terms        TEXT NULL,
  source       ENUM('ai','admin') NOT NULL DEFAULT 'admin',
  source_hash  CHAR(40) NULL,                        -- sha1 of the original text it was made from
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_campaign_lang (campaign_id, lang),
  CONSTRAINT fk_ct_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campaign_daily_stats (
  campaign_id  BIGINT UNSIGNED NOT NULL,
  day          DATE NOT NULL,
  source       VARCHAR(20) NOT NULL,                 -- guide, poster, share, search, social, direct, site, pwa, other
  views        INT UNSIGNED NOT NULL DEFAULT 0,
  form_views   INT UNSIGNED NOT NULL DEFAULT 0,
  claims       INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (campaign_id, day, source),
  KEY idx_cds_day (day),
  CONSTRAINT fk_cds_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
