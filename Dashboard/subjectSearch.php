<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.SubjectSearch.php');

$ss = null;
$searchFirstName = '';
$searchLastName = '';

if (!empty($_REQUEST['search_first_name']) || !empty($_REQUEST['search_last_name'])) {
    $searchFirstName = trim($_REQUEST['search_first_name']);
    $searchLastName = trim($_REQUEST['search_last_name']);

    if (strlen($searchFirstName) || strlen($searchLastName)) {
        $ss = new SubjectSearch($searchFirstName, $searchLastName);
        $ss->search();
    }
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Subject Search</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #content {
                padding-left: 0px;
                padding-right: 0px;
            }

            #main_content {
                width: 98%;
            }

            #names, #projects, #images, #image_info, #info {
                float: left;
            }

            #projects, #image_info {
                margin-left: 25px;
            }

            #image_info {
                max-width: 580px;
            }

            #images {
                display: block;
                clear: both;
                margin-top: 10px;
                float: left;
            }

            #images img {
                max-height: 200px;
                max-width: 200px;
                float: left;
                margin-left: 15px;
            }

            #player_name_search_container {
                margin-bottom: 15px;
                clear: both;
                display: block;
            }

            #main_content li {
                font-size: 12px;
            }

            .topps_card_id {
                margin-left: 10px;
            }

            .topps_card_id:hover, #names li:hover, #projects li:hover, #names tr:hover {
                cursor: pointer;
            }

            #player_name {
                margin-left: 15px;
            }

            #info, #image_name_info, #status_info {
                margin-left: 15px;
            }

            .tcid_holder {
                display: none;
            }

            .sub_disp {
                font-size: smaller;
            }

            .no_lic {
                margin-left: 15px;
            }

            #names_holder {
                width: 220px;
                display: inline;
                clear: none;
                float: left;
                border: none;
            }

            #names tr, #names td {
                background-color: transparent !important;
            }

            #names td {
                padding: 0 6px;
                border: 1px solid #ccc;
            }

            #names_holder th {
                padding: 3px;
                font-size: 11px;
            }

            #image_name_info span, #status_info span, #image_name_info, #status_info, #info {
                display: block !important;
            }

            h3 {
                font-size: 12px;
                margin-bottom: 3px;
            }

            #images {
                padding-top: 10px;
            }

            .image_link {
                text-decoration: none;
                color: #2D9AD3;
                display: block !important;
            }

            .image_link:hover {
                text-decoration: underline;
            }

            #float_wrapper {
                position: relative;
                top: 50px;
            }

            #search_form_submit {
                margin-top: 10px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div id="search_form_container">
                <form action="subjectSearch.php" method="get">
                    <div>
                        <p>Please provide a first name and/or a last name to search for. It will match partial names as
                            long as the first/last begin with the entered text.</p>
                    </div>

                    <div>
                        <label for="search_first_name">First Name</label>

                        <input type="text"
                               name="search_first_name"
                               id="search_first_name"
                               value="<?php echo $searchFirstName; ?>"/>
                    </div>

                    <div>
                        <label for="search_last_name">Last Name</label>

                        <input type="text"
                               name="search_last_name"
                               id="search_last_name"
                               value="<?php echo $searchLastName; ?>"/>
                    </div>

                    <div>
                        <input type="submit" name="submit_search" value="Search" id="search_form_submit"/>
                    </div>
                </form>
                <hr/>
            </div>
            <div id='player_name_search_container'>
                Filter Results: <input type="text" id="player_name_search" value=""/>
                <button id="search_player_name">Filter</button>
                <span id='player_name'></span>
            </div>
            <table id="names_holder">
                <thead>
                <tr>
                    <th>Subjects</th>
                </tr>
                </thead>
                <tbody id="names"></tbody>
            </table>

            <ul id='projects'></ul>
            <div id="float_wrapper">
                <div id='image_info'>
                    <span id='info'></span>
                    <div id='image_name_info'></div>
                    <div id='status_info'>
                        <span id='status_front_info'></span>
                        <span id='status_back_info'></span>
                    </div>
                    <div id='images'></div>
                </div>
            </div>
        </div>
    </div>
    <script src="../script/licensor_source_builder_v2.js"></script>
    <script type="text/javascript">
        var subs;
        $(document).ready(function () {

            $('#names tr').live('click', function () {
                $('#player_name').html('<b>' + $(this).html() + '</b>');
                empty_img_info();
                show_projects($(this).attr('id'));
            });

            $('#projects li').live('click', function () {
                $(this).children('.tcid_holder').slideToggle();
            });

            function get_selected_tcid_info(project_code, topps_card_id, first_name, last_name) {
                first_name = encodeURIComponent(first_name);
                last_name = encodeURIComponent(last_name);

                var req = "get_info_subject_search=1&project_code=" + project_code + "&topps_card_id=" + topps_card_id + "&first_name=" + first_name + "&last_name=" + last_name;

                $('#status_front_info').empty();
                $('#status_back_info').empty();
                $('#image_name_info').empty();

                $.ajax({
                    type: "POST",
                    url: "../ProofReviewCenter/class.MiscProof.php",
                    data: req,
                    dataType: "json",
                    success: function (data) {
                        //console.log(data);
                        if (data.front_cps)
                            $('#status_front_info').text('Front status: ' + data.front_cps.status_str);

                        if (data.back_cps)
                            $('#status_back_info').text('Back status: ' + data.back_cps.status_str);

                        if (data.images) {
                            $.each(data.images, function () {
                                $('#image_name_info').append('<a class="image_link" target="_blank" href="subjectRelationships.php?id=' + this.id + '">' + this.image_name + '</a>');
                            });
                        }
                    }
                });
            }

            $('.topps_card_id').live('click', function () {
                empty_img_info();
                var arr = $(this).attr('id').split(':=:');
                var sub_nm = arr[0].replace(/_/g, ' ');
                var proj_c = arr[1];
                var tcid = arr[2];
                var panel_codes = '';
                var panel_codes_a = [];

                $.each(subs[sub_nm][proj_c][tcid]['panels'], function (k, v) {
                    panel_codes = panel_codes + ',' + v;
                    panel_codes_a.push(v);
                });

                var arr_info = subs[sub_nm][proj_c][tcid];

                $('#info').html(proj_c + ' - ' + arr_info['subset_name'] + ' - ' + tcid);

                $.each(panel_codes_a, function (k, panel_code_) {
                    $.each(['F', 'B'], function (k2, panel_side_) {
                        var lb = new licensor_source_builder(proj_c, tcid, panel_code_, panel_side_, 1);
                        $('#images').append(lb.get_fancy_box_tags());
                    });
                });

                $("a.grouped_elements").fancybox({'type': 'image'});

                get_selected_tcid_info(proj_c, tcid, arr_info['first_name'], arr_info['last_name']);
            });

            $('#player_name_search').bind('keypress', function (e) {
                var code = (e.keyCode ? e.keyCode : e.which);
                if (code == 13) search_by_name($(this).val());
            });

            $('#search_player_name').click(function () {
                search_by_name($('#player_name_search').val());
            });

            subs = <?php echo ($ss) ? json_encode($ss->subs) : '[]'; ?>;
            show_names();
            $('#names_holder').tablesorter({sortList: [[0, 0]]});
        });

        var name = "#float_wrapper";
        var menuYloc = null;

        $(document).ready(function () {
            menuYloc = $(name).offset().top;
            $(window).scroll(function () {
                var newOffset = menuYloc + $(document).scrollTop() - 170;
                $(name).animate({top: newOffset}, {duration: 200, queue: false});
            });
        });

        function empty_img_info() {
            $('#images').empty();
            $('#info').empty();
        }

        function search_by_name(name) {
            $('#names').empty();
            $.each(subs, function (k, v) {
                if (k.toLowerCase().indexOf(name.toLowerCase()) > -1) {
                    show_name(k, v);
                }
            });
        }

        function show_projects(sub_no_sp) {
            $('#projects').empty();
            var sub_sp = sub_no_sp.replace(/_/g, ' ');
            $.each(subs[sub_sp], function (k, v) {
                var id_ = sub_no_sp + ':=:' + k;
                var proj = $(document.createElement('li')).attr('id', id_).html('<b>' + k + '</b> (' + Object.size(v) + ')');
                var projul = $(document.createElement('ul')).addClass('tcid_holder');
                $.each(v, function (k2, v2) {
                    $(projul).append('<li class=\'topps_card_id\' id=' + id_ + ':=:' + k2 + '>' + k2 + '</li>');
                });
                $(proj).append(projul).appendTo('#projects')
            });
        }

        function show_name(k, v) {
            var k_no_sp = k.replace(/ /g, '_');
            var td = $(document.createElement('td'));
            $(document.createElement('tr')).attr('id', k_no_sp).append(td.append(k)).appendTo('#names');
        }

        function show_names() {
            $.each(subs, function (k, v) {
                show_name(k, v);
            });
        }

        Object.size = function (obj) {
            var size = 0, key;
            for (key in obj) {
                if (obj.hasOwnProperty(key)) size++;
            }
            return size;
        };
    </script>
<?php include('../includes/footer.php'); ?>