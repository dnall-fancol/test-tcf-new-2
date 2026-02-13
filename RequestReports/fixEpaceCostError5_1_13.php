<?php
require_once('class.EPaceObject.php');

$epace = new EPace(false);

$query = "SELECT *
        FROM jobcost
        WHERE
            jcmasterid = 85010
            AND jcactcost = 0";

if(($rows = $epace->query($query)) === false) throw new Exception($epace->getError());

$oneMonthAgoTime = strtotime('-31 days');

foreach($rows as $row)
{
    if(strtotime($row->jcstartdate) >= $oneMonthAgoTime)
    {
        echo date("m/d/Y", strtotime($row->jcstartdate))."<br/>";
        echo $row->ccmasterid."<br/>";
        echo $row->jcautoinc."<br/>";
    }
}
