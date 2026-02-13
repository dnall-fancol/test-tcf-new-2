DROP TRIGGER IF EXISTS subset_variables_after_delete;
DELIMITER //
CREATE TRIGGER subset_variables_after_delete
	AFTER DELETE ON subset_variables
FOR EACH ROW BEGIN
	CALL update_subset_panel_variables_not_required(OLD.subset_panel_id);
END
//
DELIMITER ;