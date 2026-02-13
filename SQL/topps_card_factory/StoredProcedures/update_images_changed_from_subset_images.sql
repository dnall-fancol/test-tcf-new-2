
DROP PROCEDURE IF EXISTS update_images_changed_from_subset_images
DELIMITER //
CREATE PROCEDURE update_images_changed_from_subset_images(IN subset_image_id_in INT UNSIGNED)
BEGIN
	DECLARE card_images_id INT DEFAULT 0;

    DECLARE done BOOL DEFAULT FALSE;
	
	DECLARE cur1
		CURSOR FOR
		SELECT card_images.id
		FROM card_images
		INNER JOIN subset_images ON subset_images.panel_side = card_images.card_panel_side
								AND subset_images.image_position = card_images.image_position
								AND subset_images.subject_number = card_images.card_subject_number
		INNER JOIN card_panels ON card_panels.subset_panel_id = subset_images.subset_panel_id
								AND card_panels.id = card_images.card_panel_id
		WHERE subset_images.id = subset_image_id_in;
		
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
//
DELIMITER ;

