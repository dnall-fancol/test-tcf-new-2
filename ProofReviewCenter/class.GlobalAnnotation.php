<?php

require_once('class.CardPanelSideAnnotation.php');
require_once(PATH_APPLICATION_BASE.'includes\\class.Users.php');

class GlobalAnnotation {
    public $id;
    public $proof_set_id;
    public $user_id;
    public $dt_added;
    public $annotation;
    public $is_verified = false;

    /**
     * @var CardPanelSideAnnotation[]
     */
    public $annotations = array();

    public $user = null;
    public $dt_added_str = '';

    public $details = '';

    public static $to_select = " glob.* ";
    public static $usersTable = null;

    public $num_annotations = 0;
    public $is_stetted = false;

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        if(!self::$usersTable)
            self::$usersTable = new Users();

        $this->user = self::$usersTable->fetchById($this->user_id);
        $this->dt_added_str = date("m-d-Y", strtotime($this->dt_added));
        $this->annotation = trim($this->annotation);
        $this->is_stetted = (!empty($this->is_stetted)) ? true : false;

        if(!empty($this->annotations)) {
            $this->num_annotations = count($this->annotations);
        } else {
            $res_num_annos = mysql_query("SELECT
                                              COUNT(*) AS num_annos
                                          FROM proof_set_page_annotations pspa
                                          WHERE pspa.global_annotation_id={$this->id}
                                          GROUP BY pspa.global_annotation_id");
            $num_annos_row = mysql_fetch_assoc($res_num_annos);
            if($num_annos_row)
                $this->num_annotations = $num_annos_row['num_annos'];
        }

        $resAnnoCat = mysql_query("select proof_set_page_annotations.is_master, proof_set_page_annotations.is_licensor, proof_set_page_annotation_categories.name as category_name 
                        from proof_set_page_annotations 
                        left join proof_set_page_annotation_categories on proof_set_page_annotations.category_id = proof_set_page_annotation_categories.id 
                        where proof_set_page_annotations.global_annotation_id={$this->id} 
                        limit 1");

        $rowAnnoCat = mysql_fetch_assoc($resAnnoCat);
        $catName = '';
        $catClass = '';
        $masterAnno = '';
        $licensorAnno = '';

        if ($rowAnnoCat) {
            if ($rowAnnoCat['category_name']
                && $rowAnnoCat['category_name'] !== 'Normal') {
                $catName = $rowAnnoCat['category_name'];

                if ($catName === 'MASTER REVISION:') {
                    $catClass = 'cat_disp_red';
                }
            }

            if ($rowAnnoCat['is_master']) {
                $masterAnno = '<span class="is_master_anno">MASTER</span> ';
            }

            if ($rowAnnoCat['is_licensor']) {
                $licensorAnno = '<span class="is_licensor_anno">LICENSOR</span> ';
            }
        }

        $this->details = "<span class=\"anno_dt_added\">".$this->dt_added_str."</span> <span class=\"anno_updated_by\">".$this->user['username']."</span> {$masterAnno}{$licensorAnno}<span class=\"anno_category {$catClass}\">{$catName}</span> <span class=\"annotation_txt\">{$this->annotation}</span> <span class=\"global_num_wrapper\">[<span class=\"global_num\">{$this->num_annotations}</span>]</span>";
    }

    public function fetch_annotations() {
        $this->annotations = CardPanelSideAnnotation::get_all_annotations_by_global($this->id);
    }

    public function stet_instance($user_id, $note) {
        if(empty($this->annotations))
            $this->fetch_annotations();

        foreach($this->annotations as $annotation) {
            $annotation->stet($user_id, $note);
        }

        $this->is_stetted = true;
        mysql_query("UPDATE proof_set_global_annotation_instance
                     SET is_stetted=1 WHERE id={$this->id}");
    }

    public function unstet_instance() {
        if(empty($this->annotations))
            $this->fetch_annotations();

        foreach($this->annotations as $annotation) {
            $annotation->stet_remove();
        }

        $this->is_stetted = false;
        mysql_query("UPDATE proof_set_global_annotation_instance
                     SET is_stetted=0 WHERE id={$this->id}");
    }

    public function comment_instance($user_id, $comment) {
        if(empty($this->annotations))
            $this->fetch_annotations();

        foreach($this->annotations as $annotation) {
            CardPanelSideAnnotationComment::create($annotation->id, $user_id, $comment);
        }
    }

    public function verify_instance($by, $verify) {
        if(empty($this->annotations))
            $this->fetch_annotations();

        foreach($this->annotations as $annotation) {
            if($annotation->is_verified && $verify)
                continue;
            else
                $annotation->verify($by, $verify);
        }

        $this->is_verified = $verify;
        mysql_query("UPDATE proof_set_global_annotation_instance
                     SET is_verified={$verify} WHERE id={$this->id}");
    }

    protected static function load_res($res) {
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            $arr[] = new GlobalAnnotation($row);
        }
        return $arr;
    }

    public static function fetch_by_id($id) {
        $res = mysql_query("SELECT ". self::$to_select ."
                            FROM proof_set_global_annotation_instance glob
                            WHERE glob.id={$id}");

        return new GlobalAnnotation(mysql_fetch_assoc($res));
    }

    public static function fetch_by_proof($id, $unverified_only = false) {
        $extra_where = '';

        if($unverified_only)
            $extra_where .= ' AND glob.is_verified=0';

        $res = mysql_query("SELECT ". self::$to_select ."
                            FROM proof_set_global_annotation_instance glob
                            WHERE glob.proof_set_id={$id}
                            {$extra_where}");

        return self::load_res($res);
    }

    public static function create_instance($proof_set_id, $user_id, $annotation) {
        $annotation = mysql_real_escape_string($annotation);
        mysql_query("INSERT INTO proof_set_global_annotation_instance
                     SET
                         proof_set_id={$proof_set_id},
                         user_id={$user_id},
                         annotation='{$annotation}'");

        return self::fetch_by_id(mysql_insert_id());
    }
}

?>
