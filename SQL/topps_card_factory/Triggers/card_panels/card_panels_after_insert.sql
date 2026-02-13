DROP TRIGGER IF EXISTS card_panels_after_insert
$$
CREATE TRIGGER card_panels_after_insert
	AFTER INSERT ON card_panels
FOR EACH ROW
BEGIN
	CALL sync_card_variables_for_card_panel(NEW.id);	
END;
$$