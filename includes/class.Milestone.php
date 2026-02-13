<?php

/**
 * Class Milestone
 * @property int $id
 */
class Milestone extends Zend_Db_Table_Row_Abstract {
    /**
     * @param ProjectCategory|null $projectCategory
     * @return integer
     */
    public function get_default_num_days($projectCategory) {
        if($projectCategory) {
            $projectCategoriesToCheck = $projectCategory->getRelatedProjectCategories();

            foreach($projectCategoriesToCheck as $projectCategoryCheck) {
                $category_name = $this->prepare_category_name_default($projectCategoryCheck->name);
                $key_if_cat = "default_num_days_{$category_name}";

                if($this->check_if_this_has_key($key_if_cat)) {
                    return $this->$key_if_cat;
                }
            }
        }

        return $this->default_num_days;
    }

    /**
     * @param ProjectCategory|null $projectCategory
     * @return integer
     */
    public function get_default_on_new_project($projectCategory) {
        if($projectCategory) {
            $projectCategoriesToCheck = $projectCategory->getRelatedProjectCategories();

            foreach($projectCategoriesToCheck as $projectCategoryCheck) {
                $category_name = $this->prepare_category_name_default($projectCategoryCheck->name);
                $key_if_cat = "default_on_new_project_{$category_name}";

                if($this->check_if_this_has_key($key_if_cat)) {
                    return $this->$key_if_cat;
                }
            }
        }

        return $this->default_on_new_project;
    }

    private function check_if_this_has_key($key) {
        $this_arr = $this->toArray();

        return array_key_exists($key, $this_arr);
    }

    private function prepare_category_name_default($category_name) {
        return str_replace(' ', '_', strtolower($category_name));
    }
}

