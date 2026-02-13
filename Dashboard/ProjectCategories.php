<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectCategories.php');
require_once('../includes/class.Users.php');


$usersTable = new Users();
$user = $usersTable->fetchById($_SESSION['Login']['UserID']);
$categoriesTable = new ProjectCategories();

$message = '';
$active = '';
$category = '';

if (isset($_GET['name'])) {
    $name = $_GET['name'];
    $active = (isset($_GET["active"])) ? $_GET["active"] : '';
    $category = (isset($_GET["category"])) ? $_GET["category"] : '';
    $id = (isset($_GET["id"])) ? $_GET["id"] : '';

    mysql_query("START TRANSACTION");
    if ($name != '') {
        $name = preg_replace('/[^A-Za-z0-9\s]/', '', $name);
        if( $id != ''){
            $message = update(trim($name), $active, $category, $user->id, $id);
        }else{
            $message = insert(trim($name), $active, $category, $user->id);
        }
    }else{
        $message = '<center><font color="#FF0000"><big><strong>Please insert City and Project Category.</strong></big></font></center>'; 
    }

}elseif(isset($_GET['action']) && $_GET['action'] == 'delete'){
    $id = (isset($_GET["id"])) ? $_GET["id"] : '';
    $message = delete($id);
}

    function insert($name, $active, $category, $updated_by){    

        try{
            $select = "SELECT count(id) as count_row FROM project_categories WHERE name = '" . $name . "'";
            $count_exist = mysql_fetch_assoc(mysql_query($select));

            if($count_exist['count_row'] > 0){
                $message = '<center><font color="#FF0000"><big><strong>Project Category ID already exists:'. $name .'.</strong></big></font></center>';
            }else{
                
                $string_query = "INSERT INTO project_categories 
                                            (name, active, parent_project_category_id, updated_by) 
                                    VALUES "; 
                if($category == ''){
                    $string_query .= "('". $name ."', ".$active.", NULL, ".$updated_by.")"; 
                }else{
                    $string_query .= "('". $name ."', ".$active.", '".$category."', ".$updated_by.")"; 
                }
                                            
                if(mysql_query($string_query)){            
                    $message = '<center><font color="#1ea727"><big><strong>The Project Category was inserted successfully.</strong></big></font></center>';
                }else{	
                    $message = '<center><font color="#FF0000"><big><strong>Error try to insert.</strong></big></font></center>';
                }
            }
           
            mysql_query("COMMIT");
        }catch (Exception $e){
            mysql_query("ROLLBACK");
            echo $e->getMessage();	
        }
        return $message;
    }

    function update($name, $active, $category, $updated_by, $id){    

        try{
            $select = "SELECT count(id) as count_row FROM project_categories WHERE id = '" . $id . "'";
            $count_exist = mysql_fetch_assoc(mysql_query($select));


            if($count_exist['count_row'] == 0){
                $message = '<center><font color="#FF0000"><big><strong>Project Category ID not exists:'. $id .'.</strong></big></font></center>';
            }else{
                
                $string_query = "UPDATE project_categories 
                                    SET name='". $name ."', active='". $active ."',  updated_by='". $updated_by ."'  ";

                if($category != ''){
                    $string_query .= ", parent_project_category_id= ". $category ." ";
                }else{                    
                    $string_query .= ", parent_project_category_id= NULL ";
                }       

                $string_query .= " WHERE id = '" . $id . "'";
  
                if(mysql_query($string_query)){            
                    $message = '<center><font color="#1ea727"><big><strong>The Project Category was updated successfully.</strong></big></font></center>';
                }else{	
                    $message = '<center><font color="#FF0000"><big><strong>Error try to update.</strong></big></font></center>';
                }
            }
           
            mysql_query("COMMIT");
        }catch (Exception $e){
            mysql_query("ROLLBACK");
            echo $e->getMessage();	
        }
        return $message;
    }
    
    function delete($id){    

        try{

            $select = "SELECT count(*) as count_row FROM project_categories WHERE parent_project_category_id = " . $id . " "; 
            $count_exist = mysql_fetch_assoc(mysql_query($select));

            if($count_exist['count_row'] > 0){
                $message = '<center><font color="#FF0000"><big><strong>Sorry, It is not possible to delete this Projectcategory, this id is being used:'. $id .'.</strong></big></font></center>';
            }else{

                $string_query = "DELETE FROM project_categories WHERE id = " . $id . " and design_milestone_interval_id is null ";           
    
                if(mysql_query($string_query)){            
                    $message = '<center><font color="#1ea727"><big><strong>The Project Category was deleted successfully.</strong></big></font></center>';
                }else{	
                    $message = '<center><font color="#FF0000"><big><strong>Error try to delete.</strong></big></font></center>';
                }
            }
           
            mysql_query("COMMIT");
        }catch (Exception $e){
            mysql_query("ROLLBACK");
            echo $e->getMessage();	
        }
        return $message;
    }

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Project Categories</title>
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" href="../css/dash_project_details.css" type="text/css" />
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">
  
        <style>
            .divTableWithFloatingHeader{
                top: 25px;
            }
            .dataTables_paginate,
            .dataTables_info{
                margin-top: 25px;
            }
            #divAddProjCats input{
                margin-right: 20px;    
                margin-left: 7px;
            }
            .d-none{
                display: none;
            }
            .alert-message{
                margin-top: 10px;
                font-weight: 600;
            }
            .color-red{
                color: #dc3545;
            }
            .color-orange{
                color: orange;
            }
            i{                
                margin: 0 10px;
                cursor: pointer;
            }

            .addProjCat{
                margin-top: 1px;
                margin-right: 15px;
                font-weight: 300 !important;
                font-size: 12px !important;
                cursor: pointer;
                font-size: 11px;
                font-weight: 700;
                padding: 5px 0 0 15px;
            }

            .header{
                text-align: center;
            }
            #main_content{
                background: #fff url(../ObjectManagementTools/ui/bg_ip.png) repeat-x;
                -moz-border-radius-bottomright: 5px;
                -webkit-border-bottom-right-radius: 5px;
                -moz-border-radius-bottomleft: 5px;
                -webkit-border-bottom-left-radius: 5px;
                border-top: 1px solid #bdbdbd;
                padding: 19px;    
                margin-top: -10px;
            }

            .fullwidth {
                margin-left: 0px !important;
            }
            .input-container select {
                margin-left: 70px;
                padding: 5px !important;
                width: 360px;
            }
            .attention-box .input-container input[type=text] {
                width: 360px !important;
            }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/attention_box.js?v=1"></script>
    <div id="content">
    <div class="header ">            
        <!-- <span class="addProjCat"><img src="../ObjectManagementTools/ui/add.png" title="Add Subset"> Add a Project Category</span> -->
    </div>
    <br class="clear">

        <div id="main_content" class="fullwidth">
           
           <div class="container">
                <div class="alert-message"><?php echo  $message;?></div>
                <table cellpadding="0" cellspacing="0" id="projCatDetailTable">
                        <thead>
                            <tr>
                                <th id="action" class="" style="    text-align: center;"><span class="addProjCat"><img src="../ObjectManagementTools/ui/add.png" title="Add New"> Add New</span></th>
                                <th id="dash_name" class="removable">Name</th>
                                <th id="dash_active" class="removable">Active</th>
                                <th id="dash_category" class="removable">Parent Category</th>
                            </tr>
                        </thead>
                        <tbody id="table_body">
                            <?php
                                    $projCats = mysql_query("SELECT * FROM project_categories ORDER BY name");
                                    while($projCat = mysql_fetch_assoc($projCats))
                                    {
                                        $category = '';
                                        if($projCat['parent_project_category_id'] > 0){
                                            $categories = $categoriesTable->fetchById($projCat['parent_project_category_id']);
                                            $category = $categories['name'];
                                        }
                            ?>
                                        <tr class="projCatRow" id="projCat_<?php echo $projCat['id']; ?>">
                                            <td style="text-align: center;"> <img src="../ObjectManagementTools/ui/edit.png" class="edit_panel editProjCat" alt="Edit Project Caterory" title="Edit Project Caterory"  data-id="<?php echo $projCat['id'];?>" 
                                                                                                                            data-name="<?php echo $projCat['name']; ?>" 
                                                                                                                            data-active="<?php echo $projCat['active']; ?>" 
                                                                                                                            data-category="<?php echo $projCat['parent_project_category_id']; ?>">
                                                                            <img class="deleteProjCat" src="../ObjectManagementTools/ui/delete.png" alt="Delete Project Caterory" title="Delete Project Caterory"   data-id="<?php echo $projCat['id'];?>"> </td>
                                            <td> <?php echo $projCat['name']; ?> </td>
                                            <td> <input type="checkbox" <?php echo ($projCat['active'] == 1) ? 'checked' : ''; ?>  disabled="disabled"> </td>
                                            <td> <?php echo $category; ?> </td>
                                        </tr>
                            <?php } ?>        
                        </tbody>
                </table>

            </div>
        </div>
