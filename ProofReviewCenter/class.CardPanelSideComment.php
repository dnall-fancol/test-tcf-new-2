<?php

class CardPanelSideComment {
    public $id;
    public $card_panel_id;
    public $card_panel_side;
    public $comment;
    public $user_id;
    public $dt_added;
    public $dt_added_str = '';
    public $updated_by_str = '';
    public $details = '';
    public $is_corrected;

    public static $to_select = "cpcom.*, CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str";
    public static $to_join = "FROM card_panel_side_comments cpcom
                              LEFT JOIN users u_ ON cpcom.user_id = u_.id";

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        $this->dt_added_str = date("m-d-Y", strtotime($this->dt_added));
        //DEV 1

        if($this->is_corrected){
            $is_corrected = 'txt_green';
            $fa_corrected = 'fa-check';
        }else{
            $is_corrected = 'txt_red';
            $fa_corrected = 'fa-square';
        }
        // $this->details = "<span class=\"card_panel_side_comment_wrapper\"><span class=\"anno_dt_added\">".$this->dt_added_str."</span> <span class=\"anno_updated_by\">".$this->updated_by_str."</span> <span class=\"annotation_txt\">{$this->comment}</span></span>";
        $this->details = "<span class=\"card_panel_side_comment_wrapper\"><span class=\"anno_dt_added\">".$this->dt_added_str."</span> <span class=\"anno_updated_by\">".$this->updated_by_str."</span> <span class=\"annotation_txt\">{$this->comment}</span></span><span class=\"corrected_round {$is_corrected}\" id=\"round_{$this->id}\"  onclick=\"CorrectedRound('{$this->id}', 'card_panel_side_comments')\"  style='margin-left: 5px;'><i class='fa {$fa_corrected}' aria-hidden='true'></i></span>";
    }

    protected static function load_res($res) {
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            $arr[] = new CardPanelSideComment($row);
        }
        return $arr;
    }

    public static function fetch_by_card_panel_side($cp_id, $side, $persistAfterProof = null) {
        $persistOnlySql = '';

        if ($persistAfterProof !== null) {
            $persistOnlySql = " AND cpcom.persist_after_proof = {$persistAfterProof}";
        }

        $res = mysql_query("SELECT ".self::$to_select."
                            ".self::$to_join."
                            WHERE
                                cpcom.card_panel_id={$cp_id}
                                AND cpcom.card_panel_side='{$side}'
                                AND cpcom.hidden = 0
                                {$persistOnlySql}");

        return self::load_res($res);
    }

    public static function fetch_by_project_card_panel_side($project_id, $topps_card_id, $panel_code, $side) {
        $res = mysql_query("SELECT ".self::$to_select."
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN card_panel_side_comments cpcom ON cpcom.card_panel_id = cp.id
                            LEFT JOIN users u_ ON cpcom.user_id = u_.id
                            WHERE
                                pr.id={$project_id}
                                AND ca.topps_card_id='{$topps_card_id}'
                                AND sp.panel_code='{$panel_code}'
                                AND cpcom.card_panel_side='{$side}'
                                AND cpcom.hidden = 0");

        return self::load_res($res);
    }

    public static function fetch_by_id($id) {
        $res = mysql_query("SELECT ".self::$to_select."
                            ".self::$to_join."
                            WHERE cpcom.id={$id}");

        return new CardPanelSideComment(mysql_fetch_assoc($res));
    }

    public static function create($card_panel_id, $card_panel_side, $comment, $by, $persist_after_proof = 1) {
        $comment = mysql_real_escape_string($comment);
        mysql_query("INSERT INTO card_panel_side_comments
                     SET
                        card_panel_id={$card_panel_id},
                        card_panel_side='{$card_panel_side}',
                        user_id={$by},
                        persist_after_proof = {$persist_after_proof},
                        comment='{$comment}'");

        return self::fetch_by_id(mysql_insert_id());
    }

    public static function createComplete($card_panel_id, $card_panel_side, $comment, $by, $persist_after_proof = 1, $hidden = null) {
        $comment = mysql_real_escape_string($comment);
        $hiddenSql = '';

        if ($hidden === 1 || $hidden === 0) {
            $hiddenSql = ", hidden={$hidden} ";
        }

        mysql_query("INSERT INTO card_panel_side_comments
                     SET
                        card_panel_id={$card_panel_id},
                        card_panel_side='{$card_panel_side}',
                        user_id={$by},
                        comment='{$comment}',
                        is_corrected = 1,
                        persist_after_proof = {$persist_after_proof},
                        corrected_by = {$by}{$hiddenSql}");

        return self::fetch_by_id(mysql_insert_id());
    }
}

?>
