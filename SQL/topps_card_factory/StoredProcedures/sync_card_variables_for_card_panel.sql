DROP PROCEDURE IF EXISTS sync_card_variables_for_card_panel
$$
CREATE PROCEDURE sync_card_variables_for_card_panel(IN card_panel_id_in INT UNSIGNED)
BEGIN

	DECLARE subset_variable_id INT DEFAULT 0;
	DECLARE card_var_count INT DEFAULT 0;

    DECLARE done BOOL DEFAULT FALSE;
	
	DECLARE cur1
		CURSOR FOR
		SELECT subset_variables.id
		FROM subset_variables
		INNER JOIN card_panels ON card_panels.subset_panel_id = subset_variables.subset_panel_id
		WHERE card_panels.id = card_panel_id_in;
		
	DECLARE
        CONTINUE HANDLER FOR
        SQLSTATE '02000'
            SET done = TRUE;

    OPEN cur1;

    myLoop: LOOP
        FETCH cur1 INTO subset_variable_id;

        IF done THEN
            CLOSE cur1;
            LEAVE myLoop;
        END IF;
		
		SELECT COUNT(card_variables.id) 
		INTO card_var_count
		FROM card_variables
		WHERE card_variables.card_panel_id = card_panel_id_in
		AND card_variables.subset_variable_id = subset_variable_id;
		
		IF card_var_count <= 0 THEN
			INSERT INTO card_variables (card_panel_id, subset_variable_id)
			VALUES (card_panel_id_in, subset_variable_id);
		END IF;
		

    END LOOP;		

END;
$$

