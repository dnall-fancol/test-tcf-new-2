DROP TRIGGER IF EXISTS proof_set_pages_after_insert;
DELIMITER //
CREATE TRIGGER proof_set_pages_after_insert
	AFTER INSERT ON proof_set_pages
FOR EACH ROW
BEGIN

	DECLARE pbb BOOLEAN;	-- proof by board

	-- If this is the first page being added
	IF NEW.page_number = 1 THEN
		-- get proof by board value
		SELECT subsets.proof_by_board 
		INTO pbb
		FROM cards 
		INNER JOIN subsets ON subsets.id = cards.subset_id
		INNER JOIN components ON components.id = subsets.component_id
		INNER JOIN projects ON projects.id = components.project_id
		WHERE cards.active 
		AND cards.topps_card_id = NEW.topps_card_id
		AND projects.code = NEW.project_code;
		
		IF pbb = 0 THEN
			-- If NOT proof by board, then set proof set type to 'subset' if it is currently 'board'.
			UPDATE proof_sets 
			SET proof_set_type = 1 
			WHERE proof_set_type = 2 
			AND id = NEW.proof_set_id;
		ELSE
			-- If proof by board, then set proof set typt to 'board' if it is currently 'subset'.
			UPDATE proof_sets 
			SET proof_set_type = 2 
			WHERE proof_set_type = 1 
			AND id = NEW.proof_set_id;
		END IF;
	END IF;

END;
//
DELIMITER ;