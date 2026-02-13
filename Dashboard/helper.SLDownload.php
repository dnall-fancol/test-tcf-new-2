<?php
require_once('../includes/class.SubjectLists.php');

class SLDownload {
    public static function display_sl_download_link($project_id, $return_info_array = false) {
        $subjectListsTable = new SubjectLists();
        $projects_pending_sync = $subjectListsTable->get_projects_pending_updates($project_id);

        $res_check_error = mysql_query("SELECT id FROM subject_lists
                                        WHERE
                                            project_id={$project_id}
                                            AND started_upload=1
                                            AND completed_upload=0
                                        ORDER BY id DESC
                                        LIMIT 1");

        $errored_sl = mysql_fetch_assoc($res_check_error);
        $subjectList = self::getSubjectList($project_id);
        $to_show = "";
        $sl_faulty = ($subjectList && $subjectList->faulty) ? 'sl_error' : '';
        $is_being_uploaded = false;
        $download_url = '';
        $last_upload_with_errors = false;

        if($errored_sl && $subjectList && $errored_sl['id'] >= $subjectList->id) {
            $to_show = "<img title='An upload is currently in progress for this project' style='width: 14px; height: 14px;' src='../images/yellow_ex.png'/>";
            $is_being_uploaded = true;
        } else {
            /*if(isset($projects_pending_sync[$project_id])) {
                $download_url = "../Excel_V2/SyncChangesToList.php?projectId={$project_id}";
                $to_show .= "<a class='{$sl_faulty}' style='border: none;' href=\"{$download_url}\" title='Download OSLE+ updated SL' target='_blank'>
                        <img alt='Download OSLE+ updated SL' style='width: 12px; height: 12px;' src='../images/download.png'/>
                      </a>";

            } else {*/
                if($subjectList) {
                    $download_url = "../Dashboard/downloadSubjectList.php?fileLocation=../Excel_V2/excel-files/{$subjectList->file_name}";
                    $to_show .= "<a class='{$sl_faulty}' style='border: none;' href='{$download_url}' title='Download last uploaded SL: {$subjectList->file_name}' target='_blank'>
                            <img alt='Download last uploaded SL: {$subjectList->file_name}' style='width: 12px; height: 12px;' src='../images/download.png'/>
                          </a>";
                } else {
                    $to_show = '';
                }
            /*}*/

            if($sl_faulty == 'sl_error') {
                $last_upload_with_errors = true;
                $to_show .= "<a target='_blank' class='sl_exclamation_link' href='../Excel_V2/subjectListUploads.php?project_id={$project_id}'><img width='18' class='sl_warn' src='../images/excla2.png' title='Last upload with errors'/></a>";
            }
        }

        if($return_info_array)
            return array('subject_list'=>$subjectList, 'to_show'=>$to_show, 'download_url' => $download_url, 'is_being_uploaded' => $is_being_uploaded, 'last_upload_with_errors' => $last_upload_with_errors);
        else
            return $to_show;
    }

    public static function getSubjectList($projectId, $upload_only = false)
    {
        $additional_where = '';

        if($upload_only)
            $additional_where .= " AND sl.osle_download=0 ";

        $res2 = mysql_query("SELECT
                                     sl.file_name,
                                     sl.id,
                                     sl.faulty,
                                     sl.osle_download
                                FROM subject_lists sl
                                WHERE
                                     sl.project_id='$projectId'
									 AND sl.completed_upload=1
									 {$additional_where}
                                ORDER BY
                                     sl.id DESC
                                LIMIT 1");

        $sl = mysql_fetch_object($res2);

        if($sl && $sl->osle_download && !$sl->faulty) {
            $sl_uploaded = self::getSubjectList($projectId, true);
            if($sl_uploaded && $sl_uploaded->faulty)
                $sl->faulty = 1;
        }

        return $sl;
    }
}