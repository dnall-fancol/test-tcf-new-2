<?php

require_once('class.Proof.php');

class move_annotations_on_imposition_check_out {
    public $proof_set_id;
    public $proof;

    public function __construct($proof_set_id, $proof = null) {
        $this->proof_set_id = $proof_set_id;

        if($proof)
            $this->proof = $proof;
        else
            $this->proof = Proof::load($this->proof_set_id);

        if(!$this->proof)
            return;

        if($this->proof->date_checked_in != '0000-00-00 00:00:00' && !empty($this->proof->date_checked_in))
            return;

        if(empty($this->proof->imposition_id))
            return;

        $this->check_if_pages_double_out_for_proof();
    }

    protected  function check_if_pages_double_out_for_proof() {
        $this->proof->get_pages();

        foreach($this->proof->pages as $page) {
            if(!empty($page['card_panel_id']))
                $this->move_old_ps_to_new($page['card_panel_id'], $page['id']);
        }
    }

    protected function move_old_ps_to_new($card_panel_id, $move_to_psp_id) {
        $res = mysql_query("SELECT
                                psp.id AS proof_set_page_id,
                                ps.id AS proof_set_id,
                                psp.topps_card_id
                            FROM proof_set_pages psp
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                            WHERE
                                psp.card_panel_id={$card_panel_id}
                                AND psp.is_blank=0
                                AND psp.id!={$move_to_psp_id}
                                AND ps.id!={$this->proof->id}
                                AND ps.date_published!='0000-00-00 00:00:00'
                                AND ps.date_checked_in='0000-00-00 00:00:00'");

        $disabled_cards = array();

        while($row = mysql_fetch_assoc($res)) {
            mysql_query("UPDATE proof_set_pages SET flow_log='moved to impo on pub {$this->proof->id}', is_blank=1, status='P' WHERE id={$row['proof_set_page_id']}");
            $disabled_cards[$row['proof_set_id']][] = $row['topps_card_id'];
            $res_anno = mysql_query("SELECT * FROM proof_set_page_annotations WHERE proof_set_page_id={$row['proof_set_page_id']}");

            if(mysql_num_rows($res_anno)) {
                mysql_query("UPDATE proof_set_pages SET status='R' WHERE id={$move_to_psp_id}");

                while($row_anno = mysql_fetch_assoc($res_anno)) {
                    mysql_query("UPDATE proof_set_page_annotations SET proof_set_page_id={$move_to_psp_id}, flow_log='moved from page on pub {$row_anno['proof_set_page_id']}' WHERE id={$row_anno['id']}");
                }
            }
        }

        foreach($disabled_cards as $psid => $card_arr) {
            $join_cards = implode(",", $card_arr);
            $request_str = "The following cards and their annotations have been moved into {$this->proof->file_name} because they were out for proof at the same time. {$join_cards}";
            mysql_query("INSERT INTO proof_set_additional_requests SET proof_set_id={$psid}, request='{$request_str}'");
        }
    }
}

/*if(isset($_GET) && isset($_GET['test_impo_pub']) && !empty($_GET['test_impo_pub'])) {
    require_once('../includes/config.inc.php');
    $move = new move_annotations_on_imposition_check_out(5865);
}*/

?>