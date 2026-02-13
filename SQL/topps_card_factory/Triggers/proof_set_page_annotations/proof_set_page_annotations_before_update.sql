DROP TRIGGER IF EXISTS proof_set_page_annotations_before_update
$$
CREATE TRIGGER proof_set_page_annotations_before_update
	BEFORE UPDATE ON proof_set_page_annotations
FOR EACH ROW
BEGIN
   # if the proof_set_page_id is changed (annotation is moved) then we need to update the card_panel_id / side
   IF NEW.proof_set_page_id <> OLD.proof_set_page_id AND NEW.proof_set_page_id IS NOT NULL THEN
       SET
           NEW.card_panel_id = (SELECT psp.card_panel_id
                                FROM proof_set_pages psp
                                WHERE psp.id = NEW.proof_set_page_id),
           NEW.card_panel_side = (SELECT psp.card_panel_side
                                FROM proof_set_pages psp
                                WHERE psp.id = NEW.proof_set_page_id);
   END IF;
END;
$$