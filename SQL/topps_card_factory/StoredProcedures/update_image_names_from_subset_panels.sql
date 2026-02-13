DROP PROCEDURE IF EXISTS update_image_names_from_subset_panels
$$
CREATE PROCEDURE update_image_names_from_subset_panels(IN subset_panel_id_in INT UNSIGNED)
BEGIN
	DECLARE card_images_id INT DEFAULT 0;
	DECLARE card_images_card_panel_side TEXT DEFAULT '';
	DECLARE card_images_image_position TEXT DEFAULT '';
	DECLARE card_images_image_name TEXT DEFAULT '';

    DECLARE done BOOL DEFAULT FALSE;
	
	DECLARE cur1
		CURSOR FOR
		SELECT card_images.id, card_images.card_panel_side, card_images.image_position
		FROM card_images
		INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
		INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
		WHERE subset_panels.id = subset_panel_id_in;
		
	DECLARE
        CONTINUE HANDLER FOR
        SQLSTATE '02000'
            SET done = TRUE;

    OPEN cur1;

    myLoop: LOOP
        FETCH cur1 INTO card_images_id, card_images_card_panel_side, card_images_image_position;

        IF done THEN
            CLOSE cur1;
            LEAVE myLoop;
        END IF;
		
		SET card_images_image_name = get_card_image_name(card_images_id, card_images_card_panel_side, card_images_image_position);

        UPDATE card_images
			SET image_name = card_images_image_name
			WHERE id = card_images_id;

    END LOOP;		

END;
$$
