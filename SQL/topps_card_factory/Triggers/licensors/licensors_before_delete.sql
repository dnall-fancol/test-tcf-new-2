DROP TRIGGER IF EXISTS licensors_before_delete
$$
CREATE TRIGGER licensors_before_delete
	BEFORE DELETE ON licensors
FOR EACH ROW
BEGIN 
	insert into _his_licensors
	(licensor_id, dt_published, file_name, published, file_path, assigned_to, project_id, component_id, subset_id, by_board, board, licensor_version, closed,deleted) values (old.id, old.dt_published, old.file_name, old.published, old.file_path, old.assigned_to, old.project_id, old.component_id, old.subset_id, old.by_board, old.board, old.licensor_version, old.closed,1); 
END;
$$