DROP TRIGGER IF EXISTS card_images_before_insert
$$
CREATE TRIGGER card_images_before_insert
	BEFORE INSERT ON card_images
	FOR EACH ROW
BEGIN
   SET NEW.image_name = get_card_image_name(NEW.card_panel_id, NEW.card_panel_side, NEW.image_position);
END;
$$