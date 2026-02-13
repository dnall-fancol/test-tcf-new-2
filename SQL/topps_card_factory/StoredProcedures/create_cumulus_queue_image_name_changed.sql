DROP PROCEDURE IF EXISTS create_cumulus_queue_image_name_changed
$$
CREATE PROCEDURE create_cumulus_queue_image_name_changed(IN old_image_name TEXT, IN new_image_name TEXT)
BEGIN
	INSERT INTO cumulus_queue.import_dump
		(image_name, action, last_message)
		VALUES
		(old_image_name, 'image_name_changed', new_image_name);
END;
$$
