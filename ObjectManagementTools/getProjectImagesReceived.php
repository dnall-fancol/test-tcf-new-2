<?php
	
        include("includes/Conn.php");
        
        $res1 = mysql_query("SELECT 
                                DATA_TABLE_COL 
                             FROM 
                                cudbm_lay_assetrecords 
                             WHERE 
                                NAME='NameNoExt' 
                             LIMIT 1");
        
        if(mysql_num_rows($res1) > 0)
        {
            $obj1 = mysql_fetch_object($res1);
            
            if(is_object($obj1))
            {
                $columnHeaderName = $obj1->DATA_TABLE_COL;
            }
        }

		/*$res2 = mysql_query("SELECT 
                                DATA_TABLE_COL 
                             FROM 
                                cudbm_lay_assetrecords 
                             WHERE 
                                NAME='Topps Project Name' 
                             LIMIT 1");
        
        if(mysql_num_rows($res2) > 0)
        {
            $obj2 = mysql_fetch_object($res2);
            
            if(is_object($obj2))
            {
                $columnHeaderNameProject = $obj2->DATA_TABLE_COL;
            }
        }*/
        
        $res = mysql_query("SELECT
                                COUNT(DISTINCT cudbm_assetrecords.{$columnHeaderName}) AS imagesReceived
                            FROM 
                                cudbm_assetrecords
                            WHERE
                                cudbm_assetrecords.{$columnHeaderName} LIKE '{$_REQUEST['projectCode']}\_%'");
                         
        if(mysql_num_rows($res) > 0)
        {
            $obj = mysql_fetch_object($res);
        
            if(is_object($obj))
            {
                $totalImagesReceived = $obj->imagesReceived;    
            }
        }
        
        echo "{$totalImagesReceived}";
            
?>