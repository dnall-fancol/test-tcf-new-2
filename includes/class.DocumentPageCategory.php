<?php
 
class DocumentPageCategory {

    public $id;
    public $document_page_id;
    public $category_id;
    public $subset = array();

    public function save() {
        if(is_null($this->id) || empty($this->id)) {
            mysql_query("INSERT INTO document_page_categories
                         SET
                            document_page_id={$this->document_page_id},
                            category_id={$this->category_id}");

            $this->id = mysql_insert_id();
        } else {
            mysql_query("UPDATE document_page_categories
                         SET
                            document_page_id={$this->document_page_id},
                            category_id={$this->category_id}
                         WHERE id={$this->id}");
        }
    }

    public static function load_by_page($document_page_id) {
        $dpc_res = mysql_query("SELECT dpc.*, su.name AS subset_name, su.id AS subset_id
                                FROM document_page_categories dpc
                                INNER JOIN subsets su ON dpc.category_id = su.id
                                WHERE dpc.document_page_id={$document_page_id}");
        $categories = array();
        while($dpc = mysql_fetch_assoc($dpc_res)) {
            $category = new DocumentPageCategory();
            $category->id = $dpc['id'];
            $category->document_page_id	 = $dpc['document_page_id'];
            $category->category_id = $dpc['category_id'];

            $category->subset = array('name'=> $dpc['subset_name'], 'id'=> $dpc['subset_id']);

            $categories[] = $category;
        }

        return $categories;
    }
}

?>
