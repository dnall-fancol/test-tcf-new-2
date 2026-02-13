DROP TRIGGER IF EXISTS subset_panels_after_update
$$
CREATE TRIGGER subset_panels_after_update
	AFTER UPDATE ON subset_panels
FOR EACH ROW
BEGIN
	#update image names if panel_code changes
	IF OLD.panel_code != NEW.panel_code THEN
		CALL update_image_names_from_subset_panels(NEW.id);
	END IF;
	
	#update image data if anything changes that affects image data
	IF OLD.panel_code != NEW.panel_code	
	OR OLD.subset_id != NEW.subset_id THEN
		CALL update_images_changed_from_subset_panels(NEW.id);
	END IF;
END;
$$
