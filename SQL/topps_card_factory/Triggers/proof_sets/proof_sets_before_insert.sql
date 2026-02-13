DROP TRIGGER IF EXISTS proof_sets_before_insert
$$
CREATE TRIGGER proof_sets_before_insert
	BEFORE INSERT ON proof_sets
FOR EACH ROW
BEGIN
declare x integer;
# if new proof set is imposed update rdm file status table with impo info
if new.proof_set_type=3 then
   if IsNull(new.date_published)  then
       set x = 0;
   else
       set x = 1;
   end if;
   update rdm_file_status set impo_id=new.imposition_id, impo_version=new.imposition_revision , impo_ripped=1, proof_set_published = x where current_proof_set_id= new.id;
end if;
END;
$$