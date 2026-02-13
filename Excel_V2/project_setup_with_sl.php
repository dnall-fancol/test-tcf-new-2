<?php

require_once("../login/loginChecker.php");
require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");
require_once("includes/uploadDoc.php");
require_once('../includes/class.SetupProjectFromSL.php');
require_once('../includes/class.SetupInnerProjectFromSL.php');

$for_display = false;
if(isset($_FILES["file"]["tmp_name"]) && !empty($_FILES["file"]["tmp_name"])) {
    if(file_exists("excel-files/" . $_FILES["file"]["name"])) {
        unlink("excel-files/" . $_FILES["file"]["name"]);
    }
    $fileInfo = str_replace(Array(' ', '_'), '', $_FILES["file"]["name"]);
    move_uploaded_file($_FILES["file"]["tmp_name"], "excel-files/" . $fileInfo);
    $create_type = $_REQUEST['create_type'];

    if($create_type == 'new') {
        $project_creator = new SetupProjectFromSL($fileInfo);
    } else if($create_type == 'existing') {
        $for_display = true;
        $project_creator = new SetupInnerProjectFromSL($fileInfo, $for_display);
    }
} else if(isset($_REQUEST['process_specific_info'])) {
    $formatted_new = SetupInnerProjectFromSL::format_posted_data($_REQUEST);
    $project_creator = new SetupInnerProjectFromSL($_REQUEST['process_specific_info'], $for_display, $formatted_new);
    //echo "<pre>"; print_r($formatted_new); echo "</pre>"; exit();
}

if(isset($project_creator) && $project_creator && !$for_display) {
    header("Location: index.php");
}

?>
<html>
    <head>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
            .subset_check { margin-left: 40px; }
            .subset_panel_check { margin-left: 100px; }
        </style>
    </head>
    <body>
        <?php if($for_display) {
            $changed = false;
            echo '<form action="" method="post">';
            foreach($project_creator->project['components'] as $sheetKey => $component) {
                $component_name = $component['name'];
                if(!array_key_exists($component_name, $project_creator->project_current_state['components'])) {
                    echo "<br/>";
                    echo "<input type='checkbox' class='component_check' name='components[]' value='{$component_name}'/> Component {$component_name} is new. <br/>";
                    $changed = true;
                }
                if(!array_key_exists('subsets', $component)) { continue; }
                foreach($component['subsets'] as $subset_name => $subset) {
                    if($project_creator->project['components'][$sheetKey]['is_new']) {
                        echo "<input type='checkbox' class='subset_check' name='subsets[]' value='{$component_name}___{$subset_name}'/> Subset {$subset_name} in {$component_name} is new. <br/>";
                        $changed = true;
                    } else {
                        if(!array_key_exists($subset_name, $project_creator->project_current_state['components'][$component_name]['subsets'])) {
                            echo "<input type='checkbox' class='subset_check' name='subsets[]' value='{$component_name}___{$subset_name}'/> Subset {$subset_name} in {$component_name} is new. <br/>";
                            $changed = true;
                        }
                    }
                    if(!array_key_exists('subset_panels', $subset)) { continue; }
                    foreach($subset['subset_panels'] as $subset_panel_code => $subset_panel) {
                        if($project_creator->project['components'][$sheetKey]['subsets'][$subset_name]['is_new']) {
                            echo "<input type='checkbox' class='subset_panel_check' name='subset_panel_codes[]' value='{$component_name}___{$subset_name}___{$subset_panel_code}'/> Panel {$subset_panel_code} in subset {$subset_name} and component {$component_name} is new. <br/>";
                            $changed = true;
                        } else {
                            if(!array_key_exists($subset_panel_code, $project_creator->project_current_state['components'][$component_name]['subsets'][$subset_name]['subset_panels'])) {
                                echo "<input type='checkbox' class='subset_panel_check' name='subset_panel_codes[]' value='{$component_name}___{$subset_name}___{$subset_panel_code}'/> Panel {$subset_panel_code} in subset {$subset_name} and component {$component_name} is new. <br/>";
                                $changed = true;
                            }
                        }
                    }
                }
            }
            echo "<input type='hidden' name='process_specific_info' value='{$fileInfo}'/>";

            if(!$changed) {
                echo 'No changes available for this project.';
            } else {
                echo '<input type="submit" value="Upload" name="submit" class="button2" /></form>';
            }

        } else { ?>
            <form action="" method="post" enctype="multipart/form-data">
            <label for="file">Select A File</label>
            <input type="file" name="file" id="file" /> <br />
            Create new project? <input name="create_type" value="new" checked="checked" type="radio"/> <br/>
            Add to existing project? <input name="create_type" value="existing" type="radio"/> <br/>
            <input type="submit" value="Upload" name="submit" class="button2" />
        </form>
        <?php } ?>
    </body>
    <script type="text/javascript">
        $(document).ready(function() {

            $('.component_check').live('change', function() {
                var component_name = $(this).val();
                var check_or_uncheck = false;
                if($(this).is(':checked')) {
                    check_or_uncheck = true;
                } else {
                    check_or_uncheck = false;
                }

                $('input:checkbox').each(function() {
                    if($(this).val().substring(0, component_name.length+3) == component_name+'___') {
                        $(this).attr('checked', check_or_uncheck);
                    }
                });
            });

            $('.subset_check').live('change', function() {
                var component_subset_name = $(this).val();
                var check_or_uncheck = false;
                if($(this).is(':checked')) {
                    check_or_uncheck = true;
                } else {
                    check_or_uncheck = false;
                }

                $('input:checkbox').each(function() {
                    if($(this).val().substring(0, component_subset_name.length+3) == component_subset_name+'___') {
                        $(this).attr('checked', check_or_uncheck);
                    }
                });
            });

            $('.subset_panel_check').live('change', function() {
                var component_subset_panel_name = $(this).val();
                var arr = component_subset_panel_name.split('___');
                var component = arr[0];
                var subset = arr[1];
                var panel = arr[2];

                if($(this).is(':checked')) {
                    $('input:checkbox').each(function() {
                        if($(this).val() == component+'___'+subset || $(this).val() == component) {
                            $(this).attr('checked', true);
                        }
                    });
                }
            });
        });
    </script>
</html>