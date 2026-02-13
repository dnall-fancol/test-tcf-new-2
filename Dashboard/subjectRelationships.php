<?php
    require_once('../login/loginChecker.php');
    $res_proj = mysql_query("SELECT * FROM projects WHERE active=1 ORDER BY code");

    $id = null;

    if(isset($_REQUEST['id'])) {
        $id = $_REQUEST['id'];
    }
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Subject Relationships</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles_no_tables.css"/>
        <script type='text/javascript' src='https://www.google.com/jsapi'></script>
        <style type="text/css">
            #contatiner {
                width: 100%;
            }
            #content {
                padding-left: 0px;
                padding-right: 15px;
                width: auto;
            }
            #main_content {
                width: auto;
            }
            #subsets {
                display: none;
            }
            #tree_viewer, #card_image_selector {
                float: left;
            }
            #card_image_selector {
                width: 150px;
                margin-top: 10px;
            }
            #card_image_selector .pu_image_str {
                text-decoration: none;
            }
            #card_image_selector .pu_image_str:hover {
                text-decoration: underline;
                cursor: pointer;
            }
            #tree_viewer {
                text-align: center;
                margin-top: 10px;
            }
            #subsets {
                margin-left: 25px;
            }
            .tree_image { display: block; text-align: center; margin: 0 auto; height: 100px; }
        </style>
	</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div id='filters'>
                <select id="projects">
                    <option value="">Projects</option>
                    <?php
                        while($project = mysql_fetch_assoc($res_proj)) {
                            echo "<option value='{$project['id']}'>{$project['code']}</option>";
                        }
                    ?>
                </select>
                <select id="subsets">
                </select>
            </div>
            <select id="toggle_show_type">
                <option selected="selected" value='licensor'>Licensor</option>
                <option value='image'>Image</option>
            </select>
            <div id="card_image_selector">

            </div>
            <div id="tree_viewer">

            </div>
        </div>
    </div>
<script type='text/javascript'>
    function t() {

    }
    google.load('visualization', '1', {packages:['orgchart']});
    google.setOnLoadCallback(t);
</script>
<script type="text/javascript">
    var toggle_show_type = 'licensor';

    $(document).ready(function() {
        var project_id, subset_id, selected_image_id, selected_image_pickup_name, data, rows, id = null, inactives = [];

        $('#projects').change(function() {
            project_id = $(this).val();
            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: "getSubsetsFromProject=1&projectId="+project_id+"&return_array=1",
                dataType: "json",
                success: function(data) {
                    $('#subsets').empty();
                    $('#subsets').append("<option value='0'>Subsets</option>");
                    $.each(data, function() {
                        $('#subsets').append("<option value='"+this.id+"'>"+this.name+"</option>");
                    });
                    $('#subsets').show();
                }
            });
        });

        $('#subsets').live('change', function() {
            subset_id = $(this).val();
            $('#card_image_selector').empty();
            $.ajax({
                type: "POST",
                url: "../includes/class.SubjectRelationships.php",
                data: "get_images_from_subset="+subset_id,
                dataType: "json",
                success: function(data) {
                    //console.log(data);
                    var card_div;
                    $.each(data, function(k,v) {
                        card_div = $("<div class='card_wrap'></div>");
                        $.each(v, function() {
                            $(card_div).append("<div id='image_"+this.id+"' class='pu_img_wrap'><span class='pu_image_str'>"+this.target_image+"</span></div>");
                        });
                        $('#card_image_selector').append(card_div);
                    });
                }
            });
        });

        $('.pu_img_wrap').live('click', function() {
            selected_image_id = $(this).attr('id').split('_').pop();
            selected_image_pickup_name = $(this).children('pu_image_str').html();
            load_tree_from_image_id(selected_image_id);
        });

        function load_tree_from_image_id(selected_image_id) {
            $('#tree_viewer').empty().append('<img src="../images/spinner.gif"/>');
            $.ajax({
                type: "POST",
                url: "../includes/class.SubjectRelationships.php",
                data: "get_relationship_tree="+selected_image_id,
                dataType: "json",
                cache: true,
                success: function(data) {
                    //console.log(data); return;
                    $('#tree_viewer').empty();
                    parse_tree(data);
                }
            });
        }

        function parse_tree(tree, i) {
            data = new google.visualization.DataTable();
            data.addColumn('string', 'Name');
            data.addColumn('string', 'Manager');
            data.addColumn('string', 'ToolTip');
            rows = '';

            var tree_num = 0;
            var has_error = false;

            $.each(tree, function() {
                if(tree_num == 0 && !this) {
                    $('#tree_viewer').append('The source cannot be found. It may be a SL error OR a sell sheet.');
                    has_error = true;
                    return;
                }

                if(this)
                    show_branch(this, 1);

                tree_num++;
            });

            if(has_error)
                return;

            rows = '['+rows.substring(0, rows.length-1)+']';
            var rows_arr = eval(rows);
            data.addRows(rows_arr);

            var chart = new google.visualization.OrgChart(document.getElementById('tree_viewer'));
            chart.draw(data, {allowHtml:true});

            set_tree_images(toggle_show_type);
        }

        $('#toggle_show_type').change(function() {
            var that = $(this);
            toggle_show_type = that.val();
            set_tree_images(toggle_show_type);
        });

        function set_tree_images(type) {
            $('.google-visualization-orgchart-node').each(function() {
                var that = $(this);

                var img_str = that.text();
                img_str = img_str.replace('*', '');

                if(type == 'licensor') {
                    var img = that.attr('title');
                } else {
                    var img = "../api/getCropsterImageExtended.php?imageName="+img_str;
                }

                $.each(inactives, function() {
                    var inactive_image_str = this.image_name.replace('*', '');

                    if(inactive_image_str == img_str) {
                        that.css({color: 'red'});
                    }
                });

                that.find('.grouped_elements').remove();

                if(img && img != '' && img != 'undefined') {
                    that.append('<a class="grouped_elements" rel="images_" href="'+img+'"><img class="tree_image" src="'+img+'"/></a>');
                }
            });

            $("a.grouped_elements").fancybox({'type' : 'image'});
        }

        function show_branch(img_row, i) {
            if(!img_row.image_name || img_row.image_name == '' || img_row.image_name == 'undefined')
                img_row.image_name = 'The source cannot be found. It may be a SL error OR a sell sheet.';

            if(typeof img_row.active !== 'undefined' && img_row.active == 0)
                inactives.push(img_row);

            if(i === 1) {
                rows += "['"+img_row.image_name+"', '', '"+img_row.licensor+"'],";
            } else {
                var pu_link_disp = img_row.pickup_image.replace('*', '');
                rows += "['"+img_row.image_name+"', '"+pu_link_disp+"', '"+img_row.licensor+"'],";
            }

            if(img_row.hasOwnProperty('branches')) {
                $.each(img_row.branches, function() {
                    show_branch(this, ++i);
                });
            }
        }

        <?php
        if($id)
            echo "id = '{$id}';";
        ?>

        if(id) {
            $('#projects').hide();
            $('#subsets').hide();
            load_tree_from_image_id(id);
        }
    });
</script>
</div>
</body>
</html>