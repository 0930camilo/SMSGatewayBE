-- Run once after backing up db_proysmsgateway.
-- The legacy table has no administrator mapping, so preserve it and require
-- devices to register again before they can send administrator-specific SMS.
RENAME TABLE `fcm_tokens` TO `fcm_tokens_legacy`;

CREATE TABLE `fcm_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `administrador_id` bigint(20) unsigned NOT NULL,
  `sms_code` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fcm_token` varchar(1000) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `phone_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fcm_token` (`fcm_token`),
  KEY `idx_sms_code` (`sms_code`),
  KEY `idx_administrador_active` (`administrador_id`,`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
