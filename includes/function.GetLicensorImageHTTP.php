<?php
require_once('class.Licensor.php');

/*
 *
 * $side should be either FR or BK. Anything else will cause unexpected results. Not validating it for speed purposes.
 *
 */

function GetLicensorImageHTTP($project_code, $topps_card_id, $panel_code, $side, $subset_panel_id,
                              $version = null, $check_archive = false)
{
    $image_str = $project_code.'_'.$topps_card_id;

    if($panel_code != 'A' || !Licensor::getCardType($project_code, $topps_card_id) == 'Normal') {
        $image_str .= $panel_code;
    }

    $image_str .= '_'.$side;

    if(!$version)
    {
        $side_disp_str = ($side == 'FR' || $side == 'F') ? 'front' : 'back';
        $res_version = mysql_query("SELECT MAX(si.num_lic_{$side_disp_str}) AS version
                                    FROM subset_inks si
                                    WHERE si.subset_id={$subset_panel_id}");

        $version_row = mysql_fetch_assoc($res_version);
        if($version_row)
        {
            $version = $version_row['version'];
        }
        else
        {
            $version = 1;
        }
    }

    /*if($version != 1)
        $image_str .= '_V'.$version;*/ // Todo: Per Leo 5/5/14

    $image_str .= '.jpg';
    $licensor_file = "{$project_code}/{$project_code}_Forms/images/{$image_str}";
    $production_file = 'http://170.55.134.215/'.$licensor_file;

    if(!$check_archive) return $production_file;

    if(!is_array(@getimagesize($production_file))) {
        return 'http://64.135.71.232:8010/'.$licensor_file; // archive server
    } else {
        return $production_file;
    }
}
