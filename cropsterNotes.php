<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

$link = mysql_connect('10.224.160.21', 'rexuser', 'rex3dogs') or die('Could not connect: ' . mysql_error());
// echo 'Connected successfully';
mysql_select_db('topps_card_factory') or die('Could not select database');


// Performing SQL query
$query = 'SELECT id, code FROM projects WHERE active = 1 ORDER BY code';
$projects = mysql_query($query) or die('Query failed: ' . mysql_error());

// echo 'sss';

?>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>TCF :: Cropster Notes</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css">
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css">
    <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css">
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen">
    <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css">
    <link rel="stylesheet" href="../css/subset_images_info.css">
</head>

<body>
    <div id="contatiner">
        <div id="header">
            <div id="logo">
                <img src="../images/logo.png" title="Topps Card Factory">
            </div>
        </div>
        <div id="top_nav" class="nav_down bar_nav">
        </div>
        <div id="content">
            <div id="main_content" class="fullwidth">
                <h5>
                    Image View

                    <span id="project_info_holder">
                        <b>Project:</b>

                        <select id="project_select">
                            <option value="0">Project</option>
                            <?php 
                                while ($line = mysql_fetch_array($projects, MYSQL_ASSOC)) {
                                    echo '<option value="'.$line['id'].'">'.$line['code'].'</option>';
                                }
                            ?>
                        </select>

                        <b id="component_select_label_wrap">Component:</b>

                        <select id="component_select">
                        </select>

                        <b id="subset_select_label_wrap">Subset:</b>

                        <select id="subset_select">
                            
                        </select>
                        
                        | <b style="margin-left: 20px;">Search by Image Name:</b>

                        <input type="text" id="search_image_name" placeholder="Search" value=""/>
                        <a id="searchIN" class="btn btn-success searchIN" style="border: #ccc 1px solid; padding: 2px; margin-left: -4px; cursor: pointer">
                            <img src='images/magnify.gif' title='Search by Image Name'/>
                        </a>


                    </span>

                </h5>
               
                <table id="main_table" class="tablesorter tablesorter-default" role="grid">
                    <thead>
                        <tr class="tablesorter-headerRow" role="row">
                            <th data-column="0" class="tablesorter-header tablesorter-headerUnSorted" tabindex="0" scope="col" role="columnheader" aria-disabled="false" aria-controls="main_table" unselectable="on" aria-sort="none" aria-label="Image: No sort applied, activate to apply an ascending sort" style="user-select: none;">
                                <div class="tablesorter-header-inner">Image</div>
                            </th>
                            <th data-column="1" class="tablesorter-header tablesorter-headerUnSorted" tabindex="0" scope="col" role="columnheader" aria-disabled="false" aria-controls="main_table" unselectable="on" aria-sort="none" aria-label="Image Status: No sort applied, activate to apply an ascending sort" style="user-select: none;">
                                <div class="tablesorter-header-inner">Cropster Notes</div>
                            </th>
                            <th data-column="1" class="tablesorter-header tablesorter-headerUnSorted" tabindex="0" scope="col" role="columnheader" aria-disabled="false" aria-controls="main_table" unselectable="on" aria-sort="none" aria-label="Image Status: No sort applied, activate to apply an ascending sort" style="user-select: none;">
                                <div class="tablesorter-header-inner">Images</div>
                            </th>

                        </tr>
                    </thead>
                    <tbody id="images_wrap" aria-live="polite" aria-relevant="all">
                    </tbody>
                </table>
            </div>
            <div id="dmsubset_holder_33867"></div>
        </div>
        
    </div>
    <div id="footer">
       
        <p>Powered by <a href="http://www.rex3.com">Rex3</a></p>
        <div id="header_search_input_wrap" style="display: none;">
            <input type="text" id="header_search_input">
            <ul id="header_search_results"></ul>
        </div>
    </div>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>

    <script type="text/javascript">
        $( document ).ready(function() {
            
            $('#project_select').change(function () {
                $.ajax({
                    type: "GET",
                    async: true,
                    url: "_actionCropsterNotes.php",
                    data: "function=component&option="+$('#project_select').val(),
                    dataType: "text",
                    success: function(msg) {
                        $('#component_select').find('option').remove().end().append(msg);                              
                    }
                });
            });
            
            $('#component_select').change(function () {
                $.ajax({
                    type: "GET",
                    async: true,
                    url: "_actionCropsterNotes.php",
                    data: "function=subset&option="+$('#component_select').val(),
                    dataType: "text",
                    success: function(msg) {
                        $('#subset_select').find('option').remove().end().append(msg);                              
                    }
                });
            });
            
            $('#subset_select').change(function () {
                $.ajax({
                    type: "GET",
                    async: true,
                    url: "_actionCropsterNotes.php",
                    data: "function=list&option="+$('#subset_select').val(),
                    dataType: "text",
                    success: function(msg) {
                        // console.log(msg);
                        $('#images_wrap').find('tr').remove().end().append(msg);                              
                    }
                });
            });

            
            
            $('#searchIN').click(function () {
                console.log('aa');
                $.ajax({
                    type: "GET",
                    async: true,
                    url: "_actionCropsterNotes.php",
                    data: "function=search&option="+$('#search_image_name').val(),
                    dataType: "text",
                    success: function(msg) {
                        // console.log(msg);
                        $('#images_wrap').find('tr').remove().end().append(msg);                              
                    }
                });
            });

            


        });

    </script>
    
</body>

</html>
