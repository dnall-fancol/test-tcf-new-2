DROP TRIGGER IF EXISTS components_after_update
$$
CREATE TRIGGER components_after_update
	AFTER UPDATE ON components
FOR EACH ROW
BEGIN
	#update image names if project id changes
	IF OLD.project_id != NEW.project_id THEN
		CALL update_image_names_from_components(NEW.id);
	END IF;
	
	#update image data if anything changes that affects image data
	IF OLD.project_id != NEW.project_id	
	OR OLD.name != NEW.name THEN
		CALL update_images_changed_from_components(NEW.id);
	END IF;
END;
$$
