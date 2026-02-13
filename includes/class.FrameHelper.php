<?php

require_once('../login/loginChecker.php');
require_once('class.Projects.php');

class FrameHelper {
    public static function get_project_frames($project_code, $v3_only = true) {
        $frames = array();

        if ($handle = opendir("../CropsterFrames/{$project_code}")) {
            while (false !== ($entry = readdir($handle))) {
                if ($entry != "." && $entry != "..") {
                    $ext = pathinfo($entry, PATHINFO_EXTENSION);
                    if(strtolower($ext) == 'png') {
                        $frame = array(
                            'name' => $entry
                        );

                        if($v3_only) {
                            if(self::is_v3_frame($entry)) {
                                $frames[] = $frame;
                            }
                        } else {
                            $frames[] = $frame;
                        }
                    }
                }
            }
            closedir($handle);
        }

        return $frames;
    }

    public static function is_v3_frame($frame_name) {
        $ext = pathinfo($frame_name, PATHINFO_EXTENSION);

        if(strtolower($ext) == 'png' && substr($frame_name, -10) == "_FRAME.{$ext}")
            return true;

        return false;
    }

    public static function get_subset_panels_that_use_frame_in_project($project_id, $frame_name) {
        $res = mysql_query("SELECT sp.*, su.name subset_name, pr.code project_code
                            FROM projects pr
                            INNER JOIN components co ON co.project_id = pr.id
                            INNER JOIN subsets su ON su.component_id = co.id
                            INNER JOIN subset_panels sp ON sp.subset_id = su.id
                            WHERE
                                pr.id = {$project_id}
                                AND (
                                    sp.default_frame_front_vertical='{$frame_name}'
                                    OR sp.default_frame_front_horizontal='{$frame_name}'
                                    OR sp.default_frame_back_vertical='{$frame_name}'
                                    OR sp.default_frame_back_horizontal='{$frame_name}'
                                )");

        $subset_panels = array();
        while($row = mysql_fetch_assoc($res)) {
            $subset_panels[] = $row;
        }
        return $subset_panels;
    }

    public static function get_files_to_be_picked_up_along_with_frame($frame_name, $project_code) {
        $frames = array();
        $partial = str_replace('_FRAME.png', '', $frame_name);

        if ($handle = opendir("../CropsterFrames/{$project_code}")) {
            while (false !== ($entry = readdir($handle))) {
                if ($entry != "." && $entry != "..") {
                    $ext = pathinfo($entry, PATHINFO_EXTENSION);
                    if(strtolower($ext) == 'png' && $entry != $frame_name) {
                        //echo "{$entry} --- {$frame_name} <br/>";
                        if(stripos($entry, $partial) !== false && stripos($entry, '_FRAME.png') === false) {
                            $frames[] = array (
                                'old' => $entry
                            );
                        }
                    }
                }
            }
            closedir($handle);
        }

        return $frames;
    }

    public static function quit_on_errors($errors) {
        $e = array();
        $e['error'] = 1;
        $e['errors'] = $errors;
        echo json_encode($e);
        exit();
    }

    public static function pickup_frames($frames, $pickup_panel_options = false) {
        $errors = array();
        $frames_confirmed = array();
        $result = array();
        $projectsClass = new Projects();

        foreach($frames as $frame) {
            if(stripos($frame['name_new'], ".png") === false)
                $frame['name_new'] = $frame['name_new'] . '.png';

            if(stripos($frame['name_new'], "_FRAME") === false)
                $frame['name_new'] = str_replace('.png', '_FRAME.png', $frame['name_new']);

            if(!file_exists("../CropsterFrames/{$frame['project_code_new']}"))
                mkdir("../CropsterFrames/{$frame['project_code_new']}");

            $file = "../CropsterFrames/{$frame['project_code_old']}/{$frame['name_old']}";
            $newfile = "../CropsterFrames/{$frame['project_code_new']}/{$frame['name_new']}";

            $files_to_copy_with = self::get_files_to_be_picked_up_along_with_frame($frame['name_old'], $frame['project_code_old']);

            if(file_exists($newfile))
                $errors[] = "The frame $newfile already exists. Try a different name.";

            $new_split = explode("_", $frame['name_new']);
            $new_ext_ = array_pop($new_split);

            //echo "<pre>"; print_r($files_to_copy_with); echo "</pre>";

            foreach($files_to_copy_with as $file_with) {
                $with_old_split = explode("_", $file_with['old']);
                $new_split_ = $new_split;

                if(count($with_old_split) < 2)
                    $errors[] = "The extension for related frame {$file_with['old']} could not be found. Contact dev.";

                $with_ext_ = array_pop($with_old_split);

                if(stripos($file_with['old'], '_LOGO_TR') !== false) {
                    $with_ext_2 = array_pop($with_old_split);
                    $new_split_[] = $with_ext_2;
                }

                $new_split_[] = $with_ext_;

                $file_with['new'] = implode("_", $new_split_);

                if(file_exists("../CropsterFrames/{$frame['project_code_new']}/{$file_with['new']}")) {
                    $errors[] = "The related frame {$file_with['new']} already exists. Try a different name.";
                }

                $frames_confirmed[] = array(
                    'old' => "../CropsterFrames/{$frame['project_code_old']}/{$file_with['old']}",
                    'old_nm' => $file_with['old'],
                    'new' => "../CropsterFrames/{$frame['project_code_new']}/{$file_with['new']}",
                    'project_code_old' => $frame['project_code_old'],
                    'project_code_new' => $frame['project_code_new'],
                );
            }

            $frames_confirmed[] = array (
                'old' => $file,
                'new' => $newfile,
                'project_code_old' => $frame['project_code_old'],
                'project_code_new' => $frame['project_code_new'],
                'old_nm' => $frame['name_old']
            );
        }

        if(count($errors))
            self::quit_on_errors($errors);

        foreach($frames_confirmed as $f_confirmed) {
            if (!copy($f_confirmed['old'], $f_confirmed['new'])) {

            } else {
                $result['copied_frames'][] = $f_confirmed['new'];
                if($pickup_panel_options) {
                    $project_o = $projectsClass->fetchByCode($f_confirmed['project_code_old']);
                    $subset_panels_with_frame = self::get_subset_panels_that_use_frame_in_project (
                        $project_o->id, $f_confirmed['old_nm']
                    );

                    if($subset_panels_with_frame && count($subset_panels_with_frame)) {
                        $project_o_new = $projectsClass->fetchByCode($f_confirmed['project_code_new']);
                        $subset_panels_in_new_project = $project_o_new->get_subset_panels();
                        $result['subset_panels_in_new_project'] = $subset_panels_in_new_project;
                        foreach($subset_panels_with_frame as $sp_w_frame) {
                            $result['pickup_options'][] = array (
                                'subset_panels_with_original_frame' => $sp_w_frame,
                                'frame_info' => $f_confirmed
                            );
                        }
                    }
                }
            }
        }

        echo json_encode($result);
    }
}

if(isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if(isset($_REQUEST['get_project_frames'])) {
        $frames = FrameHelper::get_project_frames($_REQUEST['get_project_frames']);
        echo json_encode($frames);
    } else if(isset($_REQUEST['pickup_frames'])) {
        if(isset($_REQUEST['pickup_panel_options']) && $_REQUEST['pickup_panel_options'])
            $pu_panel_options = true;
        else
            $pu_panel_options = false;

        FrameHelper::pickup_frames(json_decode($_REQUEST['pickup_frames'], true), $pu_panel_options);
    }
}
