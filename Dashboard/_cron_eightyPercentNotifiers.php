<?php

set_time_limit(1600);
ini_set("max_execution_time", "1600");
ini_set("memory_limit", "3G");

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.EightyPercentImageReports.php');
require_once('../Dashboard/class.EightyPercentImages.php');

$reportRes = EightyPercentImages::summaryReportQuery(0, true);
$usersT = new Users();
$eiT = new EightyPercentImageReports();
$userOrganizedReports = array();

while($row = mysql_fetch_assoc($reportRes)) {
    if ($row['username']) {
        if(!isset($userOrganizedReports[$row['username']])) {
            $userOrganizedReports[$row['username']] = array(
                'user' => $usersT->fetchByUserName($row['username']),
                'summary' => array(),
            );
        }

        $userOrganizedReports[$row['username']]['summary'][] = $row;
    }
}

$eightyPercentLink = URL_APPLICATION_BASE . "Dashboard/EightyPercentSummary.php";

foreach($userOrganizedReports as $emailInfo) {
    $message = "<html><head></head><body>";

    $message .= "<div><h3><a href='{$eightyPercentLink}'>80% Image Report Summary</a></h3></div><br/>";

    $message .= "<div>
                <table style='border: 1px solid #ccc; width: 100%;' width='100%' border='1' cellpadding='0' cellspacing='0'>
                    <thead>
                    <tr>
                        <th align='center'>Project</th>
                        <th align='center'>Subset/Board</th>
                        <th align='center'>Side</th>
                        <th align='center'>Expected</th>
                        <th align='center'>Ready</th>
                        <th align='center'>%</th>
                        <th align='center'>Received</th>
                        <th align='center'>Pickups</th>
                        <th align='center'>Missing</th>
                        <th align='center'>Added</th>
                    </tr>
                    </thead>
                    <tbody>";

    foreach ($emailInfo['summary'] as $row) {
        $createdDisplay = date('n/j', strtotime($row['created_at']));
        $percent = EightyPercentImages::calculatePercentage($row['images_expected'], $row['images_ready']);

        $message .= "<tr>
            <td align='center'>{$row['code']}</td>
            <td align='left'>{$row['name']}</td>
            <td align='center'>{$row['side']}</td>
            <td align='center'>{$row['images_expected']}</td>
            <td align='center'>{$row['images_ready']}</td>
            <td align='center'>{$percent}%</td>
            <td align='center'>{$row['images_received']}</td>
            <td align='center'>{$row['images_pickups']}</td>
            <td align='center'>{$row['images_missing']}</td>
            <td align='center'>{$createdDisplay}</td>
        </tr>";
    }

    $message .= "</tbody>
                </table>
            </div>";

    $message .= "</body></html>";

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    if(TCF_APP_ENV == 'PROD') {
        $mail->addTo($emailInfo['user']->email, $emailInfo['user']->getFullName());

        if ($emailInfo['user']->email !== "lmicali@collectfanatics.com") {
            $mail->addTo("lmicali@collectfanatics.com", "Loretta Micali");
        }
    } else {
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    }

    $mail->setFrom("noreply@rex3.com", "TCF Images");
    $mail->setSubject("Eighty Percent Image Summary");

    $mail->setBodyHtml($message);

    try {
        $mail->send();

        foreach($emailInfo['summary'] as $eiRow) {
            $ei = $eiT->fetchById($eiRow['id']);
            $ei->notifier_sent = 1;
            $ei->save();
        }
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}