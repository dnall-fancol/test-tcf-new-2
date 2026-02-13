DROP TRIGGER IF EXISTS proof_set_pages_before_insert;
DELIMITER //
CREATE TRIGGER proof_set_pages_before_insert
	BEFORE INSERT ON proof_set_pages
FOR EACH ROW
BEGIN
       DECLARE pst INTEGER; # Used to update rdm_file_status without including licensor proofs
	   
	   -- Set common value to 1 if card_panel_id is NULL and topps_card_id starts with 95 and has length 4
	   IF NEW.card_panel_id IS NULL 
	   AND LENGTH(NEW.topps_card_id) = 4
	   AND SUBSTR(NEW.topps_card_id, 1, 2) = '95' 
	   THEN
			SET NEW.common = 1;
	   END IF;	   
	   -- End set common value

       -- Update rdm_file_status with the latest info for the new cps
       SET pst = (SELECT proof_set_type FROM proof_sets WHERE id=NEW.proof_set_id);
       IF pst <> 4 THEN
           UPDATE rdm_file_status
           SET
               current_proof_set_page_status=NEW.status,
               current_proof_set_id=NEW.proof_set_id,
               proof_set_page_version=NEW.version
               WHERE
                   project_code=NEW.project_code
                   AND topps_card_id=NEW.topps_card_id
                   AND card_panel_code=NEW.card_panel_code
                   AND card_panel_side=NEW.card_panel_side
                   AND alternate=NEW.alternate
                   AND common=NEW.common;
       END IF;
       -- End rdm_file_status update

       -- Get the panel id from CF and set to new row
       SET NEW.card_panel_id = (SELECT cp.id
                                FROM projects pr
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                                            AND NEW.card_panel_code = sp.panel_code
                                INNER JOIN cards ca ON su.id = ca.subset_id
                                                    AND NEW.topps_card_id = ca.topps_card_id
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                                          AND sp.id = cp.subset_panel_id
                                WHERE NEW.project_code = pr.code
                                ORDER BY ca.active DESC
                                LIMIT 1);
       -- End get panel id
   END;
//
DELIMITER ;