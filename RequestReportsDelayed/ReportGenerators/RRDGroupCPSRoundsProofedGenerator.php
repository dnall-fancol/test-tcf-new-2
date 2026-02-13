<?php

require_once('RRDReportGeneratorAbstract.php');

class RRDGroupCPSRoundsProofedGenerator extends RRDReportGeneratorAbstract
{
    protected $allComps = array();

    public function generate()
    {
        $settings = $this->getSettings();

        if (strlen($settings['project_code']) === 6) {
            $sqlProjCode = " pr.code = '" . mysql_real_escape_string($settings['project_code']) . "' ";
        } else {
            $sqlProjCode = " pr.active = 1 AND pr.shipped_product = 0 ";
        }

        $estimateStartTime = strtotime($settings['estimate_start']);
        $estimateEndTime = strtotime($settings['estimate_end']);

        if (!$estimateStartTime) {
            $estimateStartTime = strtotime('first day of this month');
        }

        if (!$estimateEndTime) {
            $estimateEndTime = strtotime('last day of this year');
        }

        $estimateStartDate = date('Y-m-d', $estimateStartTime);
        $estimateEndDate = date('Y-m-d', $estimateEndTime);

        // get all subsets that have a F2P estimate date in the range and the task is incomplete
        // and have the SL upload task complete
        $res = mysql_query("SELECT
                    DISTINCT su.id AS subset_id
				FROM projects pr
				INNER JOIN components co on pr.id = co.project_id
				INNER JOIN subsets su on co.id = su.component_id
				INNER JOIN proofgroup_milestones pgm ON su.id = pgm.subset_id 
				                                    AND pgm.applicable = 1 
				                                    AND pgm.estimated_date IS NOT NULL 
				                                    AND pgm.actual_date IS NULL
				INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
				INNER JOIN milestones m ON pm.milestone_id = m.id AND m.system_name = 'files_print'
				WHERE 
				    {$sqlProjCode}
				    AND pgm.estimated_date >= '{$estimateStartDate}'
				    AND pgm.estimated_date <= '{$estimateEndDate}'
				    AND su.name NOT LIKE 'zzz%'
				    AND (
				        SELECT DISTINCT pgm_in.subset_id AS subset_id_in
                            FROM proofgroup_milestones pgm_in
                            INNER JOIN project_milestones pm_in ON pgm_in.project_milestone_id = pm_in.id
                            INNER JOIN milestones m_in ON pm_in.milestone_id = m_in.id AND m_in.system_name = 'sl_up'
                            WHERE 
                                su.id = pgm_in.subset_id 
                                AND pgm_in.applicable = 1 
                                AND pgm_in.actual_date IS NOT NULL
				    )
				");

        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error in RRDGroupCPSRoundsProofedGenerator: {$mErr}");
        }

        $subsetIds = array();

        while ($row = mysql_fetch_assoc($res)) {
            $subsetIds[] = (int)$row['subset_id'];
        }

        $map = $this->cpsSearch($subsetIds);
        $subsetIds = null;
        $map = $this->fillSortCpsMap($map);
        $this->allComps = null;
        $this->outputCsvMap($map);
    }

    protected function cpsSearch($subsetIds)
    {
        $subsetIdsStr = implode(',', $subsetIds);

        $q = "select 
                    proof_set_types.name as proof_set_type_name,
                    proof_sets.version as proof_set_page_version,
                    projects.code as project_code,
                    subsets.name as subset_name,
                    subset_panels.panel_code as panel_code,
                    proof_set_pages.card_panel_side as side,
                    count(distinct proof_set_pages.id) as cps_comps
                from subsets 
                inner join cards on subsets.id = cards.subset_id and cards.active = 1
                inner join card_panels on cards.id = card_panels.card_id
                inner join proof_set_pages on card_panels.id = proof_set_pages.card_panel_id and proof_set_pages.is_blank = 0
                inner join proof_sets on proof_set_pages.proof_set_id = proof_sets.id and proof_sets.date_published != '0000-00-00 00:00:00'
                inner join proof_set_types on proof_sets.proof_set_type = proof_set_types.id
                inner join components on subsets.component_id = components.id
                inner join projects on components.project_id = projects.id
                inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
                where 
                    subsets.id in ({$subsetIdsStr})
                    and proof_set_types.name in ('subset', 'board', 'imposed')
                group by proof_set_types.id, proof_sets.version, subsets.id, subset_panels.id, proof_set_pages.card_panel_side
                ";

        $res = mysql_query($q);
        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error in RRDGroupCPSRoundsProofedGenerator: {$mErr}");
        }

        $map = array();

        while ($row = mysql_fetch_assoc($res)) {
            $groupKey = "{$row['project_code']}_{$row['subset_name']}_{$row['panel_code']}_{$row['side']}";
            $compKey = "{$row['proof_set_type_name']}_{$row['proof_set_page_version']}";

            if (!isset($map[$groupKey])) {
                $map[$groupKey] = array(
                    'project_code' => $row['project_code'],
                    'subset_name' => $row['subset_name'],
                    'panel_code' => $row['panel_code'],
                    'side' => $row['side'],
                    'cps_comps' => array(),
                );
            }

            if (!isset($map[$groupKey]['cps_comps'][$compKey])) {
                $defaultComp = array(
                    'proof_set_type_name' => $row['proof_set_type_name'],
                    'proof_set_page_version' => $row['proof_set_page_version'],
                    'cps_comps' => 0,
                );

                $map[$groupKey]['cps_comps'][$compKey] = $defaultComp;

                if (!isset($this->allComps[$compKey])) {
                    $this->allComps[$compKey] = $defaultComp;
                }
            }

            $map[$groupKey]['cps_comps'][$compKey]['cps_comps'] += $row['cps_comps'];
        }

        return $map;
    }

    protected function fillSortCpsMap($map)
    {
        $finalMap = array();

        foreach ($map as $groupKey => &$group) {
            foreach ($this->allComps as $compKey => $comp) {
                if (!isset($group['cps_comps'][$compKey])) {
                    $map[$groupKey]['cps_comps'][$compKey] = $comp;
                }
            }

            uksort($group['cps_comps'], 'strnatcmp');
        }

        uksort($map, 'strnatcmp');

        foreach ($map as $mapRow) {
            $row = array();

            $row['project_code'] = $mapRow['project_code'];
            $row['subset_name'] = $mapRow['subset_name'];
            $row['panel_code'] = $mapRow['panel_code'];
            $row['side'] = $mapRow['side'];

            foreach ($mapRow['cps_comps'] as $mapRowComp) {
                $row["{$mapRowComp['proof_set_type_name']} R{$mapRowComp['proof_set_page_version']}"] = $mapRowComp['cps_comps'];
            }

            $finalMap[] = $row;
        }

        return $finalMap;
    }
}