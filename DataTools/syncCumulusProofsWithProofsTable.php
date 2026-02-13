<?php

require_once('../includes/config.inc.php');

//! this goes through all unpublished in cumulus and unpublishes them in the card factory by setting the date_published to 00-00
$res = mysql_query("SELECT
						cla.DATA_TABLE_COL
					FROM
						cumulus_mirror_topps_proofs.cudbm_lay_assetrecords cla
					WHERE
						cla.NAME='Published'");
						
$row = mysql_fetch_assoc($res);
$published_column_name = $row['DATA_TABLE_COL']; // ie FID_47656e58

$res = mysql_query("SELECT
						ar.RECORD_ID
					FROM
						cumulus_mirror_topps_proofs.cudbm_assetrecords ar
					WHERE
						ar.{$published_column_name}=''
					   OR
						ar.{$published_column_name}='0'
					   OR
						ar.{$published_column_name} IS NULL");

while($unpublished_row = mysql_fetch_assoc($res)) {
	mysql_query("UPDATE proof_sets ps SET ps.date_published='0000-00-00 00:00:00' 
				WHERE ps.cumulus_record_id='{$unpublished_row['RECORD_ID']}'");
}


//! this goes through all the card factory proof sets and makes sure that they still exist in cumulus
//* sometimes they are not just unpublished, but they can be completely removed from cumulus
$res = mysql_query("SELECT ps.cumulus_record_id 
					FROM proof_sets ps 
				    WHERE ps.cumulus_record_id IS NOT NULL 
					AND ps.cumulus_record_id!='0'
					AND ps.date_published!='0000-00-00 00:00:00'");

while($row = mysql_fetch_assoc($res)) {
	$resGetCumulus = mysql_query("SELECT ar.RECORD_ID
								  FROM cumulus_mirror_topps_proofs.cudbm_assetrecords ar
								  WHERE ar.RECORD_ID='{$row['cumulus_record_id']}'");
	// if there is no record in cumulus with this id, unpublish it from the factory							
	if(mysql_num_rows($resGetCumulus) == 0) {
		mysql_query("UPDATE proof_sets ps SET ps.date_published='0000-00-00 00:00:00' 
					 WHERE ps.cumulus_record_id='{$row['cumulus_record_id']}'");
	}
}

?>