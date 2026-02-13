select pr.code                                                          as project_code,
       su.name                                                          as subset_name,
       su.id                                                            as subset_id,
       ct.name                                                          as card_type_name,
       ct.id                                                            as card_type_id,
       group_concat(sp.panel_code ORDER BY sp.panel_code separator ',') as panel_codes
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join card_types ct on su.card_type = ct.id
         inner join subset_panels sp on su.id = sp.subset_id
where pr.active
group by su.id
having count(distinct sp.panel_code) = 4
order by panel_codes;

select pr.code                                                          as project_code,
       su.name                                                          as subset_name,
       su.id                                                            as subset_id,
       ct.name                                                          as card_type_name,
       ct.id                                                            as card_type_id,
       group_concat(sp.panel_code ORDER BY sp.panel_code separator ',') as panel_codes
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join card_types ct on su.card_type = ct.id
         inner join subset_panels sp on su.id = sp.subset_id
where pr.active
group by su.id
having count(distinct sp.panel_code) = 3
   and panel_codes = 'A,B,C'
order by panel_codes;

select pr.code                                                          as project_code,
       su.name                                                          as subset_name,
       su.id                                                            as subset_id,
       ct.name                                                          as card_type_name,
       ct.id                                                            as card_type_id,
       group_concat(sp.panel_code ORDER BY sp.panel_code separator ',') as panel_codes
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join card_types ct on su.card_type = ct.id
         inner join subset_panels sp on su.id = sp.subset_id
where pr.active
group by su.id
having count(distinct sp.panel_code) = 3
   and panel_codes = 'A,L,O'
order by panel_codes;

select pr.code                                                          as project_code,
       su.name                                                          as subset_name,
       su.id                                                            as subset_id,
       ct.name                                                          as card_type_name,
       ct.id                                                            as card_type_id,
       group_concat(sp.panel_code ORDER BY sp.panel_code separator ',') as panel_codes
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join card_types ct on su.card_type = ct.id
         inner join subset_panels sp on su.id = sp.subset_id
where pr.active
group by su.id
having count(distinct sp.panel_code) = 2
   and panel_codes = 'A,B'
order by panel_codes;