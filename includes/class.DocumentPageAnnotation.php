<?php

require_once('../includes/config.inc.php');
require_once('class.DocumentPageAnnotationComment.php');

class DocumentPageAnnotation {

    public $id;
    public $document_page_id;
    public $annotation;
    public $user_id;
    public $user_name;
    public $dt_created;
    public $star = 0;
    public $addressed = 0;

    public $comments = array();

    public function save() {
        if(is_null($this->id) || empty($this->id)) {
            mysql_query("INSERT INTO document_page_annotations
                         SET
                            document_page_id={$this->document_page_id},
                            user_id={$this->user_id},
                            star={$this->star},
                            annotation='".mysql_real_escape_string($this->annotation)."'");

            $this->id = mysql_insert_id();
        } else {
            mysql_query("UPDATE document_page_annotations
                         SET
                            document_page_id={$this->document_page_id},
                            user_id={$this->user_id},
                            star={$this->star},
                            addressed={$this->addressed},
                            annotation='".mysql_real_escape_string($this->annotation)."'
                         WHERE id={$this->id}");
        }
    }

    public function delete() {
        mysql_query("DELETE FROM document_page_annotations WHERE id={$this->id}");
    }

    public function load_comments() {
        $this->comments = DocumentPageAnnotationComment::load_by_annotation($this->id);
    }

    public static function load_helper($a) {
        $annotation = new DocumentPageAnnotation();
        $annotation->id = $a['id'];
        $annotation->document_page_id = $a['document_page_id'];
        $annotation->annotation = $a['annotation'];
        $annotation->user_id = $a['user_id'];
        $annotation->star = $a['star'];
        $annotation->user_name = $a['user_name'];
        $annotation->dt_created = date("n-j g:ia", strtotime($a['dt_created']));
        $annotation->addressed = $a['addressed'];

        $annotation->load_comments();

        return $annotation;
    }

    public static function load_by_page($document_page_id) {
        $dpc_res = mysql_query("SELECT a.*, u.username AS user_name
                                FROM document_page_annotations a
                                INNER JOIN users u ON a.user_id = u.id
                                WHERE a.document_page_id={$document_page_id}
                                ORDER BY a.dt_created");
        $annotations = array();
        while($a = mysql_fetch_assoc($dpc_res)) {
            $annotations[] = self::load_helper($a);
        }

        return $annotations;
    }
}

if(isset($_POST)) {
    if(isset($_POST['update_annotation'])) {
        $anno = DocumentPageAnnotation::load_helper(json_decode($_POST['update_annotation'], true));
        $anno->save();
        echo json_encode($anno);
    } if(isset($_POST['delete_annotation'])) {
        $anno = DocumentPageAnnotation::load_helper(json_decode($_POST['delete_annotation'], true));
        $anno->delete();
    }
}

?>
