DROP TRIGGER IF EXISTS subset_images_after_update
DELIMITER //
CREATE TRIGGER subset_images_after_update
	AFTER UPDATE ON subset_images
FOR EACH ROW
BEGIN
		#update image data if anything changes that affects image data
		IF OLD.subset_panel_id != NEW.subset_panel_id	
		OR OLD.panel_side != NEW.panel_side 
		OR OLD.image_position != NEW.image_position 
		OR OLD.subject_number != NEW.subject_number THEN
			CALL update_images_changed_from_subset_images(NEW.id);
		END IF;
END;
//
DELIMITER ;