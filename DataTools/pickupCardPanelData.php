<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../includes/config.inc.php');
require_once('../includes/class.CardPanel.php');
require_once('../includes/class.CardSubject.php');
require_once('../dashboard/class.OSLEFuncs.php');
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');


// $subsetIds = array(
//     26828,
//     26829,
// );


$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();

$project_id = '';
$components = array();
$subsets = array();
$message = '';

if(isset($_GET['projectId'])){
    $project_id = $_GET['projectId'];
}

if (isset($_GET['subset_ids']) && isset($_GET['projectId'])){
    
    $subset_id = $_GET['subset_ids'];
    
    $subsetIds =  explode(',',$subset_id);
    $project = $projectsTable->fetchById($project_id);
    $subset = $_GET['subset_ids'];  
    $subset_ = $subsetsTable->fetchById($subset_id);
       
    if($_GET['logo_pu'] == 1){
        $message = updateCardPanels('logo_position', $subsetIds);
    }

    if($_GET['frame_pu'] == 1){
        $message = updateCardPanels('frame_override', $subsetIds);
    }

    if($_GET['orientation_pu'] == 1){
        $message = updateOrientations($subsetIds);
    }
}

$subset_board_id = '';

$projects = $projectsTable->fetchActive('code ASC');


function updateCardPanels($type, Array $subsetIds, $back = false) {
    try{
        if (!($type == 'logo_position' || $type == 'frame_override')) {
        throw new Exception('Error: $type must be "logo_position" or "frame_override".');
        }            
        $fieldName = $type . '_' . ($back ? 'back' : 'front');
        $query = "select (
                    select distinct cps." . $fieldName . "  
                    from card_panels cps
                    inner join cards cs on cs.id = cps.card_id
                    inner join subsets subs on subs.id = cs.subset_id
                    inner join components comps on comps.id = subs.component_id
                    inner join projects ps on ps.id = comps.project_id 
                    where ps.code = substr(cid.pickup_image, 1, 6)
                    and cs.topps_card_id = substr(cid.pickup_image, 8, 4)) as " . $fieldName . ", 
                    cpd.id as card_panel_id
                from card_panels cpd
                inner join card_images cid on cid.card_panel_id = cpd.id
                inner join cards cd on cd.id = cpd.card_id
                where cd.subset_id in (" . implode(",", $subsetIds) . ") ";

        $result = mysql_query($query);

        $cpt = new CardPanels();

        mysql_query('START TRANSACTION');

        while ($row = mysql_fetch_assoc($result)) {
            if (strlen($row[$fieldName]) > 0) {
                $cardPanel = $cpt->fetchById($row['card_panel_id']);
                $cardPanel->$fieldName = $row[$fieldName];
                $cardPanel->save();

                // echo 'Set card_panels.' . $fieldName 
                //     . ' to ' . $row[$fieldName] 
                //     . ' where ID = ' . $cardPanel->id
                //     . "\n";
            }
        }

        $message = '<center><font color="#1ea727"><big><strong>The update was successful.</strong></big></font></center>';
        mysql_query('COMMIT');
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
    return $message;
}

