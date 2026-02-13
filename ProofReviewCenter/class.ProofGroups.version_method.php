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

            ksort($this->subsets);
            ksort($this->boards);

            echo json_encode(Array('boards' => $this->boards, 'subsets' => $this->subsets));
        }

        public function get_subsets_not_proofed_by_board($side) {
            $res = mysql_query("SELECT
                                    s.id AS subset_id,
                                    s.name AS subset_name,
                                    psp_last_published.version AS last_round_published,
                                    psp_last_returned.version AS round_last_returned
                                FROM
                                    cards ca
                                INNER JOIN
                                    subsets s ON ca.subset_id = s.id
                                INNER JOIN
                                    components c ON s.component_id = c.id
                                INNER JOIN
                                    projects p ON c.project_id = p.id
                                INNER JOIN
                                    proof_set_pages psp_last_published ON psp_last_published.id = (
                                                                        SELECT
                                                                            psp_in.id
                                                                        FROM
                                                                            proof_set_pages psp_in
                                                                        INNER JOIN
                                                                            projects p_in ON psp_in.project_code = p_in.code
                                                                        INNER JOIN
                                                                            components c_in ON p_in.id = c_in.project_id
                                                                        INNER JOIN
                                                                            subsets s_in ON s_in.component_id = c_in.id
                                                                        INNER JOIN
                                                                            cards ca_in ON s_in.id = ca_in.subset_id
                                                                                        AND ca_in.topps_card_id = psp_in.topps_card_id
                                                                        INNER JOIN
                                                                            proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                                        WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND psp_in.card_panel_side='{$side}'
                                                                            AND psp_in.is_blank='0'
                                                                            AND ca_in.active='1'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                        ORDER BY
                                                                            psp_in.topps_card_id desc
                                                                        LIMIT 1
                                                                    )
                                INNER JOIN
                                    proof_set_pages psp_last_returned ON psp_last_returned.id = (
                                                                        SELECT
                                                                            psp_in.id
                                                                        FROM
                                                                            proof_set_pages psp_in
                                                                        INNER JOIN
                                                                            projects p_in ON psp_in.project_code = p_in.code
                                                                        INNER JOIN
                                                                            components c_in ON p_in.id = c_in.project_id
                                                                        INNER JOIN
                                                                            subsets s_in ON s_in.component_id = c_in.id
                                                                        INNER JOIN
                                                                            cards ca_in ON s_in.id = ca_in.subset_id
                                                                                        AND ca_in.topps_card_id = psp_in.topps_card_id
                                                                        INNER JOIN
                                                                            proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                                        WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND psp_in.card_panel_side='{$side}'
                                                                            AND ca_in.active='1'
                                                                            AND psp_in.is_blank='0'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                            AND ps_in.date_checked_in!='0000-00-00 00:00:00'
                                                                        ORDER BY
                                                                            psp_in.topps_card_id desc
                                                                        LIMIT 1
                                                                    )
                                WHERE
                                    p.id='{$this->project_id}'
                                    AND ca.active='1'
                                    AND psp_last_published.card_panel_side='{$side}'
                                    AND psp_last_returned.card_panel_side='{$side}'
                                    AND psp_last_returned.is_blank='0'
                                    AND psp_last_published.is_blank='0'
                                    AND s.proof_by_board='0'
                                ORDER BY psp_last_published.version DESC, psp_last_returned.version DESC");
            while($sub = mysql_fetch_assoc($res)) {
                $unique_str = "{$sub['subset_id']}-{$side}";
                if(array_key_exists($unique_str, $this->subsets)) { continue; }
                $side_display = ($side == 'F') ? "FR" : "BK";
                $this->subsets[$unique_str] = $sub;
                $this->subsets[$unique_str]['name'] = "{$sub['subset_name']} - {$side_display}";
            }
            #echo "<pre>";
            #print_r($this->subsets);
            #echo "</pre>";
        }

        public function get_boards($side) {
            $res = mysql_query("SELECT
                                    cp.board AS board,
                                    s.name AS subset_name,
                                    psp_last_published.version AS last_round_published,
                                    psp_last_returned.version AS round_last_returned
                                FROM
                                    projects p
                                INNER JOIN
                                    components c ON p.id = c.project_id
                                INNER JOIN
                                    subsets s ON c.id = s.component_id
                                INNER JOIN
                                    subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN
                                    card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN
                                    cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp_last_published ON psp_last_published.id = (
                                                                        SELECT
                                                                            psp_in.id
                                                                        FROM
                                                                            proof_set_pages psp_in
                                                                        INNER JOIN
                                                                            projects p_in ON psp_in.project_code = p_in.code
                                                                        INNER JOIN
                                                                            components c_in ON p_in.id = c_in.project_id
                                                                        INNER JOIN
                                                                            subsets s_in ON s_in.component_id = c_in.id
                                                                        INNER JOIN
                                                                            cards ca_in ON s_in.id = ca_in.subset_id
                                                                                        AND ca_in.topps_card_id = psp_in.topps_card_id
                                                                        INNER JOIN
                                                                            proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                                        WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND ca_in.active='1'
                                                                            AND psp_in.card_panel_side='{$side}'
                                                                            AND psp_in.is_blank='0'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                        ORDER BY
                                                                            psp_in.id DESC
                                                                        LIMIT 1
                                                                    )
                                INNER JOIN
                                    proof_set_pages psp_last_returned ON psp_last_returned.id = (
                                                                        SELECT
                                                                            psp_in.id
                                                                        FROM
                                                                            proof_set_pages psp_in
                                                                        INNER JOIN
                                                                            projects p_in ON psp_in.project_code = p_in.code
                                                                        INNER JOIN
                                                                            components c_in ON p_in.id = c_in.project_id
                                                                        INNER JOIN
                                                                            subsets s_in ON s_in.component_id = c_in.id
                                                                        INNER JOIN
                                                                            cards ca_in ON s_in.id = ca_in.subset_id
                                                                                        AND ca_in.topps_card_id = psp_in.topps_card_id
                                                                        INNER JOIN
                                                                            proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                                        WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND ca_in.active='1'
                                                                            AND psp_in.card_panel_side='{$side}'
                                                                            AND psp_in.is_blank='0'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                            AND ps_in.date_checked_in!='0000-00-00 00:00:00'
                                                                        ORDER BY
                                                                            psp_in.id DESC
                                                                        LIMIT 1
                                                                    )
                                WHERE
                                    p.id='{$this->project_id}'
                                    AND ca.active='1'
                                    AND s.proof_by_board='1'
                                    AND cp.board!='0'
                                    AND psp_last_published.card_panel_side='{$side}'
                                    AND psp_last_returned.card_panel_side='{$side}'
                                    AND psp_last_returned.is_blank='0'
                                    AND psp_last_published.is_blank='0'
                                ORDER BY psp_last_published.version DESC, psp_last_returned.version DESC");

            while($brd = mysql_fetch_assoc($res)) {
                $unique_str = "{$brd['board']}-{$side}";
                if(array_key_exists($unique_str, $this->boards)) {
                    if(!in_array($brd['subset_name'], $this->boards[$unique_str]['subsets'])) {
                        $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
                    }
                    continue;
                }
                $side_display = ($side == 'F') ? "FR" : "BK";
                $this->boards[$unique_str] = $brd;
                $this->boards[$unique_str][] = $brd['board'];
                $this->boards[$unique_str]['name'] = "{$brd['board']} - {$side_display}";
                $this->boards[$unique_str]['subsets'][] = $brd['subset_name'];
            }
        }
    }

    $project_id = $_REQUEST['project_id'];
    $project_groups = new ProofGroups($project_id);

?>
