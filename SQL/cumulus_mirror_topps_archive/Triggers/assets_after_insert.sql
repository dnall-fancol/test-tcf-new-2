DROP TRIGGER IF EXISTS `assets_after_insert`;
DELIMITER //
CREATE TRIGGER `assets_after_insert` AFTER INSERT ON `cudbm_assetrecords`
 FOR EACH ROW BEGIN
	#Version History = FID_47656e4c
   CALL parse_asset_version_history(NEW.FID_47656e4c, NEW.RECORD_ID, NEW.FID_47656e43, NEW.FID_47656e37, NEW.FID_47656e53);
END
//
DELIMITER ;
