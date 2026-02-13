<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.DashCronAPI.php');

$proofNames = array(
    '23BCFB_Board_23_BK_R3a.pdf',
    '23BCFB_Board_31_BK_R2a.pdf',
    '23BCFB_Board_46_BK_R1a.pdf',
    '23BCFB_Board_14_BK_R4a.pdf',
    '23BCFB_Board_43_BK_R1a.pdf',
    '23BCFB_Board_26_BK_R3a.pdf',
    '23BCFB_Board_17_BK_R3a.pdf',
    '23BCFB_Board_70_BK_R1a.pdf',
    '23BCFB_Board_10_BK_R1a.pdf',
    '23BCFB_Board_26_BK_R3b.pdf',
    '23BCFB_Board_25_BK_R3a.pdf',
    '23BCFB_Board_31_BK_R2b.pdf',
    '23BCFB_Board_23_BK_R3b.pdf',
    '23BCFB_Board_24_BK_R3a.pdf',
    '23BCFB_Board_33_BK_R2a.pdf',
    '23BCFB_Board_35_BK_R1a.pdf',
    '23BCFB_Board_2_BK_R2a.pdf',
    '23BCFB_Board_37_BK_R2a.pdf',
    '23BCFB_Board_3_BK_R2a.pdf',
    '23BCFB_Board_40_BK_R1a.pdf',
    '23BCFB_Board_31_BK_R2c.pdf',
    '23BCFB_Board_49_BK_R2a.pdf',
    '23BCFB_Board_16_BK_R5a.pdf',
    '23BCFB_Board_10_BK_R1b.pdf',
    '23BCFB_Board_11_BK_R1a.pdf',
    '23BCFB_Board_13_BK_R3a.pdf',
    '23BCFB_Board_14_BK_R4b.pdf',
    '23BCFB_Board_24_BK_R3b.pdf',
    '23BCFB_Board_17_BK_R3b.pdf',
    '23BCFB_Board_18_BK_R3a.pdf',
    '23BCFB_Board_23_BK_R3c.pdf',
    '23BCFB_Board_65_BK_R1a.pdf',
    '23BCFB_Board_33_BK_R2b.pdf',
    '23BCFB_Board_25_BK_R3b.pdf',
    '23BCFB_Board_26_BK_R3c.pdf',
    '23BCFB_Board_67_BK_R1a.pdf',
    '23BCFB_Board_29_BK_R3a.pdf',
    '23BCFB_Board_71_BK_R1a.pdf',
    '23BCFB_Board_27_BK_R1a.pdf',
    '23BCFB_Board_22_BK_R1a.pdf',
    '23BCFB_Board_20_BK_R2a.pdf',
    '23BCFB_Board_63_BK_R1a.pdf',
    '23BCFB_Board_32_BK_R3a.pdf',
    '23BCFB_Board_34_BK_R1a.pdf',
    '23BCFB_Board_36_BK_R1a.pdf',
    '23BCFB_Board_7_BK_R1a.pdf',
    '23BCFB_Board_43_BK_R1b.pdf',
    '23BCFB_Board_48_BK_R1a.pdf',
    '23BCFB_Board_53_BK_R1a.pdf',
    '23BCFB_Board_52_BK_R1a.pdf',
    '23BCFB_Board_9_BK_R1a.pdf',
);

$projectsT = new Projects();
$toRefresh = array();

foreach ($proofNames as $proofName) {
    $split = explode("_", $proofName);

    if (count($split) >= 3) {
        $projectCode = $split[0];

        if ($projectCode) {
            $boardNum = (int)$split[2];

            if ($boardNum) {
                $project = $projectsT->fetchByCode($projectCode);

                if ($project) {
                    $toRefresh["{$project->code}_{$boardNum}"] = array(
                        'project_id' => $project->id,
                        'board_number' => $boardNum,
                    );
                }
            }
        }
    }
}

foreach ($toRefresh as $toRefresh_) {
    $url = "https://toppscardfactory.rex3.com/Dashboard/_cron_updateBoardList.php?specificProject={$toRefresh_['project_id']}&specificBoard={$toRefresh_['board_number']}";
    echo "<a href='{$url}' target='_blank'>{$url}</a><br/>";
}
