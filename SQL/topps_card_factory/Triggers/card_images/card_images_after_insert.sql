DROP TRIGGER IF EXISTS card_images_after_insert
$$
CREATE TRIGGER card_images_after_insert
	AFTER INSERT ON card_images
	FOR EACH ROW
BEGIN
   CALL set_card_panels_cropster_hide(NEW.card_panel_id, NEW.card_panel_side);
   CALL set_card_panels_cropster_lock(NEW.card_panel_id, NEW.card_panel_side);
   CALL create_cumulus_queue_image_record_inserted(NEW.id);
END;
$$
