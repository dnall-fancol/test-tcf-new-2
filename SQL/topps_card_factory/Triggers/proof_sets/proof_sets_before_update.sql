DROP TRIGGER IF EXISTS proof_sets_before_update
$$
CREATE TRIGGER proof_sets_before_update
	BEFORE UPDATE ON proof_sets
FOR EACH ROW
BEGIN
DECLARE r INTEGER;
DECLARE x INTEGER;

if IsNull(new.date_published) then
   set r=0;
else
   set r=1;
end if;
if IsNull(new.date_checked_in) then
   set x=0;
else
   set x=1;
end if;
update rdm_file_status set proof_set_published= r , proof_set_checked_in = x, proof_set_page_version = new.version where current_proof_set_id= new.id;
END;
$$