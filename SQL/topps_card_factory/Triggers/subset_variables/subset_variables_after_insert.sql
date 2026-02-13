DROP TRIGGER IF EXISTS subset_variables_after_insert;
DELIMITER //
CREATE TRIGGER subset_variables_after_insert
	AFTER INSERT ON subset_variables
FOR EACH ROW BEGIN
	CALL update_subset_panel_variables_not_required(NEW.subset_panel_id);
END
//
DELIMITER ;