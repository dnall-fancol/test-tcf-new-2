<?php

require_once('class.Subsets.php');

class Board
{
    public $project_id;
    public $board_num;
    public $subsets;

    protected static $subsetsClass;

    public function __construct($project_id, $board_num)
    {
        $this->project_id = $project_id;
        $this->board_num = $board_num;
    }

    /**
     * @return Subset[]
     */
    public function get_subsets()
    {
        if ($this->subsets !== null) {
            return $this->subsets;
        }

        if (!self::$subsetsClass) {
            self::$subsetsClass = new Subsets();
        }

        $res = mysql_query("SELECT DISTINCT su.id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id = {$this->project_id}
                                AND cp.board = {$this->board_num}
                                AND ca.active = 1
                            GROUP BY su.id");

        $this->subsets = array();

        while ($row = mysql_fetch_assoc($res)) {
            $this->subsets[] = self::$subsetsClass->fetchById($row['id']);
        }

        return $this->subsets;
    }

    public function get_card_panels($panel_code, $side)
    {
        $res = mysql_query("SELECT
                                su.id subset_id,
                                su.name subset_name,
                                cp.id card_panel_id,
                                ca.topps_card_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            WHERE
                                pr.id = {$this->project_id}
                                AND cp.board = {$this->board_num}
                                AND sp.panel_code = '{$panel_code}'
                                AND ca.active = 1");

        $card_panels = array();

        while ($row = mysql_fetch_assoc($res)) {
            $row['has_been_imposed'] = Imposition::has_been_on_impo($row['card_panel_id'], $side);
            $card_panel_side_o = CardPanelSide::get_card_panel_side($row['card_panel_id'], $side);
            $row['production_status'] = $card_panel_side_o->status_str;
            $row['status'] = $card_panel_side_o->status;
            $row['cps_out_for_proof'] = CardPanelSide::cps_out_for_proof($row['card_panel_id'], $side);
            $row['ripped'] = ScatterCreator::get_ripped_val_from_rdm($card_panel_side_o);
            $row['proofed_by'] = $card_panel_side_o->group_type;
            $row['proofed_by_ident'] = $card_panel_side_o->group_type_unique;
            $card_panels[] = $row;
        }

        return $card_panels;
    }

    public function get_subset_panels()
    {
        $res = mysql_query("SELECT
                                sp.id AS subset_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            WHERE
                                pr.id = {$this->project_id}
                                AND cp.board = {$this->board_num}
                                AND ca.active = 1
                            GROUP BY sp.id");

        $subsetPanelIds = array();

        while ($row = mysql_fetch_assoc($res)) {
            $subsetPanelIds[] = $row['subset_panel_id'];
        }

        $subsetPanelsT = new SubsetPanels();
        return $subsetPanelsT->fetchPanelsByIds($subsetPanelIds);
    }

    public $is_all_dnc = null;

    public function all_dnc()
    {
        if ($this->is_all_dnc !== null) {
            return $this->is_all_dnc;
        }

        $res = mysql_query("SELECT
                                COUNT(*) AS total_cards,
                                SUM(CASE
                                    WHEN ca.do_not_compose != '' THEN 1
                                    ELSE 0
                                END) AS total_dnc
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            WHERE
                                co.project_id={$this->project_id}
                                AND cp.board={$this->board_num}
                                AND ca.active=1
                            GROUP BY ca.subset_id");

        $row = mysql_fetch_assoc($res);

        if ($row['total_cards'] && $row['total_dnc']) {
            if ($row['total_cards'] == $row['total_dnc']) {
                $this->is_all_dnc = DNCStatus::AllDNC;
            } else {
                $this->is_all_dnc = DNCStatus::SemiDNC;
            }
        } else {
            $this->is_all_dnc = DNCStatus::NoDNC;
        }

        return $this->is_all_dnc;
    }

    public function get_dnc_status_str()
    {
        if ($this->is_all_dnc === null) {
            $this->all_dnc();
        }

        return Subset::get_dnc_status_string($this->is_all_dnc);
    }
}
