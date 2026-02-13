DROP PROCEDURE IF EXISTS create_cumulus_queue_image_data_changed
$$
CREATE PROCEDURE create_cumulus_queue_image_data_changed(IN card_image_id INT UNSIGNED)
BEGIN
	DECLARE card_images_image_name TEXT DEFAULT '';
	
	SELECT image_name
	INTO card_images_image_name
	FROM card_images
	WHERE id = card_image_id;
	
	INSERT INTO cumulus_queue.import_dump
		(image_name, action)
		VALUES
		(card_images_image_name, 'image_data_changed');
END;
$$
