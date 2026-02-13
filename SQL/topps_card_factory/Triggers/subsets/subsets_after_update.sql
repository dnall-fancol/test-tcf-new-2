DROP TRIGGER IF EXISTS subsets_after_update
$$
CREATE TRIGGER subsets_after_update
	AFTER UPDATE ON subsets
FOR EACH ROW
BEGIN
	#update image names if component id changes
	#may change project - will only create queue if card_images.image_name changes
	IF OLD.component_id != NEW.component_id THEN
		CALL update_image_names_from_subsets(NEW.id);
	END IF;
	
	#update image data if anything changes that affects image data
	IF OLD.component_id != NEW.component_id	
	OR OLD.name != NEW.name THEN
		CALL update_images_changed_from_subsets(NEW.id);
	END IF;
END;
$$
