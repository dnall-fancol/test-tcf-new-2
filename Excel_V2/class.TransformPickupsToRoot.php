<?php

ini_set("max_execution_time", "1000");
set_time_limit(1000);

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('../Dashboard/class.OSLEFuncs.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class TransformPickupsToRoot {
    public $project;
    public $subset;
    public $imagesWithWarnings;
    public $has_multiple_pu_levels = false;
    public $has_multiple_pu_levels_not_picked_up = false;
    
    public function __construct($subset, $project) {
        $this->subset = $subset;
        $this->project = $project;
        $this->imagesWithWarnings = CardImagesNoZ::buildForImageWarningsPage($this->subset, $this->project);

        if(count($this->imagesWithWarnings['buildImagesWithMultiplePULevels']))
            $this->has_multiple_pu_levels = true;
    }
    
    public function get_string_for_email() {
        $email_str = '';
        $base_link = URL_APPLICATION_BASE;
        $url_link_relationships = "{$base_link}Dashboard/subjectRelationships.php?id=";
        $url_link_warnings = "{$base_link}Dashboard/SubsetImagesInfoWarnings.php?subset_id=";
        
        if($this->has_multiple_pu_levels) {
            $email_str .= "<br/><b><u><a target='_blank' href='{$url_link_warnings}{$this->subset['id']}'>{$this->subset['name']}</a></u></b><br/><br/>";
            
            foreach($this->imagesWithWarnings['buildImagesWithMultiplePULevels'] as $image) {
                $row_style = '';

                if($image->pickup_status_ == 'copied') {
                    $row_style .= "style='color: #ddd;' title='Pickup already copied.'";
                } else {
                    $this->has_multiple_pu_levels_not_picked_up = true;
                }

                $email_str .= "<span {$row_style}>";
                $email_str .= "<a target='_blank' href='{$url_link_relationships}{$image->id}' {$row_style}>{$image->image_name}</a>";
                while($image) {
                    $starred = ($image->pu_has_star()) ? "*" : '';
                    $email_str .= "&nbsp;&nbsp;&raquo;&nbsp;&nbsp;{$image->pickup_image_name}{$starred}";
    
                    if($image->image_name != $image->pickup_image_name) {
                        $image = $image->get_pu_child();
                    } else {
                        $image = null;
                    }
                }

                $email_str .= "</span>";
                $email_str .= "<br/>";
            }
        }

        return $email_str;
    }

    public function transform_with_osle($user_id = 0, $specific_image_id = null, $preserve_asterisks = false) {
        if($this->has_multiple_pu_levels) {
            $specific_image_id_is_array = is_array($specific_image_id);

            foreach($this->imagesWithWarnings['buildImagesWithMultiplePULevels'] as $image) {
                if($specific_image_id) {
                    if($specific_image_id_is_array) {
                        if(!in_array($image->id, $specific_image_id))
                            continue;
                    } else {
                        if($image->id != $specific_image_id)
                            continue;
                    }
                }

                $image_to_change_pu = $image;
                $root = null;

                while($image) {
                    if($image->image_name != $image->pickup_image_name) {
                        $previous_image = $image;
                        $image = $image->get_pu_child();

                        if($image) {
                            $root = $image;
                        } else {
                            if(stripos($previous_image->pickup_image_name, "_9") !== false) {
                                $root = (object) array(
                                    'image_name' => $previous_image->pickup_image_name,
                                    'pickup_image_name' => ''
                                );

                                $image = null;
                            }
                        }
                    } else {
                        $image = null;
                    }
                }

                if($root &&
                    $root->image_name != $image_to_change_pu->image_name &&
                    $image_to_change_pu->pickup_image_name != $root->image_name &&
                    $image_to_change_pu->pickup_image_name != $root->pickup_image_name) {

                    $new_pu = $root->image_name;

                    if($preserve_asterisks && stripos($image_to_change_pu->pickup_image, "*") !== false)
                        $new_pu .= "*";

                    $note = "class.TransformPickupsToRoot.php Image: {$image_to_change_pu->image_name} - Original pickup {$image_to_change_pu->pickup_image} changed to {$new_pu}";
                    OSLEFuncs::set_pu_image($image_to_change_pu->id, $new_pu, $user_id, $note);
                }
            }
        }
    }
}

