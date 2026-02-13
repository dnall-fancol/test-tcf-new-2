<?php
 
class CardPanelSideAnnotationStetNote {
    public $id;
    public $annotation_id;
    public $updated_by;
    public $updated_by_str;
    public $dt_updated;
    public $dt_updated_str;
    public $note;
    public $note_with_details;
    public $added_by_company = 'rex';

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        $this->dt_updated_str = date("m-d-Y", strtotime($this->dt_updated));
        if($this->dt_updated_str == '12-31-1969') $this->dt_updated_str = '';
        if(empty($this->updated_by_str)) $this->updated_by_str = '';

        if(stripos($this->added_by_company, 'rex') === false)
            $this->added_by_company  = 'topps';
        else
            $this->added_by_company = 'rex';

        $this->note_with_details = "<span class=\"anno_dt_added\">".$this->dt_updated_str."</span> <span class=\"anno_updated_by\">".$this->updated_by_str."</span> <span class=\"annotation_txt\">STET: ".$this->note."</span>";
    }

    public function remove_stet($return_anno = false) {
        mysql_query("DELETE FROM proof_set_page_annotation_notes WHERE id='{$this->id}'");
        $anno = CardPanelSideAnnotation::get_annotation($this->annotation_id);

        if(count($anno->stet_notes) == 0)
            mysql_query("UPDATE proof_set_page_annotations SET is_stetted=0 WHERE id={$anno->id}");

        if($return_anno)
            return CardPanelSideAnnotation::get_annotation($this->annotation_id); // removing the stet changes state of anno.. so reload it
    }

    public static function get_stet_note_query($id, $by = 'id') {
        $res = mysql_query("SELECT
                                stet.*,
                                CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str,
                                u_.company AS added_by_company
                            FROM proof_set_page_annotation_notes stet
                            INNER JOIN users u_ ON stet.updated_by = u_.id
                            WHERE stet.{$by}={$id}");
        return $res;
    }

    public static function get_stet_note($id, $by = 'id') {
        $res = self::get_stet_note_query($id, $by);

        if($by == 'id') {
            return new CardPanelSideAnnotationStetNote(mysql_fetch_assoc($res));
        } else {
            $stets = array();
            while($row = mysql_fetch_assoc($res)) {
                $stets[] = new CardPanelSideAnnotationStetNote($row);
            }
            return $stets;
        }
    }

    public static function create($anno_id, $user_id, $comment, $return_anno = false, $return_verify = false) {
        mysql_query("UPDATE proof_set_page_annotations SET is_stetted=1 WHERE id={$anno_id}");
        $comment = mysql_real_escape_string($comment);
        mysql_query("INSERT INTO proof_set_page_annotation_notes
                     SET
                        annotation_id={$anno_id},
                        updated_by={$user_id},
                        note='{$comment}'");

        $id = mysql_insert_id();

        $anno = CardPanelSideAnnotation::get_annotation($anno_id);
        $cps = CardPanelSide::get_card_panel_side($anno->card_panel_id, $anno->card_panel_side);
        $cps->approve_last_page_if_current_status_approved();

        if($return_anno)
            return $anno;
        else if($return_verify)
            return $anno->get_verify_prc_span();
        else
            return self::get_stet_note($id);
    }
}

?>