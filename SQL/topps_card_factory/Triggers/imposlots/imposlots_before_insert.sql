delimiter |
CREATE DEFINER=`rexuser`@`%` TRIGGER imposlots_before_insert
	BEFORE INSERT ON `imposlots` FOR EACH ROW
BEGIN
	-- need to cast twice to avoid cast warning when trying to set a variable
	IF CAST(NEW.rdmname AS UNSIGNED) > 0 THEN
		SET NEW.card_panel_id = CAST(NEW.rdmname AS UNSIGNED);
	ELSE 
		SET NEW.card_panel_id = NULL;
	END IF;
END
|
delimiter ;
