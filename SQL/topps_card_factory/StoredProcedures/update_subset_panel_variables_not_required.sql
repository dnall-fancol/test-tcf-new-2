DROP PROCEDURE IF EXISTS update_subset_panel_variables_not_required;
DELIMITER //
CREATE PROCEDURE update_subset_panel_variables_not_required(IN subset_panel_id_in INT UNSIGNED)
BEGIN
	DECLARE num_vars_front INT DEFAULT 0;
	DECLARE num_vars_back INT DEFAULT 0;
	DECLARE val_variables_not_required_front INT DEFAULT 0;
	DECLARE val_variables_not_required_back INT DEFAULT 0;
	
	#count non-sourced front variables assigned to the panel
	SELECT COUNT(*)
	INTO num_vars_front 
	FROM subset_variables 
	WHERE on_front 
	AND TRIM(source_table) = ''
	AND subset_panel_id = subset_panel_id_in;
	
	#count non-sourced back variables assigned to the panel
	SELECT COUNT(*)
	INTO num_vars_back 
	FROM subset_variables 
	WHERE on_back 
	AND TRIM(source_table) = ''
	AND subset_panel_id = subset_panel_id_in;

	#if no non-sourced front variables are found, then front variables are not required
	IF num_vars_front = 0 THEN
		SET val_variables_not_required_front = 1;
	END IF;
	
	#if no non-sourced back variables are found, then back variables are not required
	IF num_vars_back = 0 THEN
		SET val_variables_not_required_back = 1;
	END IF;
	
	UPDATE subset_panels 
	SET variables_not_required_front = val_variables_not_required_front,
		variables_not_required_back = val_variables_not_required_back
	WHERE id = subset_panel_id_in;
END
//
DELIMITER ;