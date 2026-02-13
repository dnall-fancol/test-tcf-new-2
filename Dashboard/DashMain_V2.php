<?php
    require_once('../login/loginChecker.php');
    require_once('../includes/class.Projects.php');
    require_once('DashMiscInfo.php');

    $current_user_id = $_SESSION['Login']['UserID'];
    $projectsTable = new Projects();
    $projects = $projectsTable->fetchActiveAndNotShipped('code');

    if(isset($_REQUEST['showByBoard'])) {
        $showBy = 'board';
    } else if(isset($_REQUEST['showByImposition'])) {
        $showBy = 'imposition';
    } else {
        $showBy = 'subset';
    }
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Dashboard Grid View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.min.js"></script>
        <script src="../script/underscore-min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/grid.css"/>
	</head>
<body>
<div id="contatiner">
    <a style="z-index: 11; position: absolute; right: 15px; top: 10px; padding: 2px 5px;" class="button2" href="DashMain.php">Dashboard</a>
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div class="secondary_content">
   		    <div class="sidebar">
                <select id="project_select">
                    <option value="">Project</option>
                    <?php
                        foreach($projects as $project) {
                            if(stripos($project['name'], 'test') === false) {
                                echo "<option value=\"{$project['id']}\">{$project['code']}</option>";
                            }
                        }
                    ?>
                </select>
                <div>
                    <input type="radio" class="showByButton" name="showByButton" value="showBySub" /> Subset <br />
                    <input type="radio" class="showByButton" name="showByButton" value="showByBrd" /> Board <br />
                    <input type="radio" class="showByButton" name="showByButton" value="showByImposition" /> Imposition
                </div>

                <div id="categories">

                </div>
                <div id="additional_filters" style="display: none;">
                    <select id="side">
                        <option value="">Side</option>
                        <option value="FR">Front</option>
                        <option value="BK">Back</option>
                    </select>
                    <select id="status">
                        <option value="">Status</option>
                        <option value="Pending Composition">Pending Composition</option>
                        <option value="Pending Revised Composition">Pending Revised Composition</option>
                        <option value="Approved">Approved</option>
                        <option value="Pending Content">Pending Content</option>
                        <option value="Pending Review">Pending Review</option>
                    </select>
                    <span id="include_inactive_wrap"><input type="checkbox" id="include_inactive"/> Include inactive?</span>
                    <select id="form">
                        <option selected="selected" value="0">Impositions</option>
                    </select>
                    <a id="submit_filters" class="button2" href="javascript:;" title="">Apply Filters <img src="../images/spinner.gif" id="load_spinner"/></a>
                </div>
                <div id="color_legend">
                    <span><img src="../images/yellow.gif"/> Pending Composition</span>
                    <span><img src="../images/green.gif"/> Approved</span>
                    <span><img src="../images/white.gif"/> Pending Content</span>
                    <span><img src="../images/blue.gif"/> Pending Review</span>
                </div>
            </div>
        </div>
        <div id="main_content">
            <div id="status_messages">
                <span id="message_inactive" class="eye_category"></span>
            </div>
            <div id="current_hovered_cps">
                <span id="hover_subset_name">

                </span>
                <span id="hover_board">

                </span>
                <span id="hover_tcid">

                </span>
                <span id="hover_pan">

                </span>
                <span id="hover_side">

                </span>
            </div>
            <div id="panel_sides_grid">
                <ul></ul>
		    </div>
            <a href="javascript:;" id="fade_in_all">Fade In All</a>
        </div>
        <div id="right_content">
            <table cellpadding="0" cellspacing="0" id="cardListTable" style="display: none;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th title="Round">R</th>
                        <th title="Subject Name">Nm</th>
                        <th>Subset</th>
                        <th>Subset</th>
                        <th title="Board">B</th>
                        <th>Status</th>
                        <th>Panel Code</th>
                        <th>Side</th>
                    </tr>
                </thead>
                    <tbody id="card_list_body">

                    </tbody>
            </table>
            <input type="checkbox" id="show_full_subset_names"> Show entire subset
            <img id="refresh_licensors" title="Refresh licensors for cps on screen" src="../ObjectManagementTools/ui/refresh.png"/>
        </div>
    </div>

    <div style="display: none;">
        <div id="cps_display" class="modal_popup">
            <div id="popup_nav_buttons">
                <div id="corresponding_links"></div>
                <img title="Previous Preview" src="../images/nav_left.png" id="previous_preview" />
                <img title="Next Preview" src="../images/nav_right.png" id="next_preview" />
            </div>
            <h4 id="display_subset_name">Subset Name</h4>
            <div id="cps_display_text">
                <b>Topps Card ID: </b><span id="display_topps_card_id"></span>
                <b>Name: </b><span id="display_name"></span>
                <b>Board: </b><span id="display_board"></span>
                <b>Panel: </b><span id="display_panel"></span>
                <b>Side: </b><span id="display_side"></span>
                <b>Status: </b><span id="display_status"></span>
            </div>
            <div id="cps_display_lic"></div>
        </div>
    </div>
