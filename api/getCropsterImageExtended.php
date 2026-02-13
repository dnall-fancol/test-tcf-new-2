<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');

$imageName = null;

if (!empty($_REQUEST['imageName']))
    $imageName = trim($_REQUEST['imageName']);

if (!$imageName || !strlen($imageName))
	exit('Missing parameter: imageName');

$image = null;

function fetch_image($cars, $imageName) {
    $select = $cars->select()
                   ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
                   ->where($cars->getColumnName("originals") . ' = 1');

    return $cars->fetchRow($select);
}

try {
	$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');
	$car = fetch_image($cars, $imageName);

    if(!$car) {
        // if it cannot be found in prod, try the archive
        $cars = new CumulusAssetRecords('cumulus_mirror_topps_archive');
        $car = fetch_image($cars, $imageName);
    }

	//if found in new db then set image
	if ($car) {
		$thCol = $cars->getColumnName("Cropster Images 2");
		$image = $car->$thCol;
	} else {
		// not found in archive so check the pre-approved db
		require_once('../includes/db/db.CumulusQueuePreApproved.php');
		
		if (Zend_Registry::get("dbCumulusQueuePreApproved"))
		{
			Zend_Db_Table::setDefaultAdapter(Zend_Registry::get("dbCumulusQueuePreApproved"));
			$cars = new Zend_Db_Table('pre_approved_cropster');

			$select = $cars->select()
						   ->where('NameNoExt = ?', $imageName);

			$car = $cars->fetchRow($select);

			if ($car)
			{
				$image = $car["Cropster Images 2"];
			}
		}
	}
} catch (Exception $e) { }

header('Pragma: no-cache');

if (!$image) {
	header('Content-type: image/jpg');
	exit(file_get_contents('../images/imageNotFound.jpg'));
} else {
    header('Content-type: image/png');
    echo $image;
}

?>
