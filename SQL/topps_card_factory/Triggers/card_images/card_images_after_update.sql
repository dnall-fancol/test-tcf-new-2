
DROP TRIGGER IF EXISTS card_images_after_update
$$
CREATE TRIGGER card_images_after_update
	AFTER UPDATE ON card_images
	FOR EACH ROW
BEGIN
   IF OLD.hide_from_cropster != NEW.hide_from_cropster 
   OR OLD.card_panel_id != NEW.card_panel_id 
   OR OLD.card_panel_side != NEW.card_panel_side
   THEN
       CALL set_card_panels_cropster_hide(NEW.card_panel_id, NEW.card_panel_side);
   END IF;
   IF OLD.card_panel_id != NEW.card_panel_id THEN
       CALL set_card_panels_cropster_hide(OLD.card_panel_id, NEW.card_panel_side);
   END IF;
   IF OLD.card_panel_side != NEW.card_panel_side THEN
       CALL set_card_panels_cropster_hide(NEW.card_panel_id, OLD.card_panel_side);
   END IF;
   
   IF OLD.locked_for_retouching != NEW.locked_for_retouching 
   OR OLD.hide_from_cropster != NEW.hide_from_cropster 
   OR OLD.card_panel_id != NEW.card_panel_id 
   OR OLD.card_panel_side != NEW.card_panel_side
   THEN
       CALL set_card_panels_cropster_lock(NEW.card_panel_id, NEW.card_panel_side);
   END IF;
   IF OLD.card_panel_id != NEW.card_panel_id THEN
       CALL set_card_panels_cropster_lock(OLD.card_panel_id, NEW.card_panel_side);
   END IF;
   IF OLD.card_panel_side != NEW.card_panel_side THEN
       CALL set_card_panels_cropster_lock(NEW.card_panel_id, OLD.card_panel_side);
   END IF;

	#let cumulus know that an image name has changed
   	IF (OLD.image_name != NEW.image_name) 
		AND (INSTR(OLD.image_name, '*') < 0) 
		AND (INSTR(NEW.image_name, '*') < 0) THEN
		CALL create_cumulus_queue_image_name_changed(OLD.image_name, NEW.image_name);
	END IF;

	#let cumulus know if pickup data has changed
	IF (OLD.pickup_image != NEW.pickup_image) THEN
		CALL create_cumulus_queue_image_data_changed(NEW.id);
	END IF;
END;
$$

