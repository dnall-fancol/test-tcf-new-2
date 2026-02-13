<?php
require_once('../login/loginChecker.php');

    if( isset($_REQUEST['code']) && !empty($_REQUEST['code']) ){

        $projectCode = strtoupper(trim($_REQUEST['code']));

        mysql_select_db('topps_card_factory', mysql_connect("10.224.160.21","rexuser","rex3dogs") ) or die('Could not select database.');

        $select = "SELECT
          proj.id         AS project_id,
          proj.code       AS project_code,
          sub.id          AS subset_id,
          sub.name        AS subset_name,
          inks.name       AS ink_name,
          subInks.id      AS sub_ink_id,
          subInks.opaque  AS sub_ink_opaque,
          subInks.front   AS sub_ink_on_front,
          subInks.back    AS sub_ink_on_back,
          subInks.ink_id  AS ink_id,
          ( SELECT 
              COUNT(cards.id) AS card_count
            FROM cards
            WHERE cards.subset_id = sub.id
            AND cards.active = 1
            AND cards.do_not_compose = '') AS sub_card_count

        FROM subset_inks AS subInks
          LEFT JOIN inks ON subInks.ink_id = inks.id
          LEFT JOIN subsets AS sub ON subInks.subset_id = sub.id
          LEFT JOIN components AS cmp ON cmp.id = sub.component_id
          LEFT JOIN projects AS proj ON proj.id = cmp.project_id
          
        WHERE proj.code = '" . $projectCode . "'"; 

        $export = mysql_query ( $select ) or die ( "Sql error : " . mysql_error( ) );

        $fields = mysql_num_fields ( $export );

        $header = "";
        for ( $i = 0; $i < $fields; $i++ )
        {
            $header .= mysql_field_name( $export , $i ) . "\t";
        }

        $data = "";
        while( $row = mysql_fetch_row( $export ) )
        {
            $line = '';
            foreach( $row as $value )
            {                                            
                if ( ( !isset( $value ) ) || ( $value == "" ) )
                {
                    $value = "\t";
                }
                else
                {
                    $value = str_replace( '"' , '""' , $value );
                    $value = '"' . $value . '"' . "\t";
                }
                $line .= $value;
            }
            $data .= trim( $line ) . "\n";
        }
        $data = str_replace( "\r" , "" , $data );

        if ( $data == "" )
        {
            $data = "\n(0) Records Found!\n";                        
        }

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$projectCode.".xls");
        header("Pragma: no-cache");
        header("Expires: 0");
        print "$header\n$data";

    }else{
        ?>
        <form >
            <label>Project Code:</label>
            <input name="code" type="text"/>
            <input name="submit" type="submit" value="Submit">
        </form>
        <?php
        
    }
?>

