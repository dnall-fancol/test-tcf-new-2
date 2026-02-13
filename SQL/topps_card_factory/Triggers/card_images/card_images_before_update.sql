
DROP TRIGGER IF EXISTS card_images_before_update
$$
CREATE TRIGGER card_images_before_update
	BEFORE UPDATE ON card_images
	FOR EACH ROW
BEGIN
   SET NEW.image_name = get_card_image_name(NEW.card_panel_id, NEW.card_panel_side, NEW.image_position);

   # Enable the flag if the PU image has changed (to another PU) OR is new.
   # Disable the flag if a PU is completely removed.
   IF CHAR_LENGTH(NEW.pickup_image) THEN
      IF NEW.pickup_image <> OLD.pickup_image THEN
         SET
            NEW.pickup_image_changed = 1,
            NEW.pickup_image_changed_dt = NOW();
      END IF;
   ELSEIF NEW.pickup_image_changed = 1 THEN
      SET NEW.pickup_image_changed = 0;
   END IF;
END;
$$

