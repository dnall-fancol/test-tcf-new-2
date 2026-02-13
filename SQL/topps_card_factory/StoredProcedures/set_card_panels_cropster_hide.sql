DROP PROCEDURE IF EXISTS set_card_panels_cropster_hide
$$
CREATE DEFINER=`rexuser`@`XMPIE` PROCEDURE `set_card_panels_cropster_hide`(IN card_panel_id_in INT UNSIGNED, IN card_panel_side_in CHAR(1))
BEGIN
   DECLARE num_not_hidden INT DEFAULT 0;
   
   SELECT COUNT(*) 
   INTO num_not_hidden
   FROM card_images 
   WHERE card_panel_id = card_panel_id_in
   AND card_panel_side = card_panel_side_in 
   AND hide_from_cropster = 0;
   
   IF num_not_hidden > 0 THEN
       IF card_panel_side_in = 'F' THEN
           UPDATE card_panels 
           SET cropster_hide_front = 0 
           WHERE id = card_panel_id_in;
       ELSE
           UPDATE card_panels 
           SET cropster_hide_back = 0 
           WHERE id = card_panel_id_in;
       END IF;
   ELSE
       IF card_panel_side_in = 'F' THEN
           UPDATE card_panels 
           SET cropster_hide_front = 1 
           WHERE id = card_panel_id_in;
       ELSE
           UPDATE card_panels 
           SET cropster_hide_back = 1 
           WHERE id = card_panel_id_in;
       END IF;
   END IF;
END;
$$
