select pr.code,
       pr.billed,
       max(sl.inserted)    last_subject_list_inserted,
       max(psp.dt_updated) last_proof_page_inserted
from projects pr
         left join subject_lists sl on pr.id = sl.project_id and sl.completed_upload = 1 and sl.osle_download = 0
         left join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
where pr.code not like '25%'
  and pr.code not like 'T25%'
  and pr.code not like '26%'
  and pr.code not like 'T26%'
  and pr.code not like '27%'
  and pr.code not like 'T27%'
  and pr.active = 1
  and pr.is_test_project = 0
  and pr.project_division_id = 1
group by pr.id
having (max(sl.inserted) is null or max(sl.inserted) < '2025-10-01 00:00:01')
   and (max(psp.dt_updated) is null or max(psp.dt_updated) < '2025-10-01 00:00:01');

select pr.code,
       (select sl.inserted
        from subject_lists sl
        where sl.project_id = pr.id
          and sl.completed_upload = 1
          and sl.osle_download = 0
        order by sl.id desc
        limit 1) as last_sl_uploaded,
       (select psp.dt_updated
        from proof_set_pages psp
        where psp.project_code = pr.code
          and psp.is_blank = 0
        order by psp.id desc
        limit 1) as last_ps_published
from projects pr
where pr.active
  and pr.is_test_project = 0
  and pr.project_division_id = 1;

select pr.code,
       max(sl.inserted)
from projects pr
         inner join subject_lists sl on pr.id = sl.project_id and sl.completed_upload = 1 and sl.osle_download = 0
where pr.active
  and pr.code in
      ('23DSNY', '23TTTB', '24BBFB', '24BDBB', '24BKLN', '24BLMA', '24BNTS', '24BSBB', '24BUCF', '24CCBK', '24CCFB',
       '24COTE', '24DCBB', '24DNYC', '24DUNC', '24EBOX', '24ECBK', '24ECFB', '24ECOL', '24ECOM', '24ECUF', '24EMTX',
       '24ETBK', '24ETFB', '24EYFB', '24F1US', '24FEST', '24FFOR', '24GPKB', '24JPLS', '24LJPN', '24LUMI', '24MARS',
       '24MATX', '24MTP1', '24NHLS', '24NPBC', '24NSCC', '24NTCD', '24PDBB', '24RANK', '24RBTS', '24SCBB', '24SCNB',
       '24SW25', '24SWCG', '24SWCM', '24SWHT', '24SWRS', '24T206', '24TABB', '24TBFC', '24TBTC', '24TCBB', '24TCCB',
       '24TCF1', '24TCTN', '24TCUS', '24TDBB', '24TDF1', '24TFBK', '24TFF1', '24TFUF', '24TGLU', '24TGTN', '24THRN',
       '24TIBB', '24TIFB', '24TJLD', '24TJPL', '24TJPN', '24TMBK', '24TMBL', '24TRCB', '24TRCT', '24TRFB', '24TSF1',
       '24TVIP', '24UCCR', '24UCEO')
group by pr.id
having max(sl.inserted) < '2025-01-01 00:00:00'
order by max(sl.inserted);

select pr.code,
       max(psp.dt_updated)
from projects pr
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
where pr.active = 1
  and pr.code in
      ('23TTTB', '23DSNY', '24EMTX', '24TBFC', '24COTE', '24RBTS', '24FEST', '24DNYC', '24NTCD', '24NSCC', '24THRN',
       '24SWCM', '24MATX', '24PDBB', '24TCBB', '24TCTN', '24SW25', '24ECOL', '24ECUF', '24BLMA', '24TJPN', '24TCCB',
       '24NPBC', '24SCNB', '24BSBB', '24SWHT', '24SWCG', '24T206', '24NHLS', '24TJPL', '24FFOR', '24LJPN', '24JPLS',
       '24SCBB', '24UCCR', '24BUCF', '24TGLU', '24TSF1', '24BKLN', '24BBFB', '24TABB', '24TCUS', '24TJLD', '24EBOX',
       '24LUMI', '24TMBK', '24CCBK', '24UCEO', '24TGTN', '24BDBB', '24TDF1', '24DCBB')
group by pr.id
having max(psp.dt_updated) < '2025-01-01 00:00:00'
order by max(psp.dt_updated);

select pr.code,
       max(p.created_at)
from projects pr
         inner join pcr_requests p on pr.id = p.project_id
where pr.active
  and pr.is_test_project = 0
  and pr.code like 'T%'
  and pr.project_division_id = 2
group by pr.id
having max(p.created_at) < '2025-03-01 00:00:00'
order by max(p.created_at);

update projects
set active = 0
where code in ('T24ARL', 'T24ECM', 'T24F1E', 'T24MAU', 'T24TPP');

update projects
set active = 0
where active = 1
  and billed = 1;

select pr.code, concat(quote(pr.code), ',')
from projects pr
where pr.active
  and pr.is_test_project = 0;

select pr.code
from projects pr
where pr.active = 1
  and pr.billed = 1;

