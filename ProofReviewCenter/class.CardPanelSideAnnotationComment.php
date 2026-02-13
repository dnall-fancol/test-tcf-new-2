<?php
 
class CardPanelSideAnnotationComment {
    public $id;
    public $annotation_id;
    public $is_system;
    public $user_id;
    public $user_str;
    public $user_nm_str;
    public $date_added;
    public $date_added_str;
    public $comment;
    public $comment_with_details;

    public static $to_select = " pspc.*,
                                 CONCAT(u_.first_name, ' ', u_.last_name) AS user_str,
                                 u_.username AS user_nm_str ";

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            $this->{$k} = $v;
        }

        $this->date_added_str = date("m-d-Y", strtotime($this->date_added));
        if($this->date_added_str == '12-31-1969') $this->date_added_str = '';
        if(empty($this->user_str)) $this->user_str = '';
        if(empty($this->user_nm_str)) $this->user_nm_str = '';

        $this->is_system = ($this->is_system == 1) ? true : false;
        $this->comment_with_details = "<span class=\"anno_dt_added\">".$this->date_added_str."</span> <span class=\"anno_updated_by\">".$this->user_str."</span> <span class=\"annotation_txt comment_txt\">".$this->comment."</span>";
    }

    public static function get_comment_query($id, $by = 'id') {
        $res = mysql_query("SELECT ". self::$to_select ."
                            FROM proof_set_page_annotation_comments pspc
                            INNER JOIN users u_ ON pspc.user_id = u_.id
                            WHERE pspc.{$by}={$id}");
        return $res;
    }

    public static function get_comment($id, $by = 'id') {
        $res = self::get_comment_query($id, $by);

        if($by == 'id') {
            return new CardPanelSideAnnotationComment(mysql_fetch_assoc($res));
        } else {
            $coms = array();
            while($row = mysql_fetch_assoc($res)) {
                $coms[] = new CardPanelSideAnnotationComment($row);
            }
            return $coms;
        }
    }

    public static function create($anno_id, $user_id, $comment) {
        $comment = mysql_real_escape_string($comment);
        mysql_query("INSERT INTO proof_set_page_annotation_comments
                     SET
                        annotation_id={$anno_id},
                        user_id={$user_id},
                        comment='{$comment}'");

        $id = mysql_insert_id();
        return self::get_comment($id);
    }
}

?>
