CREATE TABLE tx_sitechatbot_doc (
  uid int unsigned NOT NULL auto_increment,
  page_id int unsigned NOT NULL DEFAULT '0',
  sys_language_uid int NOT NULL DEFAULT '0',
  title varchar(255) NOT NULL DEFAULT '',
  slug varchar(255) NOT NULL DEFAULT '',
  url varchar(2048) NOT NULL DEFAULT '',
  content_hash char(40) NOT NULL DEFAULT '',
  last_indexed int unsigned NOT NULL DEFAULT '0',
  page_tstamp int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (uid),
  UNIQUE KEY uniq_page_lang (page_id, sys_language_uid)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4;

CREATE TABLE tx_sitechatbot_chunk (
  uid int unsigned NOT NULL auto_increment,
  doc_uid int unsigned NOT NULL DEFAULT '0',
  chunk_index int unsigned NOT NULL DEFAULT '0',
  content longtext,
  content_hash char(40) NOT NULL DEFAULT '',
  tokens_estimate int unsigned NOT NULL DEFAULT '0',
  meta json NULL,
  PRIMARY KEY (uid),
  KEY idx_doc (doc_uid),
  FULLTEXT KEY ft_content (content)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4;

CREATE TABLE tx_sitechatbot_log (
  uid int unsigned NOT NULL auto_increment,
  tstamp int unsigned NOT NULL DEFAULT '0',
  ip_hash char(40) NOT NULL DEFAULT '',
  question text,
  answer longtext,
  sources json NULL,
  PRIMARY KEY (uid)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4;
