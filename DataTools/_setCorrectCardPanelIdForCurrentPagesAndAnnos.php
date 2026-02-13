<?php

die('Implemented. Do not run again.');

//require_once('../includes/config.inc.php');

//////////////////////////////////////
// After the columns are setup update existing records with the correct card_panel_id / card_panel_side
// on both proof_set_pages and proof_set_page_annotations
// !!!!!! do it before adding the triggers !!!!!!
//////////////////////////////////////

mysql_query("UPDATE proof_set_pages psp
             INNER JOIN projects pr ON psp.project_code = pr.code
             INNER JOIN components co ON pr.id = co.project_id
             INNER JOIN subsets su ON co.id = su.component_id
             INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                         AND psp.card_panel_code = sp.panel_code
             INNER JOIN cards ca ON su.id = ca.subset_id
                                 AND psp.topps_card_id = ca.topps_card_id
             INNER JOIN card_panels cp ON ca.id = cp.card_id
                                       AND sp.id = cp.subset_panel_id
             SET psp.card_panel_id = cp.id");

mysql_query("UPDATE proof_set_page_annotations pspa
             INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
             SET pspa.card_panel_id = psp.card_panel_id, pspa.card_panel_side = psp.card_panel_side");

//////////////////////////////////////
// proof_set_pages INSERT trigger
// set delimeter to // in php myadmin
//////////////////////////////////////

$psp_t_insert = "

CREATE TRIGGER `proof_set_pages_before_insert`
BEFORE INSERT ON `proof_set_pages`
FOR EACH ROW
    BEGIN
        DECLARE pst INTEGER; # Used to update rdm_file_status without including licensor proofs

        # Update rdm_file_status with the latest info for the new cps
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
        # End rdm_file_status update

        # Get the panel id from CF and set to new row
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
                                 WHERE NEW.project_code = pr.code);
        # End get panel id
    END;

";

//////////////////////////////////////
// proof_set_pages UPDATE trigger
// if the card_panel_id ever gets updated on the page, it also needs to change on the annotation
// make sure to change the delimeter when creating this from ; to something like //
//////////////////////////////////////

$psp_t_update = "

CREATE TRIGGER `proof_set_pages_before_update`
BEFORE UPDATE ON `proof_set_pages`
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
                                 WHERE NEW.project_code = pr.code);
    END IF;
    # End get new panel id

    # If the panel id or side on this record has changed, we need to also update the annotations
    IF NEW.card_panel_id <> OLD.card_panel_id OR NEW.card_panel_side <> OLD.card_panel_side THEN
        UPDATE proof_set_page_annotations pspa SET pspa.card_panel_id=NEW.card_panel_id, pspa.card_panel_side=NEW.card_panel_side WHERE pspa.proof_set_page_id=NEW.id;
    END IF;
    # End update annotations
END;

";

//////////////////////////////////////
// proof_set_page_annotations INSERT trigger
// we need to get the card_panel_id / side from the page
// it's going to be faster than having to do an extra select for the page in the code, and then the insert
// delimeter // in phpmyadmin
//////////////////////////////////////

$pspa_t_insert = "

CREATE TRIGGER `proof_set_page_annotations_before_insert` BEFORE INSERT ON `proof_set_page_annotations`
FOR EACH ROW
BEGIN
    IF NEW.proof_set_page_id IS NOT NULL THEN
        SET
            NEW.card_panel_id = (SELECT psp.card_panel_id
                                 FROM proof_set_pages psp
                                 WHERE psp.id = NEW.proof_set_page_id),
            NEW.card_panel_side = (SELECT psp.card_panel_side
                                 FROM proof_set_pages psp
                                 WHERE psp.id = NEW.proof_set_page_id);
    END IF;
END;
";

//////////////////////////////////////
// proof_set_page_annotations UPDATE trigger
// if the proof_set_page_id changes, we need to get the card_panel_id / side from the page
// delimeter // in phpmyadmin
//////////////////////////////////////

$pspa_t_update = "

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
";

?>