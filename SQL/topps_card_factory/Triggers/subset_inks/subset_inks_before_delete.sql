DROP TRIGGER IF EXISTS subset_inks_before_delete
$$
CREATE TRIGGER subset_inks_before_delete
	BEFORE DELETE ON subset_inks
FOR EACH ROW
BEGIN 
	insert _his_subset_inks
	(subset_inks_id, subset_id, type, ink_id, front,  num_lic_front, licensorfr1, licensorfr2, licensorfr3, licensorfr4, licensorfr5, licensorfr6, licensorfr7, licensorfr8, licensorfr9, back, num_lic_back, licensorbk1, licensorbk2, licensorbk3, licensorbk4, licensorbk5, licensorbk6, licensorbk7, licensorbk8, licensorbk9,deleted) values (old.id, old.subset_id, old.type, old.ink_id, old.front, old. num_lic_front, old.licensorfr1, old.licensorfr2, old.licensorfr3, old.licensorfr4, old.licensorfr5, old.licensorfr6, old.licensorfr7, old.licensorfr8, old.licensorfr9, old.back, old.num_lic_back, old.licensorbk1, old.licensorbk2, old.licensorbk3, old.licensorbk4, old.licensorbk5, old.licensorbk6, old.licensorbk7, old.licensorbk8, old.licensorbk9,1); 
END;
$$
