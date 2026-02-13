DROP PROCEDURE IF EXISTS update_image_names_from_projects
$$
CREATE PROCEDURE update_image_names_from_projects(IN project_id_in INT UNSIGNED)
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
		INNER JOIN cards ON cards.id = card_panels.card_id
		INNER JOIN subsets ON subsets.id = cards.subset_id
		INNER JOIN components ON components.id = subsets.component_id
		INNER JOIN projects ON projects.id = components.project_id
		WHERE cards.active
		AND projects.id = project_id_in;
		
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
