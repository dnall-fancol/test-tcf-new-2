DROP TRIGGER IF EXISTS card_subjects_after_update
$$
CREATE TRIGGER card_subjects_after_update
	AFTER UPDATE ON card_subjects
FOR EACH ROW
BEGIN
	#only attempt to update images if this is a first plate subject
	IF NEW.plate_number = 1 THEN
		#update image data if anything changes that affects image data
		IF OLD.card_panel_id != NEW.card_panel_id	
		OR OLD.subject_number != NEW.subject_number 
		OR OLD.card_number != NEW.card_number 
		OR OLD.first_name != NEW.first_name 
		OR OLD.last_name != NEW.last_name 
		OR OLD.team != NEW.team THEN
			CALL update_images_changed_from_card_subjects(NEW.id);
		END IF;
	END IF;
END;
$$