</div>

<script type="text/javascript">
 

    function isNumber(n) {
        return !isNaN(parseFloat(n)) && isFinite(n);
    }

    $(document).ready(function() {
		var ctrlPressed = false;
		$(window).keydown(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = true;
		  }
		}).keyup(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = false;
		  }
		});

		
        history.pushState(null, "", "ProjectCategories.php");

       implementDatatables();

       function implementDatatables()
       {
                    $("#projCatDetailTable").dataTable({
                		// "aaSorting": [],
                        // "aaSorting": [[1,'asc']],
                        "aaSorting": [[1,'asc'], [2,'asc']],
                        "iDisplayLength": 999999,
                        "aoColumns": [
                        null,
                        null,
                        null,
                        null
						// { "bVisible": false }
                		],
                        "bAutoWidth": false,
                        "oLanguage": {
                			"sLengthMenu": 'Display <select>'+
								'<option value="99999">All</option>'+
                				'<option value="15">15</option>'+
                				'<option value="30">30</option>'+
                				'<option value="45">45</option>'+
                			 	'</select> records'
                		}
                	});
                $("#projCatDetailTable").stickyTableHeaders();
       }

       
		$("#projCatDetailTable_length").append($("#DashFilters"));

        $("#projCatDetailTable").find("tr").find(".all_approved").each(function() {
            $(this).parent().addClass("green");
        });


        $('.addProjCat').live('click', function() {
            var selectObj = "{items:["
                <?php
                echo "selectObj += \" {name:'',value:''},\" \r\n";
                    foreach( $categoriesTable->fetchAll() as $cat ) {
                        echo "selectObj += \" {name:'". $cat["name"] ."',value:'". $cat["id"] . "'},\" \r\n";
                    }
                ?>
            selectObj += "]}";



            AttentionBox.showMessage("Add a Project Category",
            {
                modal  : true,
                buttons :
                [
                    { caption : "Cancel", cancel: true, important: true },
                    { caption : "Save" }
                ],
                inputs :
                [
                    {caption: "Name", value: "", required: true},
                    {caption: "Active", value: "checker_1", required: false},
                    {caption: "Assign to Parent Category", value: "generalSelect~~" + selectObj }
                ],
                callback: function(action, inputs)
                {

                    if (action != "CANCELLED")
                    {
                            
                            if($.trim(inputs[0].value) != ''){
                                var checked = 0;
                                if(inputs[1].checked == true){
                                    checked = 1;
                                }
                                window.location = "ProjectCategories.php?action=add&name="+inputs[0].value+"&active="+checked+"&category="+inputs[2].value;  
                            }

                    }

                }
            });
        });


    $('.editProjCat').live('click', function() {
        var edit_panel_button = $(this);

        if(edit_panel_button.attr("data-active") == 1){
           var checked = "checker_1";
        }else{                
           var checked = "checker_0";
        }

        var selectObj = "{items:["
                <?php
                echo "selectObj += \" {name:'',value:''},\" \r\n";
                    foreach( $categoriesTable->fetchAll() as $cat ) {
                        echo "selectObj += \" {name:'". $cat["name"] ."',value:'". $cat["id"] . "'},\" \r\n";
                    }
                ?>
            selectObj += "]}";



        AttentionBox.showMessage("Edit a Project Category",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Name", value: $(this).attr("data-name"), required: true},
				{caption: "Active", value: checked, required: false},
                {caption: "Assign to Parent Category", value: "generalSelect~~" + selectObj },
                {caption: "Id", value: "hidden~~"+$(this).attr("data-id"), required: true}
            ],
            callback: function(action, inputs)
            {

                if (action != "CANCELLED")
                {
                        
                        console.log(inputs);
                        if($.trim(inputs[0].value) != ''){
                            var checked = 0;
                            if(inputs[1].checked == true){
                                checked = 1;
                            }
                            window.location = "ProjectCategories.php?action=add&name="+inputs[0].value+"&active="+checked+"&category="+inputs[3].value+"&id="+inputs[2].value;  //
                        }

                }

            }
        });


        $('select[name=2]').val( edit_panel_button.attr("data-category"));

        $("select[name=2] option[value='"+edit_panel_button.attr("data-id")+"']").remove();

	});


    $('.deleteProjCat').live('click', function() {
        
        var projectCatI = $(this).attr("data-id");

        AttentionBox.showMessage('The project Category will be deleted!',
        {
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Delete" }
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {

                    window.location = "ProjectCategories.php?action=delete&id="+projectCatI;
                    $("#panel_" + projectCatI).fadeOut();

                }

            }
        });
    });

});
</script>

<script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
<script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>

<?php include('../includes/footer.php'); ?>