function updateOrientations(Array $subsetIds) {
    try{
        $query = "select (
                    select distinct csubs.orientation
                    from card_subjects csubs
                    inner join card_panels cps on cps.id = csubs.card_panel_id
                    inner join cards cs on cs.id = cps.card_id
                    inner join subsets subs on subs.id = cs.subset_id
                    inner join components comps on comps.id = subs.component_id
                    inner join projects ps on ps.id = comps.project_id 
                    where ps.code = substr(cid.pickup_image, 1, 6)
                    and cs.active and csubs.subject_number = 1
                    and cs.topps_card_id = substr(cid.pickup_image, 8, 4)) as orientation, 
                    cpd.id as card_panel_id
                from card_subjects csubd
                inner join card_panels cpd on cpd.id = csubd.card_panel_id
                inner join card_images cid on cid.card_panel_id = cpd.id
                inner join cards cd on cd.id = cpd.card_id
                where cid.card_panel_side = 'F'
                and cd.subset_id in (" . implode(",", $subsetIds) . ") ";

        $result = mysql_query($query);

        $cpt = new CardPanels();
        $cst = new CardSubjects();

        mysql_query('START TRANSACTION');

        while ($row = mysql_fetch_assoc($result)) {
            if ($row['orientation'] == 'H') {
                $cardPanel = $cpt->fetchById($row['card_panel_id']);
                $cardPanel->orientation = $row['orientation'];
                $cardPanel->save();

                // echo 'Set card_panels.orientation to ' . $row['orientation'] 
                //     . ' where ID = ' . $cardPanel->id
                //     . "\n";

                $querySL = "SELECT sl.id
                            FROM card_panels cp
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN subject_lists sl ON co.project_id = sl.project_id
                            WHERE
                                cp.id={$row['card_panel_id']}
                                AND sl.completed_upload=1
                            ORDER BY sl.id DESC
                            LIMIT 1";

                $resultSL = mysql_query($querySL);

                $rowSL = mysql_fetch_assoc($resultSL);

                $cardSubjects = $cst->fetchByCardPanelId($row['card_panel_id']);
                foreach ($cardSubjects as $cardSubject) {
                    $oldOrientation = $cardSubject->orientation;
                    $newOrientation = $row['orientation'];
                    $cardSubject->orientation = $row['orientation'];
                    $cardSubject->save();

                    // echo 'Set card_subjects.orientation to ' . $row['orientation'] 
                    //     . ' where ID = ' . $cardSubject->id
                    //     . "\n";

                    OSLEFuncs::set_history('orientation', $newOrientation, $oldOrientation,
                        $cardSubject->id, 1,
                        $rowSL['id'], 'Orientation updated from Pickup Orientation module.');

                }
            }
        }

        $message = '<center><font color="#1ea727"><big><strong>The update was successful.</strong></big></font></center>';
        mysql_query('COMMIT');

    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
    return $message;
}

