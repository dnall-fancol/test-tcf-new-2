DROP PROCEDURE IF EXISTS create_cumulus_queue_image_record_inserted
$$
CREATE PROCEDURE create_cumulus_queue_image_record_inserted(IN card_image_id INT UNSIGNED)
BEGIN
	DECLARE card_images_image_name TEXT DEFAULT '';
	
	#only image records for active cards are considered
	SELECT image_name
	INTO card_images_image_name
	FROM card_images
	INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
	INNER JOIN cards ON cards.id = card_panels.card_id
	WHERE cards.active 
	AND card_images.id = card_image_id;
	
	#check for image name length, as it will be zero if card is not active
	IF LENGTH(card_images_image_name) > 0 THEN
		INSERT INTO cumulus_queue.import_dump
			(image_name, action)
			VALUES
			(card_images_image_name, 'image_new_record');
	END IF;
END;
$$
