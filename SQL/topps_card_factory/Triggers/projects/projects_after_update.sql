DROP TRIGGER IF EXISTS projects_after_update;
DELIMITER //
CREATE TRIGGER projects_after_update
	AFTER UPDATE ON projects
FOR EACH ROW
BEGIN
	#update image names if project code changes
	IF OLD.code != NEW.code THEN
		CALL update_image_names_from_projects(NEW.id);
	END IF;
	
	#update image data if anything changes that affects image data
	IF OLD.code != NEW.code	
	OR OLD.name != NEW.name THEN
		CALL update_images_changed_from_projects(NEW.id);
	END IF;

	#update image names if project status changes
	IF OLD.active != NEW.active THEN
		CALL update_images_changed_from_project_status(NEW.id, NEW.active);
	END IF;
END;
//
DELIMITER ;