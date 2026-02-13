<?php

require_once('class.ProofSetPageAnnotationCategories.php');

class SyncAnnotationCategoryFullPathNames
{
    protected $categoriesById = array();
    protected $categoriesT;

    public function __construct()
    {
        $this->categoriesT = new ProofSetPageAnnotationCategories();
        $categories = $this->categoriesT->fetchAll();

        foreach ($categories as $category) {
            $this->categoriesById[(int)$category->id] = $category;
        }
    }

    public function update()
    {
        foreach ($this->categoriesById as $category) {
            $path = array();
            $currentCategory = $category;

            while ($currentCategory) {
                array_unshift($path, $currentCategory->name);

                if (!empty($currentCategory->parent_id) && isset($this->categoriesById[(int)$currentCategory->parent_id])) {
                    $currentCategory = $this->categoriesById[(int)$currentCategory->parent_id];
                } else {
                    $currentCategory = null;
                }
            }

            $fpnBuilder = implode(' ', $path);
            $category->full_path_name = $fpnBuilder;
            $category->save();
        }
    }
}
