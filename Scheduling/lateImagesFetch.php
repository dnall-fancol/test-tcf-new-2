<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Vendors.php');

$vendorsT = new Vendors();

$activeListQ = "SELECT ci.image_name     AS 'Image Name',
                   c.name            AS 'Component',
                   s.name            AS 'Subset',
                   pr.code           AS 'Project',
                   CASE
                       WHEN ci.retouch_vendor_id IS NOT NULL THEN ci.retouch_vendor_id
                       WHEN s.retouch_vendor IS NOT NULL THEN s.retouch_vendor
                       ELSE pr.retouch_vendor END
                                     AS 'Retouch Vendor Id',
                   sssps.card_object AS 'Card Object'
            FROM projects pr
                     INNER JOIN components c ON pr.id = c.project_id
                     INNER JOIN subsets s ON c.id = s.component_id AND s.name NOT LIKE 'zzz%'
                     INNER JOIN proofgroup_milestones pgm
                                ON s.id = pgm.subset_id
                                    AND pgm.actual_date IS NULL
                                    AND pgm.estimated_date IS NOT NULL
                                    AND pgm.estimated_date < CURRENT_DATE
                                    AND pgm.applicable = 1
                     INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
                     INNER JOIN milestones m ON pm.milestone_id = m.id AND m.system_name = 'img_supp'
                     INNER JOIN cards ca ON s.id = ca.subset_id AND ca.active = 1 AND ca.do_not_compose = ''
                     INNER JOIN card_panels cp ON ca.id = cp.card_id
                     INNER JOIN card_images ci ON cp.id = ci.card_panel_id AND ci.image_received IS NULL
                     INNER JOIN subset_status_summary_panel_side sssps
                                ON cp.id = sssps.card_panel_id
                                    AND ci.card_panel_side = sssps.card_panel_side
            WHERE pr.active = 1
              AND pr.shipped_product = 0
              AND pr.is_test_project = 0
              AND pr.code NOT LIKE 'T%'
            ORDER BY pr.code, c.name, s.name, ci.image_name";

$activeListRes = mysql_query($activeListQ);
$oData = array();
$todayDate = date('Y-m-d');

function SFDisplayDTAsDate($dt)
{
    $d = '';

    if ($dt) {
        $d = $dt . 'T12:00:00-05:00';
    }

    return $d;
}

while ($activeListRow = mysql_fetch_assoc($activeListRes)) {
    $cardObject = json_decode($activeListRow['Card Object'], true);
    $retouchVendorId = $activeListRow['Retouch Vendor Id'];
    unset($activeListRow['Retouch Vendor Id']);
    unset($activeListRow['Card Object']);
    $activeListRow['Sched Img Est'] = '';
    $activeListRow['Sched R1 Est'] = '';
    $activeListRow['Sched F2P Est'] = '';
    $activeListRow['Retouch Vendor'] = '';
    $lateDateEst = null;
    $lateDateActual = null;

    if ($retouchVendorId) {
        $retouchVendor = $vendorsT->fetchById($retouchVendorId, true);

        if ($retouchVendor) {
            $activeListRow['Retouch Vendor'] = $retouchVendor->company;
        }
    }

    if ($cardObject) {
        if (isset($cardObject['imgPrepressInfo'])) {
            if (isset($cardObject['imgPrepressInfo']['estimated_date'])) {
                $activeListRow['Sched Img Est'] = SFDisplayDTAsDate($cardObject['imgPrepressInfo']['estimated_date']);

                if ($cardObject['imgPrepressInfo']['estimated_date']) {
                    $lateDateEst = $cardObject['imgPrepressInfo']['estimated_date'];
                }
            }

            if (isset($cardObject['imgPrepressInfo']['actual_date']) && $cardObject['imgPrepressInfo']['actual_date']) {
                $lateDateActual = $cardObject['imgPrepressInfo']['actual_date'];
            }
        }

        if (isset($cardObject['r1PrepressInfo'])) {
            if (isset($cardObject['r1PrepressInfo']['r1_proofs_estimated_date'])) {
                $activeListRow['Sched R1 Est'] = SFDisplayDTAsDate($cardObject['r1PrepressInfo']['r1_proofs_estimated_date']);
            }
        }

        if (isset($cardObject['f2pPrepressInfo'])) {
            if (isset($cardObject['f2pPrepressInfo']['estimated_date'])) {
                $activeListRow['Sched F2P Est'] = SFDisplayDTAsDate($cardObject['f2pPrepressInfo']['estimated_date']);
            }
        }
    }

    if ($lateDateActual // the milestone is complete
        || (!$lateDateEst // the milestone has not been scheduled
            || $lateDateEst >= $todayDate)) { // the milestone has been scheduled, but is NOT late
        continue;
    }

    $oData[] = $activeListRow;
}

echo json_encode($oData);
