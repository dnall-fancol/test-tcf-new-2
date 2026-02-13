DROP TRIGGER IF EXISTS cards_before_update
$$
CREATE TRIGGER cards_before_update
	BEFORE UPDATE ON cards
FOR EACH ROW
BEGIN

	IF OLD.active != NEW.active THEN
	   if new.active=1 then
		   update rdm_file_status set rdm_deactived=0 where topps_card_id=old.topps_card_id and subset_id=old.subset_id;
	   elseif new.active=0 then
		   update rdm_file_status set rdm_deactived=1 where topps_card_id=old.topps_card_id and subset_id=old.subset_id;
	   end if;

	   insert into _his_cards (card_id,dt_updated,subset_id,topps_card_id,active,updated_by) 
	   values (old.id, old.dt_updated,old.subset_id,old.topps_card_id,old.active,old.updated_by);
	END IF;

END;
$$