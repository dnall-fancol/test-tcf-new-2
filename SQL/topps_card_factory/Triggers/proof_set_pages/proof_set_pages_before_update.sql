DROP TRIGGER IF EXISTS proof_set_pages_before_update
$$
CREATE TRIGGER proof_set_pages_before_update
	BEFORE UPDATE ON proof_set_pages
FOR EACH ROW
BEGIN
   DECLARE pst INTEGER; # Used to test if rdm_file_status should be updated.. certain types need to be filtered
   DECLARE monitor_published INTEGER; # Depending on the cps status, update rdm_file_status column

   # Update rdm_file_status with the latest info for the updated cps
   IF NEW.status='R' THEN
       SET monitor_published=0;
   ELSE
       SET monitor_published=1;
   END IF;
   SET pst = (SELECT proof_set_type FROM proof_sets WHERE id=NEW.proof_set_id);
   IF pst <> 4 THEN
       UPDATE rdm_file_status
       SET
           current_proof_set_page_status=NEW.status,
           current_proof_set_id=NEW.proof_set_id,
           proof_set_page_version=NEW.version,
           monitor_proof_published=monitor_published
           WHERE
               project_code=NEW.project_code
               AND topps_card_id=NEW.topps_card_id
               AND card_panel_code=NEW.card_panel_code
               AND card_panel_side=NEW.card_panel_side
               AND alternate=NEW.alternate
               AND common=NEW.common;
   END IF;
   # End rdm_file_status update

   # If one of the unique identifiers of the cps has changed, we need to get the new panel id
   IF NEW.project_code <> OLD.project_code OR NEW.topps_card_id <> OLD.topps_card_id OR NEW.card_panel_code <> OLD.card_panel_code THEN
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
   END IF;
   # End get new panel id

   # If the panel id or side on this record has changed, we need to also update the annotations
   IF NEW.card_panel_id <> OLD.card_panel_id OR NEW.card_panel_side <> OLD.card_panel_side THEN
       UPDATE proof_set_page_annotations pspa SET pspa.card_panel_id=NEW.card_panel_id, pspa.card_panel_side=NEW.card_panel_side WHERE pspa.proof_set_page_id=NEW.id;
   END IF;
   # End update annotations
END;
$$
