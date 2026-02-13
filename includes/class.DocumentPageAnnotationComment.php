<?php

require_once('../includes/config.inc.php');

class DocumentPageAnnotationComment {

    public $id;
    public $document_page_annotation_id;
    public $comment;
    public $user_id;
    public $user_name;
    public $dt_added;
    public $dt_added_str = "";

    public static $to_select = " ac.id, ac.document_page_annotation_id, ac.user_id, ac.dt_added, ac.comment, u.username ";
    public static $to_join = " FROM document_page_annotation_comments ac
                               INNER JOIN users u ON ac.user_id = u.id ";

    public function __construct($comment) {
        $this->id = $comment['id'];
        $this->document_page_annotation_id = $comment['document_page_annotation_id'];
        $this->comment = $comment['comment'];
        $this->user_id = $comment['user_id'];
        $this->user_name = $comment['username'];
        $this->dt_added = $comment['dt_added'];
        $this->dt_added_str = date("n-j g:ia", strtotime($this->dt_added));
    }

    public static function create_comment($comment) {

        mysql_query("INSERT INTO document_page_annotation_comments
                     SET
                        document_page_annotation_id={$comment['document_page_annotation_id']},
                        user_id={$comment['user_id']},
                        comment='".mysql_real_escape_string($comment['comment'])."'");

        return self::load_by_id(mysql_insert_id());
    }

    public static function delete($comment_id) {
        mysql_query("DELETE FROM document_page_annotation_comments WHERE id={$comment_id}");
    }

    public static function load_by_id($comment_id) {
        $dpc_res = mysql_query("SELECT ". self::$to_select . self::$to_join . "
                                WHERE ac.id={$comment_id}");

        return new DocumentPageAnnotationComment(mysql_fetch_assoc($dpc_res));
    }

    public static function load_by_annotation($annotation_id) {
        $dpc_res = mysql_query("SELECT ". self::$to_select . self::$to_join . "
                                WHERE ac.document_page_annotation_id={$annotation_id}
                                ORDER BY ac.dt_added");
        $comments = array();
        while($a = mysql_fetch_assoc($dpc_res)) {
            $comments[] = new DocumentPageAnnotationComment($a);
        }

        return $comments;
    }
}

if(isset($_POST)) {
    if(isset($_POST['create_comment'])) {
        $comm = DocumentPageAnnotationComment::create_comment(json_decode($_POST['create_comment'], true));
        echo json_encode($comm);
    } if(isset($_POST['delete_comment'])) {
        DocumentPageAnnotation::delete_comment($_POST['delete_comment']);
    }
}

?>
