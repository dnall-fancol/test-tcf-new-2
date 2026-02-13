DROP TRIGGER IF EXISTS `assets_after_insert`;
DELIMITER //
CREATE TRIGGER `assets_after_insert` AFTER INSERT ON `cudbm_assetrecords`
 FOR EACH ROW BEGIN
   #Version History = FID_464654c2
   #Project Code = FID_464654d2
   #Subset Name = FID_464654cf
   #Image Name = FID_464654bb
   CALL parse_asset_version_history(NEW.FID_464654c2, NEW.RECORD_ID, NEW.FID_464654d2, NEW.FID_464654cf, NEW.FID_464654bb);
END
//
DELIMITER ;