DROP PROCEDURE IF EXISTS set_card_panels_cropster_lock
$$
CREATE DEFINER=`rexuser`@`XMPIE` PROCEDURE `set_card_panels_cropster_lock`(IN card_panel_id_in INT UNSIGNED, IN card_panel_side_in CHAR(1))
BEGIN
   DECLARE num_not_locked INT DEFAULT 0;
   
   SELECT COUNT(*) 
   INTO num_not_locked
   FROM card_images 
   WHERE card_panel_id = card_panel_id_in
   AND card_panel_side = card_panel_side_in 
   AND locked_for_retouching = 0
   AND hide_from_cropster = 0;
   
   IF num_not_locked > 0 THEN
       IF card_panel_side_in = 'F' THEN
           UPDATE card_panels 
           SET cropster_lock_front = 0 
           WHERE id = card_panel_id_in;
       ELSE
           UPDATE card_panels 
           SET cropster_lock_back = 0 
           WHERE id = card_panel_id_in;
       END IF;
   ELSE
       IF card_panel_side_in = 'F' THEN
           UPDATE card_panels 
           SET cropster_lock_front = 1 
           WHERE id = card_panel_id_in;
       ELSE
           UPDATE card_panels 
           SET cropster_lock_back = 1 
           WHERE id = card_panel_id_in;
       END IF;
   END IF;
END;
$$