function send_email_warnings_after_sl_upload($project_id) {
    $projectsTable = new Projects();
    $subsetsTable = new Subsets();
    $project = $projectsTable->fetchById($project_id);
    $subsets = $subsetsTable->fetchByProject($project_id);
    $email_str = '';
    $project_has_sub_with_multiple_levels = false;
    $project_has_sub_with_multiple_levels_not_picked_up = false;

    foreach($subsets as $subset) {
        $transform = new TransformPickupsToRoot($subset, $project);
        if($transform->has_multiple_pu_levels) {
            $project_has_sub_with_multiple_levels = true;
            $email_str .= $transform->get_string_for_email();

            if($transform->has_multiple_pu_levels_not_picked_up)
                $project_has_sub_with_multiple_levels_not_picked_up = true;
        }
    }

    if($project_has_sub_with_multiple_levels && $project_has_sub_with_multiple_levels_not_picked_up) {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail('utf-8');
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");

        if(TCF_APP_ENV == 'PROD') {
            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
        }

        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
        $mail->setSubject("{$project['code']} - Multiple PU levels on SL upload");
        $mail->setBodyHtml($email_str);

        try { $mail->send(); } catch (Exception $e) { }
    }
}

function transform_entire_project_images($project_id, $specific_image = null, $specific_subset = null,
                                         $preserve_asterisks = false) {
    $projectsTable = new Projects();
    $componentsTable = new Components();
    $subsetsTable = new Subsets();
    $project = $projectsTable->fetchById($project_id);

    if($specific_subset) {
        $subsets = array();
        $subsets[] = $subsetsTable->fetchById($specific_subset);
    } else {
        $subsets = $subsetsTable->fetchByProject($project_id);
    }

    @session_start();
    $user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;

    foreach($subsets as $subset) {
        $transform = new TransformPickupsToRoot($subset, $project);
        if($transform->has_multiple_pu_levels) {
            if(is_array($specific_image)) {
                foreach($specific_image as $si) {
                    if($si && is_numeric($si))
                        $transform->transform_with_osle($user_id, $si, $preserve_asterisks);
                }
            } else {
                if($specific_image && is_numeric($specific_image))
                    $transform->transform_with_osle($user_id, $specific_image, $preserve_asterisks);
            }
        }
    }
}

function transform_array_of_images($image_array, $subset_id, $preserve_asterisks = false) {
    @session_start();
    $user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;

    $subsetsTable = new Subsets();
    $projectsTable = new Projects();
    $componentsTable = new Components();

    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);

    $transform = new TransformPickupsToRoot($subset, $project);

    foreach($image_array as $sik => $si) {
        if(!$si || !is_numeric($si))
            unset($image_array[$sik]);
    }

    if(count($image_array))
        $transform->transform_with_osle($user_id, $image_array, $preserve_asterisks);
}

if(isset($_REQUEST)) {
    if(isset($_REQUEST['send_email_warnings_after_sl_upload'])
        && !empty($_REQUEST['send_email_warnings_after_sl_upload'])) {
        send_email_warnings_after_sl_upload($_REQUEST['send_email_warnings_after_sl_upload']);
    } else if(isset($_REQUEST['transform_entire_project_images'])
                && !empty($_REQUEST['transform_entire_project_images'])) {
        transform_entire_project_images($_REQUEST['transform_entire_project_images']);
    } else if(isset($_REQUEST['transform_image'])
                && !empty($_REQUEST['transform_image'])) {
        transform_entire_project_images($_REQUEST['transform_from_project'], $_REQUEST['transform_image']);
    } else if(isset($_REQUEST['transform_subset'])
                && !empty($_REQUEST['transform_subset'])) {
        transform_entire_project_images($_REQUEST['transform_from_project'], null, $_REQUEST['transform_subset']);
    }  else if(isset($_REQUEST['transform_image_array_in_same_project'])
                && !empty($_REQUEST['transform_image_array_in_same_project'])) {

        $img_arr = json_decode($_REQUEST['transform_image_array_in_same_project'], true);

        if(isset($_REQUEST['preserve_asterisks']) && $_REQUEST['preserve_asterisks'] == 1)
            $preserve_asterisks = true;
        else
            $preserve_asterisks = false;

        transform_array_of_images($img_arr, $_REQUEST['transform_from_subset'], $preserve_asterisks);
    }
}

?>
