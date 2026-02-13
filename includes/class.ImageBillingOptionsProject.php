<?php

require_once('config.inc.php');

class ImageBillingOptionsProject {
    public $project_id;
    public $designs = 0;
    public $templates = 0;
    public $templatesnonrex = 0;
    public $miscs = 0;

    public function __construct($row) {
        $this->project_id = $row['project_id'];
        $this->designs = (!empty($row['designs'])) ? $row['designs'] : 0;
        $this->templates = (!empty($row['templates'])) ? $row['templates'] : 0;
        $this->templatesnonrex = (!empty($row['templatesnonrex'])) ? $row['templatesnonrex'] : 0;
        $this->miscs = (!empty($row['miscs'])) ? $row['miscs'] : 0;
    }

    public function get_checkbox($prop) {
        if(!empty($prop)) {
            return "<input checked='checked' type='checkbox' name='{$prop}'/>";
        } else {
            return "<input type='checkbox' name='{$prop}'/>";
        }
    }

    public function save() {
        $res = mysql_query("SELECT project_id FROM image_billing_options_project WHERE project_id={$this->project_id}");
        if(mysql_num_rows($res) > 0)
            $this->update();
        else
            $this->insert();
    }

    public function insert() {
        mysql_query("INSERT INTO image_billing_options_project
                     SET
                        project_id={$this->project_id},
                        designs={$this->designs},
                        templates={$this->templates},
                        templatesnonrex={$this->templatesnonrex},
                        miscs={$this->miscs}");
    }

    public function update() {
        mysql_query("UPDATE image_billing_options_project
                     SET
                        designs={$this->designs},
                        templates={$this->templates},
                        templatesnonrex={$this->templatesnonrex},
                        miscs={$this->miscs}
                     WHERE project_id={$this->project_id}");
    }

    public static function get_image_billing_option($project_id) {
        $res = mysql_query("SELECT * FROM image_billing_options_project WHERE project_id={$project_id}");
        if(mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
        } else {
            $row = array('project_id'=>$project_id, 'designs'=>0, 'templates'=>0, 'templatesnonrex'=>0, 'miscs'=>0);
        }
        return new ImageBillingOptionsProject($row);
    }
}

if(isset($_POST)) {
    if(isset($_POST['ibo_p'])) {
        $ibo = json_decode($_POST['ibo_p'], true);
        $ibo_ = new ImageBillingOptionsProject($ibo);
        $ibo_->save();
    }
}

?>
