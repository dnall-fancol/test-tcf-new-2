DROP TRIGGER IF EXISTS subset_images_after_insert
DELIMITER //
CREATE TRIGGER subset_images_after_insert
	AFTER INSERT ON subset_images
FOR EACH ROW
BEGIN
	CALL update_images_changed_from_subset_images(NEW.id);
END;
//
DELIMITER ;