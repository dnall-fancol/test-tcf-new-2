
DROP PROCEDURE IF EXISTS update_images_changed_from_card_subjects
$$
CREATE PROCEDURE update_images_changed_from_card_subjects(IN card_subject_id_in INT UNSIGNED)
BEGIN
	DECLARE card_images_id INT DEFAULT 0;

    DECLARE done BOOL DEFAULT FALSE;
	
	DECLARE cur1
		CURSOR FOR
		SELECT card_images.id
		FROM card_images
		INNER JOIN card_subjects ON card_subjects.card_panel_id = card_images.card_panel_id
								AND card_subjects.subject_number = card_images.card_subject_number 
		WHERE card_subjects.id = card_subject_id_in;
		
	DECLARE
        CONTINUE HANDLER FOR
        SQLSTATE '02000'
            SET done = TRUE;

    OPEN cur1;

    myLoop: LOOP
        FETCH cur1 INTO card_images_id;

        IF done THEN
            CLOSE cur1;
            LEAVE myLoop;
        END IF;
		
		CALL create_cumulus_queue_image_data_changed(card_images_id);

    END LOOP;		

END;
$$

