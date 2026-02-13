DROP TRIGGER IF EXISTS card_images_after_delete
$$
CREATE TRIGGER card_images_after_delete
	AFTER DELETE ON card_images
	FOR EACH ROW
BEGIN
   CALL set_card_panels_cropster_hide(OLD.card_panel_id, OLD.card_panel_side);
   CALL set_card_panels_cropster_lock(OLD.card_panel_id, OLD.card_panel_side);
END;
$$