<script src="../script/licensor_source_builder.js"></script>
<script src="../script/grid_view.js"></script>
    <script type="text/javascript">
        var filter_status, filter_categories, filter_side, filter_project_id, filter_project_code, include_inactive;
        var cps_unique_str, current_unique_cps_viewing, cps_cache_data = {};
        var num_categories_in_project, num_categories_selected;
        var implemented_yet = false;
        var showBy = "Subset", showBySelected = false;
        var impositions_in_project, current_imposition, current_imposition_side = "", imposition_id, num_inactives = 0;
        var inactive_grouped = {};
        var current_open_wrap_id = '';

        var aoColumns = [null,
                         null,
                         null,
                         null,
                         { "bVisible": false },
                         null,
                         null,
                         { "bVisible": false },
                         { "bVisible": false }];

        $(document).ready(function() {
            <?php
            if(isset($_REQUEST['filter_project_id']) && !empty($_REQUEST['filter_project_id'])) {
                if($showBy == 'board') {
                    echo "showBy = \"Board\"; \n";
                } else if($showBy == 'imposition') {
                    echo "showBy = \"Imposition\"; \n";
                    echo "imposition_id = {$_REQUEST['showByImposition']}; \n";
                } else if($showBy = 'subset') {
                    echo "showBy = \"Subset\"; \n";
                }
                echo "filter_project_id = \"{$_REQUEST['filter_project_id']}\"; \n";
                echo "filter_side = \"{$_REQUEST['filter_side']}\"; \n";
                echo "filter_status = \"{$_REQUEST['filter_status']}\"; \n";
                echo "filter_categories = \"{$_REQUEST['filter_categories']}\"; \n";


                if(isset($_REQUEST['include_inactive'])) {
                    echo "include_inactive = {$_REQUEST['include_inactive']}; \n";

                    if($_REQUEST['include_inactive'])
                        echo "$('#include_inactive').attr('checked', 'checked'); \n";
                } else {
                    echo "include_inactive = 0; \n";
                }

                echo "$('#project_select option[value={$_REQUEST['filter_project_id']}]').attr('selected', 'selected'); \n";
                echo "filter_project_code = $('#project_select option:selected').text();";
                echo "$('#side option[value={$_REQUEST['filter_side']}]').attr('selected', 'selected'); \n";
                echo "$('#status option[value={$_REQUEST['filter_status']}]').attr('selected', 'selected'); \n";
                echo "updateSelectedCategoriesBasedOnURL(); \n";
                echo "submit_filters(); \n";
            }
            ?>
        });

        function updateSelectedCategoriesBasedOnURL() {
            $('input[name="showByButton"]').attr('checked', false);

            if(showBy == 'Board'){
                $('input[name="showByButton"]').filter("[value=showByBrd]").attr('checked', true);
            } else if(showBy == 'Imposition'){
                $('input[name="showByButton"]').filter("[value=showByImposition]").attr('checked', true);
                load_imposition(imposition_id);
            } else{
                $('input[name="showByButton"]').filter("[value=showBySub]").attr('checked', true);
            }

            show_correct_filters();
            $('#project_select').trigger('change');

            var categories = filter_categories.split(",");
            if(categories[0] == "") {
                var num_categories_checked = 0;
            } else {
                var num_categories_checked = categories.length;
            }
            var cat_id;
            $(".category_check").each(function() {
                cat_id = $(this).attr('id').split('_').pop();
                if(num_categories_checked == 0) {
                    $(this).attr('checked', 'checked');
                    $("#categoryfade_" + cat_id).fadeIn();
                } else {
                    $(this).attr('checked', '');
                    if($.inArray(cat_id, categories) !== -1) {
                        $(this).attr('checked', 'checked');
                        $("#categoryfade_" + cat_id).fadeIn();
                    }
                }
                num_categories_selected++;
            });
        }

        function submit_filters() {
            $("#load_spinner").show();
            if(implemented_yet) {
                if(showBy == "Board") {
                    window.location = "DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                                    "&filter_status=" + filter_status + "&filter_categories=" + filter_categories + "&showByBoard=1&include_inactive="+include_inactive;
                } else if(showBy == "Imposition") {
                    window.location = "DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                                    "&filter_status=" + filter_status + "&filter_categories=" + filter_categories + "&showByImposition="+current_imposition.imposition_id;
                } else {
                    window.location = "DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                                        "&filter_status=" + filter_status + "&filter_categories=" + filter_categories + "&include_inactive="+include_inactive;
                }

                return;
            }
            remove_current_card_panel_sides();
            get_card_panel_sides();
        }

        $("#submit_filters").live("click", function() {
            filter_project_id = $("#project_select").val();
            filter_project_code = $("#project_select option:selected").text();
            filter_side = $("#side").val();
            filter_status = $("#status").val();
            include_inactive = ($("#include_inactive").is(':checked')) ? 1 : 0;

            if(showBy == 'Imposition') {
                load_imposition($("#form").val());
            }

            if(filter_project_id == "") { alert("Please select a project."); return; }
            filter_categories = "";
            num_categories_in_project = $(".category_check").size();
            num_categories_selected = 0;
            var category_id_checked;
            $(".category_check:checked").each(function() {
                category_id_checked = $(this).attr('id').split('_').pop();
                $("#categoryfade_" + category_id_checked).fadeIn();
                filter_categories += "" + category_id_checked + ",";
                num_categories_selected++;
            });
            // the following is done to avoid having to use
            // the very slow IN query in MySQL when we don't need to.
            if(num_categories_in_project != num_categories_selected) {
                filter_categories = filter_categories.slice(0, -1);
            } else if(showBy == "Subset") {
                filter_categories = "";
            }
            submit_filters();
        });

        $(".eye_category").live("click", function() {
            var category_to_find = $(this).attr('id').split('_').pop();
            $("#panel_sides_grid").find("li")
                                    .css({opacity: 1})
                                    .not("." + category_to_find + "")
                                    .fadeTo('fast', 0.1);
            $("#fade_in_all").fadeIn();
        });

        $(".mag_category").live("click", function() {
            var category_to_find = $(this).attr('id').split('_').pop();
            filter_categories = "" + category_to_find;
            if(showBy == "Board") {
                window.open("DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                        "&filter_status=" + filter_status + "&filter_categories=" + filter_categories + "&showByBoard=1");
            } else if(showBy == "Imposition") {
                window.open("DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                        "&filter_status=" + filter_status + "&filter_categories=" + filter_categories + "&showByImposition="+current_imposition.imposition_id);
            } else {
                window.open("DashMain_V2.php?filter_project_id=" + filter_project_id + "&filter_side=" + filter_side +
                        "&filter_status=" + filter_status + "&filter_categories=" + filter_categories);
            }
        });

        $("#fade_in_all").live("click", function() {
            $("#panel_sides_grid").find("li")
                                    .css({opacity: 1});
            $("#fade_in_all").fadeOut();
        });

        function remove_current_card_panel_sides() {
            $("#panel_sides_grid > ul").empty().fadeOut();
            if(implemented_yet) {
                oTable.fnClearTable();
            }
            cps_cache_data = {};
        }

        function get_forms_for_project(project_id) {
            $.ajax({
                type: "POST",
                url: "class.V2Ajax.php",
                data: "get_impositions_from_project="+project_id,
                dataType: "json",
                success: function(impositions) {
                    impositions_in_project = impositions;
                    display_impositions_in_select();
                }
            });
        }

        function load_imposition(imposition_id) {

            if(filter_side) {
                var impo_side = (filter_side == 'FR') ? 'F' : 'B';
                var query = "&imposition_side="+impo_side
            } else {
                var query = "";
                var impo_side = "";
            }

            $.ajax({
                type: "POST",
                url: "class.V2Ajax.php",
                data: "get_imposition="+imposition_id+query,
                dataType: "json",
                async: false,
                cache: false,
                success: function(imposition) {
                    showBy = 'Imposition';
                    current_imposition = imposition;
                    current_imposition_side = impo_side;
                }
            });
        }

        function display_impositions_in_select() {
            $('#form').empty();
            $('#form').append('<option selected="selected" value="0">Impositions</option>');
            $.each(impositions_in_project, function() {
                $('#form').append('<option value="'+this.imposition_id+'">'+this.name+'</option>');
            });

            if(imposition_id) {
                $('#form option[value='+imposition_id+']').attr('selected', 'selected');
            }
        }

        function get_status_from_str(stat) {
            var color = false;
            if(stat == "Pending Composition" || stat == 'NP' || stat == 'Never Proofed' || !stat) {
                color = "yellow";
                stat = "Pend. Comp.";
            } else if(stat == "Pending Revised Composition" || stat == 'R') {
                color = "yellow";
                stat = "Pend. Rev. Comp.";
            } else if(stat == "Approved" || stat == 'A') {
                color = "green";
                stat = "Approved";
            } else if(stat == "Pending Content") {
                color = "white";
                stat = "Pend. Content";
            } else if(stat == "Pending Review" || stat == 'P') {
                color = "blue";
                stat = "Pend. Review";
            }

            return { color: color, status: stat };
        }

        function get_card_panel_sides() {
            var num_cps_in_result = 0;
            var cps_tiles = "";
            num_inactives = 0;
            inactive_grouped = {};

            if(showBy == 'Board' || showBy == 'Subset') {
                $.ajax({
                    type: "POST",
                    url: "class.CardPanelSideFilter.php",
                    data: "project_id=" + filter_project_id + "&side=" + filter_side + "&categories=" + filter_categories + "&status=" + filter_status + "&showBy" + showBy + "=1&include_inactive="+include_inactive,
                    dataType: "json",
                    async: true,
                    success: function(data) {
                        $.each(data, function() {
                            cps_tiles += handle_cps_row_append(this);
                            num_cps_in_result++;
                        });

                        handle_displaying_data(cps_tiles, num_cps_in_result);
                    }
                });
            } else if(showBy == 'Imposition') {
                var sides = [];
                if(current_imposition_side) {
                    sides.push(current_imposition_side);
                } else {
                    sides.push('F');
                    sides.push('B');
                }

                $.each(sides, function(key, sd) {
                     $.each(current_imposition['slots'][sd], function() {
                        if(this.status == 'NP' || this.status == 'Never Proofed') this.status = 'Pending Composition';
                        if(filter_status && filter_status != this.status) return true;
                        cps_tiles += handle_cps_row_append(this);
                        num_cps_in_result++;
                    });
                });

                if(num_inactives) {
                    var num_inactives_cards = _.size(inactive_grouped);
                    var multiple = (num_inactives_cards > 1) ? 's' : '';
                    $('#message_inactive').text('This imposition contains '+num_inactives_cards+' inactive card'+multiple+' ('+num_inactives+' CPS).');
                    $('#message_inactive').show();

                    var popup_html = $('<div/>')
                            .append('<b style="color: #f55; font-size: 12px;">This imposition contains '+num_inactives_cards+' inactive card'+multiple+' ('+num_inactives+' CPS).</b>')
                            .append('<button class="close-fancybox-modal">OK</button>');

                    $.fancybox(
                            popup_html.html(),
                            {
                                'autoDimensions'	: false,
                                'width'         	: 275,
                                'height'        	: 75,
                                'modal'             : true
                            }
                    );
                }

                handle_displaying_data(cps_tiles, num_cps_in_result);
            }
            $('#color_legend').before('<a href="javascript:;" id="show_coverflow">Show coverflow</a>');
        }

        $('.close-fancybox-modal').live('click', function() {
            $.fancybox.close();
        });

        function handle_cps_row_append(cps_obj) {
            cps_obj.inactive = "";

            if(showBy == 'Imposition') {
                cps_obj.status = cps_obj.status_letter;
                cps_obj.panel = cps_obj.panel_code;
                cps_obj.side = cps_obj.panel_side;
                cps_obj.round = cps_obj.proof_version;
                cps_obj.name = cps_obj.subject_name;

                if(cps_obj.card_active == 0) {
                    cps_obj.inactive = " inactive ";
                    num_inactives++;
                    inactive_grouped[cps_obj.card_id] = true;
                }
            }

            var stat = get_status_from_str(cps_obj.status);
            var cps_tiles = "", color, row, card_history_link, cat_display_name, sub_display_name;

            if(stat.color) {
                if(showBy == 'Board')
                    cps_obj.category_id = cps_obj.board;
                else if(showBy == 'Imposition')
                    cps_obj.category_id = cps_obj.imposition_id;
                else if(showBy == 'Subset')
                    cps_obj.category_id = cps_obj.subset_id;

                cps_unique_str = "" + cps_obj.card_id + "_" + cps_obj.panel + "_" + cps_obj.side + "";
                var extra_classes = '';
                var inactive_image_class = (cps_obj.active == 0) ? 'tile_is_inactive' : '';

                if(showBy == 'Imposition' && cps_obj['licensor_version']) {
                    var lb = new licensor_source_builder(filter_project_code, cps_obj.topps_card_id, cps_obj.panel, cps_obj.side, cps_obj['licensor_version'], true);
                    var imagetile = "<img class='statuscolor statuscolor_"+stat.color+" "+inactive_image_class+"' src='"+lb.image_source+"'/>";
                    extra_classes += ' status_impo_wrap';
                } else {
                    var imagetile = "<img src=\"../images/" + stat.color + ".gif\" class='"+inactive_image_class+"'/>";
                }

                var additional_cps_display_classes = ' panelcode_'+cps_obj.panel+' panelside_'+cps_obj.side+' cardid_'+cps_obj.card_id;
                var nm_class = '';

                if(cps_obj.full_name)
                    nm_class = ' subnmsearcher_'+get_class_from_str(cps_obj.full_name);
                else if(cps_obj.name)
                    nm_class = ' subnmsearcher_'+get_class_from_str(cps_obj.name);

                additional_cps_display_classes += nm_class;

                cps_tiles += "<li class=\"" + cps_obj.category_id + cps_obj.inactive + ""+extra_classes+"\"><a href=\"#cps_display\" id=\"" + cps_unique_str + "\" class=\"card_info statustextoutlinecolor_"+stat.color+additional_cps_display_classes+"\">"+imagetile+"<span class=\"tci\">" + cps_obj.topps_card_id + "</span><span class=\"pan\">" + cps_obj.panel + ":"  + cps_obj.side + "</span></a></li>";

                cps_cache_data[cps_unique_str] = cps_obj;
                card_history_link = "<a target=\"_blank\" href=\"DashPageHistory.php?cardId=" + cps_obj.card_id + "&panelCode=" + cps_obj.panel + "&panelSide=" + cps_obj.side + "\">" + cps_obj.topps_card_id + "-" + cps_obj.panel + "-" + cps_obj.side + "</a>";
                if(cps_obj.subset_name.length > 13) {
                    sub_display_name = cps_obj.subset_name.slice(0, 13) + "<a href=\"javascript:;\" title=\"" + cps_obj.subset_name + "\" alt=\"" + cps_obj.subset_name + "\">..</a>";
                } else {
                    sub_display_name = cps_obj.subset_name;
                }

                if(!implemented_yet) {
                    row = $("<tr class=\"" + stat.color + "\"></tr>")
                        .append("<td>" + card_history_link + "</td>")
                        .append("<td>" + cps_obj.round + "</td>")
                        .append("<td>" + cps_obj.name + "</td>")
                        .append("<td>" + sub_display_name + "</td>")
                        .append("<td>" + cps_obj.subset_name + "</td>")
                        .append("<td>" + cps_obj.board + "</td>")
                        .append("<td>" + stat.status + "</td>")
                        .append("<td>:" + cps_obj.panel + "</td>")
                        .append("<td>:" + cps_obj.side + "</td>");

                    $("#card_list_body").append(row);

                } else {
                    oTable.fnAddData([
                        card_history_link,
                        cps_obj.round,
                        cps_obj.name,
                        sub_display_name,
                        cps_obj.subset_name,
                        cps_obj.board,
                        stat.status,
                        cps_obj.panel,
                        cps_obj.side
                    ]);
                }

                /*if(!$('#status option[value='+stat.status+']').length) {
                    $('#status').append('<option value="'+stat.status+'">'+stat.status+'</option>');
                }*/
            }

            return cps_tiles;
        }

        $('#show_full_subset_names').click(function() {
            oTable = $("#cardListTable").dataTable();

            if($(this).is(':checked')) {
                oTable.fnSetColumnVis( 3, false );
                oTable.fnSetColumnVis( 4, true );
            } else {
                oTable.fnSetColumnVis( 3, true );
                oTable.fnSetColumnVis( 4, false );
            }
        });

        function handle_displaying_data(cps_tiles, num_cps_in_result) {
            var height = 34, width = 34;

            if(showBy == 'Imposition') {
                $("#panel_sides_grid > ul").append(cps_tiles).show('fast', function() {
                    var previous_image_obj = null;

                    $("#panel_sides_grid img").each(function() {
                        var that = $(this);
                        var that_parent_parent = that.parent().parent();

                        that.error(function(){
                            if (!this.complete || typeof this.naturalWidth == "undefined" || this.naturalWidth == 0) {
                                this.src = '../images/ImageNotFound.jpg';
                                if(previous_image_obj) {
                                    this.width = previous_image_obj.width();
                                    this.height = previous_image_obj.height();
                                } else {
                                    this.width = '50';
                                    this.height = '50';
                                }
                            }
                        });

                        that.load(function(response, status, xhr) {
                            that_parent_parent.width(that.width());
                            that_parent_parent.height(that.height());
                        });

                        that_parent_parent.width(that.width());
                        that_parent_parent.height(that.height());
                        that.css({padding: 0, margin: 0});
                        that_parent_parent.css({padding: 0, margin: 0});
                        previous_image_obj = that;
                    });
                });

                $(".tci").css({top: 20, 'font-size': 12}).show();
                $(".pan").css({top: 35, 'font-size': 12}).show();
            } else {
                $("#panel_sides_grid > ul").append(cps_tiles).fadeIn();

                if(num_cps_in_result > 1200 && num_cps_in_result < 2300) {
                    height = 12;
                    width = 12;
                } else if (num_cps_in_result > 2300 && num_cps_in_result < 3300) {
                    height = 11;
                    width = 11;
                } else if (num_cps_in_result > 3300) {
                    height = 10;
                    width = 10;
                } else if (num_cps_in_result < 100) {
                    height = 70;
                    width = 70;
                    $(".tci").css({top: 20}).show();
                    $(".pan").css({top: 40}).show();
                } else if (num_cps_in_result < 150) {
                    height = 50;
                    width = 50;
                    $(".tci").css({top: 10, 'font-size': 11}).show();
                    $(".pan").css({top: 25, 'font-size': 11}).show();
                } else if (num_cps_in_result < 200) {
                    height = 40;
                    width = 40;
                    $(".tci").css({top: 5, 'font-size': 11}).show();
                    $(".pan").css({top: 20, 'font-size': 11}).show();
                } else if (num_cps_in_result < 300) {
                    height = 34;
                    width = 34;
                    $(".tci").css({top: 5, 'font-size': 10}).show();
                    $(".pan").css({top: 18, 'font-size': 10}).show();
                } else {
                    height = 17;
                    width = 17;
                }

                $("#panel_sides_grid img, #panel_sides_grid li").css({width: width, height: height, padding: 0, margin: 0});
            }

            if(!implemented_yet) {
                implementDatatables();
            }

            $("#load_spinner").hide();
        }

        function show_correct_filters() {
            if(showBy == "Subset")
                $('#form').hide();
            else if(showBy == "Imposition")
                $('#form').show();
            else
                $('#form').hide();

            showBySelected = true;
        }

        $(".showByButton").live("change", function() {
            var type = $(this).val();

            if(type == "showBySub")
                showBy = "Subset";
            else if(type == "showByImposition")
                showBy = "Imposition";
            else
                showBy = "Board";

            var found = false;
            $('#status option').each(function() {
                if($(this).text() == 'Pending Content') {
                    found = $(this);
                }
            });

            if(showBy == 'Imposition' && found !== false) {
                found.remove();
            } else if(showBy != 'Imposition' && found === false) {
                $('#status').append('<option value="Pending Content">Pending Content</option>');
            }

            show_correct_filters();
            $("#project_select").trigger("change");
        });

        $("#project_select").live("change", function() {

            if(!showBySelected) { return; }
            var project_id = $(this).val();

            $("#additional_filters").fadeIn();
            $("#categories").empty();
            $("#checker_options").empty();
            $('#include_inactive_wrap').show();

            if(showBy == "Subset") {
                var get_valu = "getSubsetsFromProject";
            } else if(showBy == "Imposition") {
                var get_valu = "getSubsetsFromProject";
                get_forms_for_project(project_id);
                $('#include_inactive').attr('checked', '');
                $('#include_inactive_wrap').hide();
                return;
            } else {
                var get_valu = "getBoardsFromProject";
            }

            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: "" + get_valu + "=1&return_array=1&projectId=" + project_id,
                dataType: "json",
                cache: true,
                async: false,
                success: function(data) {
                    $.each(data, function() {
                        this.name = titleCaps(this.name.toLowerCase());
                        if(this.name.length > 22) {
                            this.name = this.name.slice(0, 22) + "<a title=\"" + this.name + "\" alt=\"" + this.name + "\" href=\"javascript:;\">..</a>";
                        }
                        $("#categories").append("<input type=\"checkbox\" checked class=\"category_check\" id=\"category_" + this.id + "\"/>" + this.name + " <img src=\"../images/eye.png\" id='categoryfade_" + this.id + "' class=\"eye_category\"/> <img src=\"../images/magnify.gif\" id='categorymag_" + this.id + "' class=\"mag_category\"/> <br/>");
                    });
                    $("#categories").after("<div id=\"checker_options\"><a href=\"javascript:;\" id=\"uncheck_all_categories\">Uncheck all</a> <a href=\"javascript:;\" id=\"check_all_categories\">Check all</a></div>");
                }
            });
        });

        $("#uncheck_all_categories").live("click", function() {
           $(".category_check").attr('checked', '');
        });

        $("#check_all_categories").live("click", function() {
           $(".category_check").attr('checked', 'checked');
        });

        $(".card_info").live("click", function() {
           current_unique_cps_viewing = $(this).attr('id');
        });

        $('#next_preview').live('click', function() {
            $.fancybox.close();
            (function(current_open_wrap_id_) {
                setTimeout(function(){
                    var wrap = $('#'+current_open_wrap_id_).parent().next('li').find('.card_info').first();
                    current_open_wrap_id = wrap.attr('id');
                    wrap.trigger('click');
                }, 1500);
            })(current_open_wrap_id);
        });

        $('#previous_preview').live('click', function() {
            $.fancybox.close();
            (function(current_open_wrap_id_) {
                setTimeout(function(){
                    var wrap = $('#'+current_open_wrap_id_).parent().prev('li').find('.card_info').first();
                    current_open_wrap_id = wrap.attr('id');
                    wrap.trigger('click');
                }, 1500);
            })(current_open_wrap_id);
        });

        $('.display_cps_from_id').live('click', function() {
            var id_a = $(this).attr('id').split('_');
            id_a.shift();
            id_a = id_a.join("_");
            $.fancybox.close();
            (function(id_a) {
                setTimeout(function(){
                    current_open_wrap_id = id_a;
                    $('#'+id_a).trigger('click');
                }, 1500);
            })(id_a);
        });

        function get_class_from_str(str) {
            return str.replace(/[^a-zA-Z0-9_]+/g,'');
        }

        function find_corresponding(id, current_subject_name) {
            var a = id.split('_');
            var a_copy = a;
            var current_id_obj = $('#'+id);

            a_copy[2] = (a_copy[2] == 'FR') ? 'BK' : 'FR';
            var corresponding_side_id = a_copy.join('_');
            var corresponding = {};
            corresponding.panels = $('.cardid_'+a[0]).not('#'+corresponding_side_id).not('#'+id);
            corresponding.side = $('#'+corresponding_side_id);

            if(current_subject_name) {
                current_subject_name = get_class_from_str(current_subject_name);
                if(current_subject_name)
                    corresponding.same_name = $('.subnmsearcher_'+current_subject_name).not('#'+id).not('#'+corresponding_side_id).not(corresponding.panels).not('.panelside_'+a_copy[2]);
            }

            while(corresponding.panels && corresponding.same_name && corresponding.panels.length + corresponding.same_name.length > 6) {
                var rand = Math.floor(Math.random() * (1 - 0 + 1)) + 0;
                if(rand == 0) {
                    corresponding.same_name.splice(corresponding.same_name.length-1, 1);
                } else {
                    corresponding.panels.splice(corresponding.panels.length-1, 1);
                }
            }

            return corresponding;
        }

        $('.card_info').live('click', function() {
            var tcid = cps_cache_data[current_unique_cps_viewing]['topps_card_id'];
            var panc = cps_cache_data[current_unique_cps_viewing]['panel'];
            var cside = cps_cache_data[current_unique_cps_viewing]['side'];
            var brd = cps_cache_data[current_unique_cps_viewing]['board'];
            var licensor_version = cps_cache_data[current_unique_cps_viewing]['licensor_version'];

            current_open_wrap_id = $(this).attr('id');

		    $(this).fancybox({
                'scrolling'		: 'no',
                'centerOnScroll': 'true',
                'titleShow'		: false,
                'autoDimensions': false,
                'width'         : 700,
                'height'        : 570,
                'onStart'		: function() {
                    $("#display_subset_name").text(cps_cache_data[current_unique_cps_viewing]['subset_name']);
                    $("#display_topps_card_id").text(tcid);
                    $("#display_board").text(brd);
                    $("#display_panel").text(panc);
                    $("#display_side").text(cside);
                    $("#display_status").text(cps_cache_data[current_unique_cps_viewing]['status']);
                    $("#display_name").text(cps_cache_data[current_unique_cps_viewing]['name']);

                    var lb = new licensor_source_builder(filter_project_code, tcid, panc, cside, licensor_version);

                    var licensor_img = $("<img style='max-width: 600px; max-height: 500px;'/>")
                        .load(function() {  })
                        .error(function() {
                            lb.image_source = lb.image_source.replace(licensor_production_server, licensor_archive_server);
                            //alert(lb.image_source);
                            $(this).attr('src', lb.image_source);
                        })
                        .attr("src", lb.image_source);

                    $("#cps_display_lic").empty().append(licensor_img);

                    var corresponding = find_corresponding(current_open_wrap_id, cps_cache_data[current_unique_cps_viewing]['full_name']);
                    var correspsonding_container = $('#corresponding_links');
                    correspsonding_container.empty();
                    var fnd_side = $(corresponding.side);

                    if(fnd_side.length > 0)
                        correspsonding_container.append('<img src="../images/flip.png" title="View opposite side" id="cpsfromid_'+fnd_side.attr('id')+'" class="display_cps_from_id opposite_side"/>');

                    correspsonding_container.append('<img src="../images/images_group.png" title="View coverflow" id="currentopened_'+current_open_wrap_id+'" class="show_coverflow with_current_opened_popup_focused"/>');

                    corresponding.panels.each(function() {
                        var panel_this = $(this);
                        var panel_this_id = panel_this.attr('id');
                        var info_arr = panel_this_id.split('_');
                        correspsonding_container.append('<span title="View additional panels from same card" id="cpsfromid_'+panel_this_id+'" class="display_cps_from_id corresponding_panel_link">'+info_arr[1]+'-'+info_arr[2]+'</span>');
                    });

                    if(corresponding.same_name) {
                        corresponding.same_name.each(function() {
                            var panel_this = $(this);
                            var panel_this_id = panel_this.attr('id');
                            var info_arr = panel_this_id.split('_');
                            var tci = panel_this.find('.tci').text();
                            correspsonding_container.append('<span title="View annotational cards from same player" id="cpsfromid_'+panel_this_id+'" class="display_cps_from_id corresponding_panel_link">'+tci+'-'+info_arr[1]+'-'+info_arr[2]+'</span>');
                        });
                    }
                },
                'onClosed'  : function() {

                }
			}).trigger("click");

			return false;
		});

        var hovered_cps;
        var hovered_subset_name;
        var hovered_board;
        var hovered_tcid;
        var hovered_pan;
        var hovered_side;

        $('.card_info').live('mouseover mouseout', function(event) {
            var wrap_ = $(this).parent();

            if (event.type == 'mouseover') {
                hovered_cps = $(this).attr('id');
                hovered_subset_name = cps_cache_data[hovered_cps]['subset_name'];
                hovered_board = cps_cache_data[hovered_cps]['board'];
                hovered_tcid = cps_cache_data[hovered_cps]['topps_card_id'];
                hovered_pan = cps_cache_data[hovered_cps]['panel'];
                hovered_side = cps_cache_data[hovered_cps]['side'];
                $("#hover_subset_name").html("<b>Subset: </b>" + hovered_subset_name);
                $("#hover_board").html("<b>Board: </b>" + hovered_board);
                $("#hover_tcid").html("<b>Card: </b>" + hovered_tcid);
                $("#hover_pan").html("<b>Panel: </b>" + hovered_pan);
                $("#hover_side").html("<b>Side: </b>" + hovered_side);

                if(wrap_.hasClass('status_impo_wrap')) {
                    wrap_.find('.pan').css({visibility: 'visible'});
                    wrap_.find('.tci').css({visibility: 'visible'});
                }
            } else {
                if(wrap_.hasClass('status_impo_wrap')) {
                    wrap_.find('.pan').css({visibility: 'hidden'});
                    wrap_.find('.tci').css({visibility: 'hidden'});
                }
            }
        });

        function implementDatatables() {
            $("#cardListTable").fadeIn();
            oTable =  $("#cardListTable").dataTable({
                "aaSorting": [[0,'asc']],
                "iDisplayLength": 15,
                "aoColumns": aoColumns,
                "bAutoWidth": false,
                "oLanguage": {
                "sLengthMenu": 'Display <select>'+
                                '<option selected="selected" value="15">15</option>'+
                                '<option value="30">30</option>'+
                                '</select> records'
                }
            });
            implemented_yet = true;
        }

        $("#cardListTable_length select").live("change", function() {
            var num_to_show = $(this).val();
            if(num_to_show == 30) {
                $("#main_content").css({height: 1100});
            }
        });

        (function(){
            var small = "(a|an|and|as|at|but|by|en|for|if|in|of|on|or|the|to|v[.]?|via|vs[.]?)";
            var punct = "([!\"#$%&'()*+,./:;<=>?@[\\\\\\]^_`{|}~-]*)";

            this.titleCaps = function(title){
                var parts = [], split = /[:.;?!] |(?: |^)["�]/g, index = 0;

                while (true) {
                    var m = split.exec(title);

                    parts.push( title.substring(index, m ? m.index : title.length)
                        .replace(/\b([A-Za-z][a-z.'�]*)\b/g, function(all){
                            return /[A-Za-z]\.[A-Za-z]/.test(all) ? all : upper(all);
                        })
                        .replace(RegExp("\\b" + small + "\\b", "ig"), lower)
                        .replace(RegExp("^" + punct + small + "\\b", "ig"), function(all, punct, word){
                            return punct + upper(word);
                        })
                        .replace(RegExp("\\b" + small + punct + "$", "ig"), upper));

                    index = split.lastIndex;

                    if ( m ) parts.push( m[0] );
                    else break;
                }

                return parts.join("").replace(/ V(s?)\. /ig, " v$1. ")
                    .replace(/(['�])S\b/ig, "$1s")
                    .replace(/\b(AT&T|Q&A)\b/ig, function(all){
                        return all.toUpperCase();
                    });
            };

            function lower(word){
                return word.toLowerCase();
            }

            function upper(word){
              return word.substr(0,1).toUpperCase() + word.substr(1);
            }
        })();

        $('.show_coverflow').live('click', function() {
            var show_link = $(this);
            var focused_param = '';

            if(show_link.hasClass('with_current_opened_popup_focused')) {
                var id_a = show_link.attr('id').split('_');
                id_a.shift();
                focused_param = id_a.join('_');
            }

            show_coverflow(focused_param);
        });

        function show_coverflow(focused_param) {
            var images = {};
            images.images = [];

            if(showBy == 'Imposition') {
                $('.statuscolor').each(function() {
                    var img_src = $(this).attr('src');
                    if(img_src != '../images/ImageNotFound.jpg') {
                        var img_src_a = img_src.split('/');
                        var l = img_src_a.length;
                        img_src_a[l-1] = img_src_a[l-1].substring(2, img_src_a[l-1].length);
                        img_src = img_src_a.join('/');

                        images.images.push(img_src);
                    }
                });

                images.with_images_in_array = true;
            } else {
                images.with_images_in_array = false;
                images.project_id = filter_project_id;
                images.project_code = filter_project_code;
                images.side = filter_side;
                images.specific_idents = filter_categories;
                images.showBy = showBy;
            }

            images.focused_param = '';

            if(focused_param && typeof focused_param === "string")
                images.focused_param = focused_param;

            var images_ = encodeURIComponent(JSON.stringify(images));
            window.open('CoverFlow.php?images='+images_);
        }

        $('#show_coverflow').live('click', show_coverflow);

        $('#refresh_licensors').click(function() {
            var that_button = $(this);
            var that_button_old_src = that_button.attr('src');
            that_button.attr('src', '../images/spinner.gif');

            var cardPanelSides = [];
            $('a.card_info:visible').each(function() {
                var that_ = $(this);
                var cps_ = {};
                var id_ = that_.attr('id').split('_')
                cps_.card_panel_side = id_.pop();
                cps_.card_panel_code = id_.pop();
                cps_.topps_card_id = that_.find('span.tci').text();
                cps_.project_code = filter_project_code;
                cardPanelSides.push(cps_);
            });

            if(cardPanelSides.length > 0) {
                $.get(
                    "../includes/class.LicensorHelper.php",
                    { api_req: 1, refresh_all_cps: cardPanelSides },
                    function() {
                        that_button.attr('src', that_button_old_src);
                        submit_filters();
                    }
                );
            } else {
                alert('No cps to refresh.');
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>