select *
from projects
where code = '22TCJV';

select *
from proof_sets
where file_name like '22TCJV%';

select pr.code,
       max(pcr.created_at)
from projects pr
         inner join pcr_requests pcr on pr.id = pcr.project_id
where pr.active
  and pr.is_test_project = 0
  and pr.project_division_id = 2
  and pr.code like 'T%'
group by pr.id
having max(pcr.created_at) < '2024-01-01 00:00:01'
order by max(pcr.created_at);

update projects
set active = 0
where code in
      ('23TTTB', '23DSNY', '24RBTS', '24EMTX', '24COTE', '24TBFC', '24SW25', '24NTCD', '24BSBB', '24SCBB', '24NSCC',
       '24FEST', '24DNYC', '24SWCM', '24MATX', '24UCEO', '24PDBB', '24TCBB', '24TDF1', '24TJPN', '24BUCF', '24SCNB',
       '24TJLD', '24SWCG', '24SWHT', '24NPBC', '24BKLN', '24FFOR', '24UCCR', '24BBFB', '24TJPL', '24TCCB', '24TGTN',
       '24TCTN', '24JPLS', '24TABB', '24CCBK', '24TSF1', '24TGLU', '24TCUS', '24LUMI', '24DCBB')
  and active = 1;

select * from projects
where code in
      ('23TTTB', '23DSNY', '24RBTS', '24EMTX', '24COTE', '24TBFC', '24SW25', '24NTCD', '24BSBB', '24SCBB', '24NSCC',
       '24FEST', '24DNYC', '24SWCM', '24MATX', '24UCEO', '24PDBB', '24TCBB', '24TDF1', '24TJPN', '24BUCF', '24SCNB',
       '24TJLD', '24SWCG', '24SWHT', '24NPBC', '24BKLN', '24FFOR', '24UCCR', '24BBFB', '24TJPL', '24TCCB', '24TGTN',
       '24TCTN', '24JPLS', '24TABB', '24CCBK', '24TSF1', '24TGLU', '24TCUS', '24LUMI', '24DCBB');

select p.code, api.*
from dashboard_api_refresh_queue_subsets api
         inner join subsets s on api.subset_id = s.id
         inner join components c on s.component_id = c.id
         inner join projects p on c.project_id = p.id
where p.code = '99ZZZZ';

delete api
from dashboard_api_refresh_queue_subsets api
         inner join subsets s on api.subset_id = s.id
         inner join components c on s.component_id = c.id
         inner join projects p on c.project_id = p.id
where p.active = 0;

delete api
from dashboard_api_refresh_queue_boards api
         inner join projects p on api.project_id = p.id
where p.active = 0;

delete api
from dashboard_api_refresh_queue_projects api
         inner join projects p on api.project_id = p.id
where p.active = 0;

select *
from projects
where active = 1
  and code in
      ('24TASS', '24UFCC', '24BUBB', '24BLBB', '24TCBL', '24TNPB', '24UFCM', '24TUCC', '24GLBK',
       '24TASR', '24MLBN', '24BWBB', '24NATG', '24GPK1', '24ASFF', '24BC60',
       '24UCLJ', '24CBUN', '24WUCC', '24TCSB', '24MBUN', '24USAO', '24TBTT', '24JACK');

select pr.code,
       max(sl.inserted)
from projects pr
         inner join subject_lists sl on pr.id = sl.project_id and sl.completed_upload = 1 and sl.osle_download = 0
where pr.active
  and pr.is_test_project = 0
  and pr.project_division_id = 1
group by pr.id
having max(sl.inserted) < '2024-06-31 23:59:59'
order by max(sl.inserted);

select pr.code,
       max(psp.dt_updated)
from projects pr
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
where pr.active = 1
  and pr.is_test_project = 0
  and pr.shipped_product = 1
  and pr.billed = 1
group by pr.id
having max(psp.dt_updated) < '2024-08-28 23:59:59'
order by max(psp.dt_updated);

select *
from projects
where projects.active = 1
  and projects.billed = 1
  and (code like '24%')
  and code != '24EYFB'
  and code != '24DUNC';

select pr.code,
       max(p.created_at)
from projects pr
         inner join pcr_requests p on pr.id = p.project_id
where pr.active
  and pr.is_test_project = 0
  and pr.code like 'T24%'
group by pr.id
having max(p.created_at) < '2025-01-01 23:59:59'
order by max(p.created_at);

select *
from proof_sets
where proof_sets.file_name like '25%'
  and proof_sets.date_published >= '2025-03-01 00:00:00'
order by id desc;

select pr.code
from projects pr
where pr.code not like '25%'
  and pr.code not like 'T25%'
  and pr.code not like 'E25%'
  and pr.code not like '26%'
  and pr.code not like 'T26%'
  and pr.code not like 'E26%'
  and pr.code not like '27%'
  and pr.code not like 'T27%'
  and pr.active = 1
  and pr.is_test_project = 0
order by pr.code;
;