<?php

class SubjectSearch
{
    public $subs = array();
    protected $searchFirstName;
    protected $searchLastName;

    public function __construct($searchFirstName, $searchLastName)
    {
        $this->searchFirstName = $searchFirstName;
        $this->searchLastName = $searchLastName;
    }

    public function search()
    {
        $addlWhere = '';

        if (strlen($this->searchFirstName) > 0) {
            $addlWhere .= " AND cs.first_name like '" . mysql_real_escape_string($this->searchFirstName) . "%' ";
        }

        if (strlen($this->searchLastName) > 0) {
            $addlWhere .= " AND cs.last_name like '" . mysql_real_escape_string($this->searchLastName) . "%' ";
        }

        if (!empty($addlWhere)) {
            $query = "SELECT
                                cs.first_name,
                                cs.last_name,
                                pr.code AS project_code,
                                su.name AS subset_name,
                                ca.topps_card_id,
                                sp.panel_code
                            FROM card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id AND ca.active = 1
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id and su.id = sp.subset_id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE
                                cs.plate_number=1
                                {$addlWhere}
                            LIMIT 3000";

            $res = mysql_query($query);

            while ($row = mysql_fetch_assoc($res)) {
                $full_nm = $row['first_name'] . ' ' . $row['last_name'];
                $this->subs[$full_nm][$row['project_code']][$row['topps_card_id']]['topps_card_id'] = $row['topps_card_id'];
                $this->subs[$full_nm][$row['project_code']][$row['topps_card_id']]['subset_name'] = $row['subset_name'];
                $this->subs[$full_nm][$row['project_code']][$row['topps_card_id']]['first_name'] = $row['first_name'];
                $this->subs[$full_nm][$row['project_code']][$row['topps_card_id']]['last_name'] = $row['last_name'];
                $this->subs[$full_nm][$row['project_code']][$row['topps_card_id']]['panels'][] = $row['panel_code'];
            }
        }
    }
}
