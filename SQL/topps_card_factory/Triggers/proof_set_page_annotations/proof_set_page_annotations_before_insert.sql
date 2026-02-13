DROP TRIGGER IF EXISTS proof_set_page_annotations_before_insert
$$
CREATE TRIGGER proof_set_page_annotations_before_insert
	BEFORE INSERT ON proof_set_page_annotations
FOR EACH ROW
BEGIN
   DECLARE cp_id_ INT;
   DECLARE side_ VARCHAR(1);
   DECLARE is_blank_ INT;
   IF NEW.proof_set_page_id IS NOT NULL THEN
       SELECT 
           psp.card_panel_id,
           psp.card_panel_side,
           psp.is_blank
       INTO
           cp_id_,
           side_,
           is_blank_
       FROM proof_set_pages psp
       WHERE psp.id = NEW.proof_set_page_id;

       SET
           NEW.card_panel_id = cp_id_,
           NEW.card_panel_side = side_,
           NEW.force_close = is_blank_;
   END IF;
END;
$$