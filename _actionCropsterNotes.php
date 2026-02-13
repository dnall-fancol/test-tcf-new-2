<?php

use mageekguy\atoum\report\fields\runner\result;

ini_set("max_execution_time", "160");
set_time_limit(160);

$link = mysql_connect('10.224.160.21', 'rexuser', 'rex3dogs') or die('Could not connect: ' . mysql_error());
mysql_select_db('topps_card_factory') or die('Could not select database');


$function = '';

if (isset($_GET['function'])) {
    $function = $_GET['function'];
}

$option = '';

if (isset($_GET['option'])) {
    $option = $_GET['option'];
}


if (isset($_GET['function']) && $_GET['function'] == 'component') {
    getComponent($option);
}elseif (isset($_GET['function']) && $_GET['function'] == 'subset') {
    getSubset($option);
}elseif (isset($_GET['function']) && $_GET['function'] == 'list') {
    getImagesList($option);
}elseif (isset($_GET['function']) && $_GET['function'] == 'search') {
    getImage($option);
}/*elseif (isset($_GET['function']) && $_GET['function'] == 'jobjacket') {
    foreach($targets as $target){  
        $target = explode('-', $target);
        insert(array($target[0]), $target[1], $email, $read_from);
    }
}*/

function getComponent($option){    
    
    // Performing SQL query
    $component = '<option value="0">Component</option>';
    $query = 'SELECT id, name FROM components WHERE project_id = '.$option.' ORDER BY name';
    $components = mysql_query($query) or die('Query failed: ' . mysql_error());
    while ($line = mysql_fetch_array($components, MYSQL_ASSOC)) {
        $component .= '<option value="'.$line['id'].'">'.$line['name'].'</option>';
    }

    echo $component;
}

function getSubset($option){    
    
    // Performing SQL query
    $subset = '<option value="0">Subset</option>';
    $query = 'SELECT id, name FROM subsets WHERE component_id = '.$option.' ORDER BY name';
    $subsets = mysql_query($query) or die('Query failed: ' . mysql_error());
    while ($line = mysql_fetch_array($subsets, MYSQL_ASSOC)) {
        $subset .= '<option value="'.$line['id'].'">'.$line['name'].'</option>';
    }

    echo $subset;
}

function getImagesList($option){    
    
    // Performing SQL query
    $list = '';
    $query = 'SELECT image_name, cropster_notes FROM cards
                INNER JOIN card_panels ON cards.id = card_panels.card_id
                INNER JOIN card_images ON card_images.card_panel_id = card_panels.id
                WHERE cards.subset_id = '.$option.' ';//ORDER BY name
    $lists = mysql_query($query) or die('Query failed: ' . mysql_error());
    while ($line = mysql_fetch_array($lists, MYSQL_ASSOC)) {
        // $subset .= '<option value="'.$line['id'].'">'.$line['name'].'</option>';
        $list .= '<tr role="row"><td>'.$line['image_name'].'</td><td>'.$line['cropster_notes'].'</td>';
        $list .= '<td><img src="https://toppscardfactory.rex3.com/api/getCropsterImage64.php?imageName='.$line['image_name'].'" img-alt="Image" img-top="" tag="card" style="width: 100px;"/></td></tr>';
        
        // https://toppscardfactory.rex3.com/api/getCropsterImage64.php?imageName=23BBFB_1002AF1
    }

    echo $list;
}


function getImage($option){    
    
    // Performing SQL query
    $list = '';
    $query = 'SELECT image_name, cropster_notes FROM cards
                INNER JOIN card_panels ON cards.id = card_panels.card_id
                INNER JOIN card_images ON card_images.card_panel_id = card_panels.id
                WHERE image_name = "'.$option.'" ';//ORDER BY name

                // var_dump($query);die;
    $lists = mysql_query($query) or die('Query failed: ' . mysql_error());
    while ($line = mysql_fetch_array($lists, MYSQL_ASSOC)) {
        // $subset .= '<option value="'.$line['id'].'">'.$line['name'].'</option>';
        $list .= '<tr role="row"><td>'.$line['image_name'].'</td><td>'.$line['cropster_notes'].'</td>';
        $list .= '<td><img src="https://toppscardfactory.rex3.com/api/getCropsterImage64.php?imageName='.$line['image_name'].'" img-alt="Image" img-top="" tag="card" style="width: 100px;"/></td></tr>';
        
        // https://toppscardfactory.rex3.com/api/getCropsterImage64.php?imageName=23BBFB_1002AF1
    }

    echo $list;
}

?>