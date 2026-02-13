
DROP PROCEDURE IF EXISTS update_images_changed_from_card_images
$$
CREATE PROCEDURE update_images_changed_from_card_images(IN card_image_id_in INT UNSIGNED)
BEGIN
	#	This could be done directly in the trigger, but this procedure exists for consistency.
	#	Since we have other similar procedures for other tables, we will use the same structure.
	CALL create_cumulus_queue_image_data_changed(card_images_id);
END;
$$

