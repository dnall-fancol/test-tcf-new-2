select distinct pspa.annotation
from proof_set_page_annotations pspa
where pspa.dt_added >= '2025-11-01 00:00:00'
  and pspa.category_id = 1
  and pspa.annotation not like 'Starred Query:%'
order by pspa.id desc;

select pspa.id, pspa.annotation
from proof_set_page_annotations pspa
where pspa.dt_added >= '2025-10-01 00:00:00'
  and pspa.category_id = 1
  and pspa.is_stetted = 0
  and pspa.is_starred = 0
  and pspa.annotation not like 'CIA Image Rejected%'
  and pspa.annotation not like 'Starred Query:%'
  and pspa.annotation not like '%Player information changed on SL upload%'
group by pspa.annotation
order by pspa.id desc
limit 1000;

select pspa.id, pspa.dt_added, pspa.annotation
from proof_set_page_annotations pspa
where pspa.category_id = 1
  and pspa.is_stetted = 0
  and pspa.is_starred = 0
  and pspa.annotation like 'Image re-cropped:%'
group by pspa.annotation
order by pspa.id desc
limit 1000;

