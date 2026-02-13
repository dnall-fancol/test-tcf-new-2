update proofgroup_milestones
    inner join project_milestones pm on proofgroup_milestones.project_milestone_id = pm.id
    inner join projects p on pm.project_id = p.id
set actual_date        = '2022-12-31',
    manual_set         = 1,
    manual_set_by      = 24,
    actual_date_set_dt = now(),
    actual_date_set_at = now(),
    applicable         = 0,
    notes              = 'satisfy shipped KR per MS 2023-02-24'
where p.active = 1
  and p.shipped_product = 0
  and proofgroup_milestones.actual_date is null
  and proofgroup_milestones.estimated_date is not null
  and p.code like '22%'
  and p.code not in (
                     '22AVAC',
                     '22TAUN',
                     '22TTMF'
    );

update proofgroup_milestones
    inner join project_milestones pm on proofgroup_milestones.project_milestone_id = pm.id
    inner join projects p on pm.project_id = p.id
set actual_date        = '2022-12-31',
    manual_set         = 1,
    manual_set_by      = 24,
    actual_date_set_dt = now(),
    actual_date_set_at = now(),
    applicable         = 0,
    notes              = 'satisfy shipped KR per MS 2023-02-24'
where p.active = 1
  and p.shipped_product = 0
  and proofgroup_milestones.actual_date is null
  and proofgroup_milestones.estimated_date is not null
  and p.code in (
                 '23BLBB',
                 '23BM00',
                 '23BMAE',
                 '23BUBF',
                 '23BUCB',
                 '23BUCF',
                 '23BWBB',
                 '23CLMC',
                 '23ODBB',
                 '23SWCH',
                 '23TBB1',
                 '23TBUN',
                 '23THBB',
                 '23TSBB',
                 '23TSUM'
    );