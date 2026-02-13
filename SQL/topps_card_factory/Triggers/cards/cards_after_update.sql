DROP TRIGGER IF EXISTS cards_after_update;
DELIMITER //
CREATE TRIGGER cards_after_update
	AFTER UPDATE ON cards
FOR EACH ROW
BEGIN
   DECLARE catalog_name TEXT DEFAULT 'Topps_Production';
   DECLARE project_code TEXT;
   DECLARE image_name TEXT;
   DECLARE action TEXT;
   
   -- only perform this operation if the active flag has changed
   IF OLD.active != NEW.active THEN
       
       -- set the action based on the new active flag value
       IF NEW.active = 0 THEN
           SET action = 'INACTIVE';
       ELSE
           SET action = 'ACTIVE';
       END IF;

       -- get the project code that the card is asscoiated with
       SELECT projects.code
           INTO project_code
           FROM projects 
           INNER JOIN components ON components.project_id = projects.id
           INNER JOIN subsets ON subsets.component_id = components.id
           WHERE subsets.id = NEW.subset_id;
           
       -- build the image_name string from the project code and topps card id
       SET image_name = CONCAT(project_code, '_', NEW.topps_card_id);
       
       -- insert our var values into the cumulus queue
       INSERT INTO cumulus_queue.action_queue
           (`catalog_name`, `image_name`, `action`)
           VALUES
           (catalog_name, image_name, action);
           
   END IF;
   
	-- only update image data if active
	IF NEW.active THEN
		#update image names if topps_card_id changes
		IF OLD.topps_card_id != NEW.topps_card_id THEN
			CALL update_image_names_from_cards(NEW.id);
		END IF;
	END IF;
		
	-- update image data if anything changes that affects image data
	IF OLD.topps_card_id != NEW.topps_card_id	
	OR OLD.subset_id != NEW.subset_id 
	OR OLD.active != NEW.active THEN
		CALL update_images_changed_from_cards(NEW.id);
	END IF;
END
//
DELIMITER ;

