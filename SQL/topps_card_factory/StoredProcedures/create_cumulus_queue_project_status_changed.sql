DROP PROCEDURE IF EXISTS create_cumulus_queue_project_status_changed;
DELIMITER //
CREATE DEFINER=`rexuser`@`%` PROCEDURE `create_cumulus_queue_project_status_changed`(IN card_images_image_name TEXT, IN project_status INT UNSIGNED)
BEGIN
	DECLARE message TEXT DEFAULT '';

	SET message = CONCAT('<message><project_active>', project_status, '</project_active></message>');
	
	INSERT INTO cumulus_queue.action_queue
		(catalog_name, image_name, image_ext, action, last_message)
		VALUES
		('Topps_Production', card_images_image_name, '999', 'data_update', message);
END
//
DELIMITER ;
