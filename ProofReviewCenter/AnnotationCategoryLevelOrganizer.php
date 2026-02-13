<?php

class AnnotationCategoryLevelOrganizer
{
    protected $categories = array();
    protected $categoriesByParent = array();

    public function __construct()
    {
        $this->fetchAllCategories();
    }

    protected function fetchAllCategories()
    {
        $res = mysql_query("select *
                from proof_set_page_annotation_categories 
                where 
                    active = 1
                order by
                    parent_id, name, id");

        while ($row = mysql_fetch_assoc($res)) {
            $parentId = 0;
            $row['id'] = (int)$row['id'];
            $row['parent_id'] = (int)$row['parent_id'];

            if ($row['parent_id']) {
                $parentId = $row['parent_id'];
            }

            $this->categoriesByParent[$parentId][] = $row;
            $this->categories[$row['id']] = $row;
        }
    }

    public function getCategoriesByParent()
    {
        return $this->categoriesByParent;
    }

    public function getCategories()
    {
        return $this->categories;
    }
}
