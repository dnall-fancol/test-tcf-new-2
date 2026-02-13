<?php

require_once('../includes/config.inc.php');
require_once('class.DocumentPageCategory.php');
require_once('class.DocumentPageAnnotation.php');

class DocumentPage {

    public $id;
    public $document_id;
    public $cumulus_record_id;
    public $page_number;
    public $status = 'P';
    public $image = "";
    public $categories = array();


    /**
     * @var DocumentPageAnnotation[]
     */
    public $annotations = array();

    public function save($save_categories = false, $save_annotations = false) {
        if ($this->cumulus_record_id) {
            $cumulusRecordId = $this->cumulus_record_id;
        } else {
            $cumulusRecordId = "null";
        }

        if(is_null($this->id) || empty($this->id)) {
            mysql_query("INSERT INTO document_pages
                         SET
                            document_id={$this->document_id},
                            cumulus_record_id={$cumulusRecordId},
                            page_number={$this->page_number},
                            image='{$this->image}',
                            status='{$this->status}'");

            $this->id = mysql_insert_id();
        } else {
            mysql_query("UPDATE document_pages
                         SET
                            document_id={$this->document_id},
                            cumulus_record_id={$cumulusRecordId},
                            page_number={$this->page_number},
                            image='{$this->image}',
                            status='{$this->status}'
                         WHERE id={$this->id}");
        }

        if($save_categories === true) {
            foreach($this->categories as $category) {
                if(is_null($category->document_page_id) || empty($category->document_page_id))
                    $category->document_page_id = $this->id;

                $category->save();
            }
        }

        if($save_annotations === true) {
            foreach($this->annotations as $annotation) {
                if(is_null($annotation->document_page_id) || empty($annotation->document_page_id))
                    $annotation->document_page_id = $this->id;

                $annotation->save();
            }
        }
    }

    public function get_status_str() {
        if($this->status == 'P')
            return 'Pending';
        else if($this->status == 'R')
            return 'Rejected';
        else if($this->status == 'A')
            return 'Approved';

        return 'Pending';
    }

    public static function load($page_id) {
        $pg_r = mysql_query("SELECT * FROM document_pages WHERE id={$page_id}");
        return self::load_helper(mysql_fetch_assoc($pg_r));
    }

    public static function load_helper($dp) {
        $page = new DocumentPage();
        $page->id = $dp['id'];
        $page->document_id = $dp['document_id'];
        $page->cumulus_record_id = $dp['cumulus_record_id'];
        $page->page_number = $dp['page_number'];
        $page->image = $dp['image'];
        $page->status = $dp['status'];
        $page->categories = DocumentPageCategory::load_by_page($page->id);
        $page->annotations = DocumentPageAnnotation::load_by_page($page->id);

        return $page;
    }

    public static function load_by_document($document_id) {
        $dp_res = mysql_query("SELECT * FROM document_pages WHERE document_id={$document_id} ORDER BY page_number");
        $pages = array();
        while($dp = mysql_fetch_assoc($dp_res)) {
            $pages[] = self::load_helper($dp);
        }

        return $pages;
    }
}

if(isset($_POST)) {
    if(isset($_POST['update_page'])) {
        $page = DocumentPage::load_helper(json_decode($_POST['update_page'], true));
        $page->save();
        echo json_encode($page);
    } else if(isset($_POST['load_page'])) {
        $page = DocumentPage::load($_POST['load_page']);
        echo json_encode($page);
    }
}

?>
