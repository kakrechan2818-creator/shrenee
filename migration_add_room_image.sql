-- Run once in phpMyAdmin for an existing shrenee_db database.
ALTER TABLE `rooms`
  ADD COLUMN `image` varchar(255) DEFAULT NULL;
