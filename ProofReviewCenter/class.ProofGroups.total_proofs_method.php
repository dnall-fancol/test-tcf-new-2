<?php

    require_once('../includes/config.inc.php');

    class ProofGroups {
        public $project_id;
        public $subsets = Array();
        public $boards = Array();

        public function __construct($project_id) {
            $this->project_id = $project_id;

            $this->get_subsets_not_proofed_by_board('F');
            $this->get_subsets_not_proofed_by_board('B');

            $this->get_boards('F');
            $this->get_boards('B');

            $this->get_round_numbers();

            ksort($this->subsets);
            ksort($this->boards);

            echo json_encode(Array('boards' => $this->boards, 'subsets' => $this->subsets));
        }

        public function get_subsets_not_proofed_by_board($side) {
            $res = mysql_query("SELECT DISTINCT
                                    s.id AS subset_id,
                                    s.name AS subset_name,
                                    ps.id AS proof_set_id,
                                    ps.file_name,
                                    ps.date_checked_in
                                FROM cards ca
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                                AND psp.topps_card_id = ca.topps_card_id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                WHERE
                                    p.id='{$this->project_id}'
                                    AND ca.active='1'
                                    AND psp.card_panel_side='{$side}'
                                    AND psp.is_blank='0'
                                    AND s.proof_by_board='0'
                                    AND ps.date_published!='0000-00-00 00:00:00'");
            while($sub = mysql_fetch_assoc($res)) {
                #echo $sub['file_name'] . "<br/>";
                $unique_str = "{$sub['subset_id']}-{$side}";
                if(array_key_exists($unique_str, $this->subsets)) {
                    $this->subsets[$unique_str]['files_published'][] = $sub['file_name'];
                    if($sub['date_checked_in'] != '0000-00-00 00:00:00') {
                        $this->subsets[$unique_str]['files_returned'][] = $sub['file_name'];
                    }
                    continue;
                }
                $side_display = ($side == 'F') ? "FR" : "BK";
                $this->subsets[$unique_str] = $sub;
                $this->subsets[$unique_str]['name'] = "{$sub['subset_name']} - {$side_display}";
                $this->subsets[$unique_str]['files_published'][] = $sub['file_name'];
                if($sub['date_checked_in'] != '0000-00-00 00:00:00') {
                    $this->subsets[$unique_str]['files_returned'][] = $sub['file_name'];
                }
            }
            #echo "<pre>";
            #print_r($this->subsets);
            #echo "</pre>";
        }

        public function get_round_numbers() {
            foreach($this->subsets as $key => $val) {
                $this->subsets[$key]['last_round_published'] = count($val['files_published']);
                $this->subsets[$key]['round_last_returned'] = count($val['files_returned']);
            }

            foreach($this->boards as $key => $val) {
                $this->boards[$key]['last_round_published'] = count($val['files_published']);
                $this->boards[$key]['round_last_returned'] = count($val['files_returned']);
            }
        }

        public function get_boards($side) {
            $res = mysql_query("SELECT
                                    DISTINCT
                                    cp.board AS board,
                                    s.name AS subset_name,
                                    s.id AS subset_id,
                                    ps.id AS proof_set_id,
                                    ps.file_name,
                                    ps.date_checked_in
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                                AND psp.topps_card_id = ca.topps_card_id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                WHERE
                                    p.id='{$this->project_id}'
                                    AND ca.active='1'
                                    AND s.proof_by_board='1'
                                    AND cp.board!='0'
                                    AND psp.is_blank='0'
                                    AND psp.card_panel_side='{$side}'
                                    AND ps.date_published!='0000-00-00 00:00:00'");

            while($brd = mysql_fetch_assoc($res)) {
                $unique_str = "{$brd['board']}-{$side}";
                if(array_key_exists($unique_str, $this->boards)) {
                    if(!in_array($brd['subset_name'], $this->boards[$unique_str]['subsets'])) {
                        $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
                    }
                    $this->boards[$unique_str]['files_published'][] = $brd['file_name'];
                    if($brd['date_checked_in'] != '0000-00-00 00:00:00') {
                        $this->boards[$unique_str]['files_returned'][] = $brd['file_name'];
                    }
                    continue;
                }
                $side_display = ($side == 'F') ? "FR" : "BK";
                $this->boards[$unique_str] = $brd;
                $this->boards[$unique_str][] = $brd['board'];
                $this->boards[$unique_str]['name'] = "{$brd['board']} - {$side_display}";
                $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
                $this->boards[$unique_str]['files_published'][] = $brd['file_name'];
                if($brd['date_checked_in'] != '0000-00-00 00:00:00') {
                    $this->boards[$unique_str]['files_returned'][] = $brd['file_name'];
                }
            }
        }
    }

    $project_id = $_REQUEST['project_id'];
    $project_groups = new ProofGroups($project_id);

?>
