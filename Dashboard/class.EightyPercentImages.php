<?php

class EightyPercentImages
{
    public static function calculatePercentage($numExpectedImages, $numReadyCompImages)
    {
        $percent = 0;
        $numExpectedImages = intval($numExpectedImages);
        $numReadyCompImages = intval($numReadyCompImages);

        if($numExpectedImages > 0 && $numReadyCompImages > 0) {
            $percent = round(($numReadyCompImages / $numExpectedImages) * 100);
        }

        return $percent;
    }

    public static function summaryReportQuery($notifierSent = null, $requireUser = false)
    {
        $extraWhere = '';

        if($notifierSent !== null) {
            $extraWhere .= " AND ei.notifier_sent = {$notifierSent}";
        }

        if ($requireUser) {
            $userJoinType = 'INNER JOIN';
        } else {
            $userJoinType = 'LEFT JOIN';
        }

        $q = "(SELECT ei.*, 
              pr.code, 
              coord.username, 
              su.name,
              IF(ei.side = 'F', ss.front_images_expected, ss.back_images_expected) images_expected,
              IF(ei.side = 'F', ss.front_images_ready_comp, ss.back_images_ready_comp) images_ready,
              IF(ei.side = 'F', ss.front_images_missing, ss.back_images_missing) images_missing,
              IF(ei.side = 'F', ss.front_images_received, ss.back_images_received) images_received,
              IF(ei.side = 'F', ss.front_pickups, ss.back_pickups) images_pickups
          FROM eighty_percent_image_report ei
          INNER JOIN projects pr ON ei.project_id = pr.id AND pr.active = 1
          {$userJoinType} users coord ON pr.production_coordinator = coord.id
          INNER JOIN subsets su ON ei.subset_id = su.id
          LEFT JOIN subset_status ss ON su.id = ss.subset_id
          WHERE
            ei.subset_id IS NOT NULL{$extraWhere})
          UNION
          (SELECT ei.*, 
              pr.code, 
              coord.username, 
              CONCAT('Board ', ei.board) AS name,
              IF(ei.side = 'F', ss.front_images_expected, ss.back_images_expected) images_expected,
              IF(ei.side = 'F', ss.front_images_ready_comp, ss.back_images_ready_comp) images_ready,
              IF(ei.side = 'F', ss.front_images_missing, ss.back_images_missing) images_missing,
              IF(ei.side = 'F', ss.front_images_received, ss.back_images_received) images_received,
              IF(ei.side = 'F', ss.front_pickups, ss.back_pickups) images_pickups
          FROM eighty_percent_image_report ei
          INNER JOIN projects pr ON ei.project_id = pr.id AND pr.active = 1
          {$userJoinType} users coord ON pr.production_coordinator = coord.id
          LEFT JOIN board_status ss ON ss.project_id = ei.project_id AND ss.board = ei.board
          WHERE
            ei.board IS NOT NULL{$extraWhere})
          ORDER BY created_at desc, username, code, name";

        return mysql_query($q);
    }
}