?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Pick Up Card Panel Data</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">
        
        <link href="../css/html5tooltips.css" rel="stylesheet">
        <link href="../css/html5tooltips.animation.css" rel="stylesheet">


        <style type="text/css">
            /* #subset_select{ height: 140px;} */
            #image_filters {
                margin-top: 10px;
                width: 100%;
                clear: both;
                display: inherit;
            }

            #image_filters > div {
                display: inline;
                margin-right: 20px;
            }

            #image_filters span {
                margin-right: 10px;
            }
            .main_label {
                font-weight: 800;
                font-size: 12px;
                margin-right: 7px;
                text-transform: uppercase;
            }
            .btn {
                display: inline-block;
                font-weight: 400;
                color: rgb(33, 37, 41);
                text-align: center;
                vertical-align: middle;
                user-select: none;
                background-color: transparent;
                font-size: 1rem;
                line-height: 1.5;
                border-width: 1px;
                border-style: solid;
                border-color: transparent;
                border-image: initial;
                padding: 0.375rem 0.75rem;
                border-radius: 0.25rem;
                text-decoration: none !important;
                transition: color 0.15s ease-in-out 0s, background-color 0.15s ease-in-out 0s, border-color 0.15s ease-in-out 0s, box-shadow 0.15s ease-in-out 0s;
            }
            .btn-info {
                color: #17a2b8;
                background-color: transparent;
                background-image: none;
                border-color: #17a2b8;
            }
            .btn-info:hover {
                color: #fff !important;
                background-color: #17a2b8;
                border-color: #17a2b8;
            }
            #action_buttons{
                /* margin-top: 20px; */
            }
            .d-none{
                display: none;
            }
            .alert-message{
                margin-top: 10px;
                font-weight: 600;
            }

            .btn-info.disabled, .btn-info:disabled {              
                opacity: 0.65; 
                cursor: not-allowed;
            }

            h4{font-weight: bold;}

            .subset_check{
                margin-right: 5px;
                vertical-align: middle;
            }
            .col-xs-6 {
                /* width: 50%; */
                position: relative;
                min-height: 1px;
                padding-right: 15px;
                padding-left: 15px;
                float: left;
            }
        </style>
    </head>
    
 <div class="loader dnone"></div>   
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            
            <h4>Pick Up Card Panel Data

                    <span id="project_info_holder">
                        <b style="margin-left: 40px;" class="main_label">Project:</b>

                        <select id="project_select">
                            <option value="0">Project</option>
                            <?php 
                            foreach ($projects as $project_) {

                                if (/*isset($project) && */$project_['id'] == $project_id)
                                    $selected = " selected='selected' ";
                                else
                                    $selected = '';

                                echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
                            }
                            ?>
                        </select>

                       
                            <div id="image_filters" class=""></div>   
                        
            </h4>
                        <br/>

                        

                        <div class="row">
                            <div id="subset_select" class="col-xs-6">
                                <?php
                                    if(!$project_id) echo "<span style='font-weight: 900; color: red;'>Please select a project</span>";
                                ?>
                                <?php if($project_id !='' && isset($project_id)){ ?>
                                    <table class="subset_select" style="width: auto;" class="table table-bordered table-condensed table-hover table-striped">
                                        <thead>
                                            <tr>
                                                <th scope="col">Select one or more subsets:</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-left">
                                            <?php 
                                                    $res = mysql_query("SELECT su.name, su.id, co.name AS component_name
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    WHERE
                                                        pr.id={$project_id}
                                                        AND su.is_master_multi=0
                                                    ORDER BY su.name"); //co.name, 

                                                    while ($subset = mysql_fetch_assoc($res)) {
                                                        $subset_o = $subsetsTable->fetchById($subset['id']);
                                                        $subset_name_ = ($subset_o) ? $subset_o->gName() : $subset['name'];

                                                        echo '<tr>';
                                                        echo "  <td class='subset'><input class='subset_check' type='checkbox' id='{$subset['id']}' > <label for='{$subset['id']}' class='subset-label' data-id='{$subset['id']}'> {$subset_name_}</label></td>";
                                                        echo '</tr>';
                                                    }
                                            ?>
                                        </tbody>
                                    </table>
                                <?php  }  ?>
                            </div>
                            <div  class="col-xs-6">
                                <button id="addPickup" class="btn btn-info <?php if($project_id == ''){ echo 'd-none';} ?>" disabled>
                                    Perform Pickup for Selected Subsets
                                </button>  
                                
                                <div id="action_buttons">
                                    <div class="alert-message"><?php echo  $message;?></div>
                                </div>

                            </div>
                        </div>
                    </span>



                <div id="image_filters"></div>                
                <span id="right_top_menu"></span>     
                
    </div>

<script src="../script/jquery-1.9.1.min.js"></script>
<script src="../script/project_multiselects.js?v=3"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />


<script type="text/javascript">
    

    var $image_filters = $('#image_filters');
    var project_id = '<?php echo $project_id; ?>';

    $(document).ready(function(){
    
        
	    $('#project_select').change(function () {
            var id = $(this).val();
            if(!id || id == "0"){     
                $( "#addPickup" ).addClass( "d-none" );  
            }else{
                $( "#addPickup" ).removeClass( "d-none" );  
            }         
                        
            if (id == 0) {
                return;
            }
            history.pushState(null, "", "pickupCardPanelData.php?projectId="+id);
        });
        

        $('#addPickup').click(function () {
            $.confirm({
                    title: 'Confirm Pickup Card Panel Data',
                    content: 'Are you sure you want to Pickup Card Panel Data?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({                                        
                                            title: "Updating!",
                                            text: "Please wait.",
                                            imageUrl: '../images/loader_animation.gif',
                                            imageWidth: 400,
                                            imageHeight: 200,
                                            timer: 3000,
                                            showConfirmButton: false

                                        }, function(){
                                            
                                    });
                                var project_id = $('#project_select').val();
                                var subset_ids = $('#subset_select').val();
                                var logo_pu = 0;
                                var frame_pu = 0;
                                var orientation_pu = 0;

                                if( $('#logo_pu').prop('checked') ) {
                                    logo_pu = 1;
                                }
                                if( $('#frame_pu').prop('checked') ) {
                                    frame_pu = 1;
                                }
                                if( $('#orientation_pu').prop('checked') ) {
                                    orientation_pu = 1;
                                }

                                var _checked = [];
                                $('.subset_check:checked').each(function(){
                                    _checked.push($(this).attr("id"));
                                });

                                window.location = "pickupCardPanelData.php?projectId="+project_id+"&subset_ids="+_checked+"&logo_pu="+logo_pu+"&frame_pu="+frame_pu+"&orientation_pu="+orientation_pu; 


                            }
                        },
                    }
                });
                
        });
        
    

        $('body').on('click', '#subset_select .subset .subset-label', function(){
            var id = $(this).data("id");
            if( $('#'+id).is(':checked') ) {
                $(this).parent().css('background', '');
            }else{
                $(this).parent().css('background', '#f0f0f0');
            }

            var checked = $(".subset_check:checked").length;
            
            if(checked > 0){
                $( "#addPickup" ).prop( "disabled", false );
            }else{                
                $( "#addPickup" ).prop( "disabled", true );
            }


        })

        $('body').on('click', '#subset_select .subset .subset_check', function(){
            
            if( $(this).is(':checked') ) {
                $(this).parent().css('background', '#f0f0f0');
            }else{
                $(this).parent().css('background', '');
            }

                var checked = $(".subset_check:checked").length;
                if(checked > 0){
                    $( "#addPickup" ).prop( "disabled", false );
                }else{                
                    $( "#addPickup" ).prop( "disabled", true );
                }
        })
});

        $(document).ready(function () {
            <?php //if($load_images) { ?>
            var $logo_filter_wrap = $('<div><label class="main_label">Logos</label></div>');
            var $frame_filter_wrap = $('<div><label class="main_label">Frames</label></div>');
            var $orientation_filter_wrap = $('<div><label class="main_label">Orientations</label></div>');
            
            
            $logo_filter_wrap.append('<span><input class="image_filter_input" type="checkbox" checked="checked" id="logo_pu" value="1"/></span>');    
            $frame_filter_wrap.append('<span><input class="image_filter_input" type="checkbox" checked="checked" id="frame_pu" value="1"/></span>');
            $orientation_filter_wrap.append('<span><input class="image_filter_input" type="checkbox" checked="checked" id="orientation_pu" value="1"/></span>');
           
            

            $image_filters.append('<div><label class="main_label" style="margin-left: 40px;">Pickup:</label></div>').append($logo_filter_wrap).append($frame_filter_wrap).append($orientation_filter_wrap);

            var project_id = '<?php echo $project_id ?>';
            
            history.pushState(null, "", "pickupCardPanelData.php?projectId="+project_id);
                             
            if(project_id != ''){
                if($('#subset_select').val().length > 1){
                    $( "#addPickup" ).prop( "disabled", false );
                }else if($('#subset_select').val() != 0){
                    $( "#addPickup" ).prop( "disabled", false );
                }else{                
                    $( "#addPickup" ).prop( "disabled", true );
                }
            }

        });

    function checkHeight( obj ){
        /*************************************************************************************
        * Function triggered for TextArea onBlur event.
        * ************************************************************************************
        * This function fix the element height when user delete an Asset line
        *************************************************************************************/

        var content = obj.value;
        
        //replacing new line with comma
        var txt = content.replace( /(\r\n|\n|\r)/gm, "," );

        content = '';
        var txtArr = txt.split(',');
        for( var k=0; k < txtArr.length; k++ ){
            if( txtArr[k] == '' ){
                //remove empty elements
                txtArr.splice( k, 1 );
                k--;
            }else{
                //adding cleaned elements
                content += txtArr[k] + ',';
            }
        }
        
        obj.value = '';
        obj.value = content.replace( /,/g, "\n");
        obj.style.height = 'auto';
        obj.style.height = obj.scrollHeight + 'px';
        removeClass( obj.id );
    }

</script>
 
 <script src="../script/html5tooltips.js"></script>
 <?php include('../includes/footer.php'); ?>