DROP TRIGGER IF EXISTS `assets_after_insert`;
DELIMITER //
CREATE TRIGGER `assets_after_insert` AFTER INSERT ON `cudbm_assetrecords`
 FOR EACH ROW BEGIN
	#Version History = FID_47656e49
   CALL parse_asset_version_history(NEW.FID_47656e49, NEW.RECORD_ID, NEW.FID_47656e35, NEW.FID_47656e51, NEW.FID_47656e4d);
END
//
DELIMITER ;