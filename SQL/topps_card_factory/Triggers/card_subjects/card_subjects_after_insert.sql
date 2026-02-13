DROP TRIGGER IF EXISTS card_subjects_after_insert
$$
CREATE TRIGGER card_subjects_after_insert
	AFTER INSERT ON card_subjects
FOR EACH ROW
BEGIN
	#only attempt to update images if this is a first plate subject
	IF NEW.plate_number = 1 THEN
		CALL update_images_changed_from_card_subjects(NEW.id);
	END IF;
END;
$$
