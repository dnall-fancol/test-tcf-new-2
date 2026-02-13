DROP TRIGGER IF EXISTS `assets_after_delete`;
DELIMITER //
CREATE TRIGGER `assets_after_delete` AFTER DELETE ON `cudbm_assetrecords`
 FOR EACH ROW BEGIN
	DELETE FROM image_billing WHERE RECORD_ID = OLD.RECORD_ID;
	DELETE FROM image_version_history WHERE RECORD_ID = OLD.RECORD_ID;
END
//
DELIMITER ;