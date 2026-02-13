<?php

require_once("../login/loginChecker.php");
require_once("../includes/class.Projects.php");
require_once('class.ScatterCreator.php');

$projectsTable = new Projects();

if(isset($_REQUEST['project_id']))
{
    $project = $projectsTable->fetchById($_REQUEST['project_id']);
    if($project)
    {
        $groups = ScatterCreator::get_groups_in_project($project->id);
    }
}
else
{
    $project = null;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Scatter Creator</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            h4 span { font-size: smaller; font-weight: 300; }
            table { margin-top: 15px; }
            #panel_code_add_cps { width: 20px; }
            #topps_card_id_add_cps { width: 40px; }
            #cps_selector_wrap span { margin-right: 15px; }
            #cps_selector_wrap span input,
                #cps_selector_wrap span select { margin-left: 5px; }
            a { text-decoration: none; color: #067EBD; }
            a:hover { text-decoration: underline; }
            table thead tr th { font-size: 10px; padding: 2px 7px; }
            #create_scatters { display: none; }
            table { width: auto; height: auto; }
            .cps_selected_action_wrap img { width: 16px; }
            .cps_selected_action_wrap img:hover { cursor: pointer; }
            .customize_scatter_name { margin-left: 10px; width: 290px; }
            #error_list, #error_list li { color: red; font-weight: 900; }
            .yellow_warning { color: #f9c507 !important; }
            #error_list_wrap { margin-top: 5px; margin-bottom: 10px; max-height: 200px; overflow-y: auto; width: auto; }
            .delete_cps_tbody { color: #067EBD; }
            .delete_cps_tbody:hover { text-decoration: underline; cursor: pointer; }
            #selected_cps_table_wrap { max-height: 400px; overflow-y: auto; width: auto; }
            div.new_scatter_to_be_created_wrap { max-height: 400px; overflow-y: auto; width: auto; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4>
                Scatter Creator
                <?php if($project) echo "<span>{$project->code}</span>"; ?>
            </h4>
            <?php
                if(!$project)
                {
                    $projects = $projectsTable->fetchActiveAndNotShipped('code');
                    echo "<select id='project_select'>";
                    echo "<option value=''>Projects</option>";
                    foreach($projects as $project_)
                    {
                        echo "<option value='{$project_->id}'>{$project_->code}</option>";
                    }
                    echo "</select>";
                }
            ?>

            <?php if($project) { ?>
            <div id="error_list_wrap">
                <ul id="error_list"></ul>
            </div>

            <div id="cps_selector_wrap">
                <span>
                    Card ID <input type="text" id="topps_card_id_add_cps"/>
                </span>
                <?php
                if($project)
                {
                    $group_options = '';
                    foreach($groups as $group_id => $group)
                    {
                        $group_options .= "<option value='{$group_id}'>{$group}</option>";
                    }
                    echo "
                        <span>
                            Group
                            <select id='group_add_cps'>
                                <option value=''>Groups</option>
                                {$group_options}
                            </select>
                        </span>
                    ";
                }
                ?>
                <span>
                    Panel <input type="text" id="panel_code_add_cps"/>
                </span>
                <span>
                    Side
                    <select id="side_add_cps">
                        <option value='F'>FR</option>
                        <option value='B'>BK</option>
                    </select>
                </span>

                <a href="javascript:;" id="add_cps">Add</a>
            </div>

            <div id="selected_cps_table_wrap">
                <table id="selected_cps_table">
                    <thead>
                        <tr>
                            <th>Subset</th>
                            <th>Card ID</th>
                            <th>Panel</th>
                            <th>Side</th>
                            <th>Status</th>
                            <th>Preview</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="selected_cps_tbody"></tbody>
                </table>
            </div>

            <a href="javascript:;" id="create_scatters">Organize Proofs</a>

            <div id="proof_confirmation_screen"></div>

            <?php } ?>
        </div>
</div>
<script type="text/javascript">
    var project = <?php if($project) echo json_encode($project->toArray()); else echo "null"; ?>;
    var user_creating = <?php if($User) echo json_encode($User->toArray()); else echo "null"; ?>;
    var selected_cps = {};
    var selected_cps_tbody = null;
    var scatter_proofs = {};

    $(document).ready(function()
    {
        selected_cps_tbody = $('#selected_cps_tbody');
    });

    $('#project_select').change(function()
    {
        var proj_id = $(this).val();

        if(proj_id)
            window.location = "ScatterCreator.php?project_id="+proj_id;
        else
            alert("Please select a project.");
    });

    function reset_to_be_created_view(show_create_scatters)
    {
        show_create_scatters = show_create_scatters || false;

        $('#proof_confirmation_screen').empty();
        scatter_proofs = {};
        $('#error_list').empty();

        if(show_create_scatters === true)
            $('#create_scatters').show();
    }

    $("#add_cps").click(function()
    {
        var topps_card_id = $.trim($('#topps_card_id_add_cps').val());
        var panel_code = $.trim($('#panel_code_add_cps').val()).toUpperCase();
        var side = $('#side_add_cps').val();
        var group = $('#group_add_cps').val();
        $('#create_scatters').hide();
        reset_to_be_created_view();

        var only_cap_letter = /[^A-Z]/g;

        if(panel_code.length !== 1 || only_cap_letter.test(panel_code))
        {
            alert('Incorrect panel code formatting.');
            reset_after_add_error();
            return;
        }

        if(topps_card_id && group)
        {
            alert('Please choose either a card OR a group. You cannot choose both.');
            reset_after_add_error();
            return;
        }
        else if(!topps_card_id && !group)
        {
            alert('Please choose a card OR a group.');
            reset_after_add_error();
            return;
        }

        if(topps_card_id && topps_card_id.length !== 4)
        {
            alert('Incorrect card id formatting.');
            reset_after_add_error();
            return;
        }

        if(topps_card_id)
            get_cps_info(topps_card_id, panel_code, side);
        else
            get_group_cps_info(group, panel_code, side);
    });

    function reset_after_add_error()
    {
        if(get_cps_selected() > 0) $('#create_scatters').show();
    }

    $("#topps_card_id_add_cps, #panel_code_add_cps, #side_add_cps")
    .keypress(function(e)
    {
        enter_add(e);
    });

    function enter_add(e)
    {
        var code = (e.keyCode ? e.keyCode : e.which);
        if (code == 13)
            $("#add_cps").click();
    }

    $('#create_scatters').click(function()
    {
        var that_create_scatters = $(this);
        that_create_scatters.hide();
        var proof_confirmation_screen = $('#proof_confirmation_screen');
        reset_to_be_created_view();

        $.each(selected_cps, function()
        {
            var unq_str_scat = this.proofed_by+this.proofed_by_ident+this.panel_code+this.side;
            if(!scatter_proofs.hasOwnProperty(unq_str_scat))
            {
                var new_scatter_num = get_num_scatters_project(project.id, this.side, this.panel_code, this.proofed_by+'_'+this.proofed_by_ident) + 1;
                scatter_proofs[unq_str_scat] = {
                    'side': this.side,
                    'panel_code': this.panel_code,
                    'unq_str': unq_str_scat,
                    'new_scatter_num': new_scatter_num,
                    'project': project,
                    'user_creating': user_creating,
                    'suggested_name_middle': ''
                };
                scatter_proofs[unq_str_scat].selected_cps = {};
            }

            scatter_proofs[unq_str_scat].selected_cps[this.unq_str] = this;
        });

        proof_confirmation_screen.append('<h4>Proof sets to be created</h4>');

        $.each(scatter_proofs, function()
        {
            this.name = project.code+'_SCATTER_'+
                this.panel_code+'_'+this.side+'_'+
                this.new_scatter_num+'.pdf';

            this.original_name = this.name;
            var scatter_wrapper = $('<div class="new_scatter_to_be_created_wrap"/>');

            var scatter_name_input = $('<input id="scatterunq_'+this.unq_str+'" title="Customize scatter proof name" class="customize_scatter_name" type="text"/>');
            scatter_wrapper.append('<b><span class="scatter_display_name">'+this.name+'</span></b> ');
            scatter_wrapper.append(scatter_name_input);
            scatter_wrapper.append(' <br/>');
            var table = $('<table/>');
            table.append('<thead><tr><th>Page</th><th>Card ID</th><th>Panel</th></tr></thead>')
            var tbody = $('<tbody/>');
            var page_num = 1;
            var subsets_suggested = [];
            var suggested_name_middle_ = [];
            $.each(this.selected_cps, function()
            {
                tbody.append(this.display_as_row_scatter_selected_cps_tbody(page_num));
                page_num++;
                if(this.proofed_by == 'subset')
                    var group_name__ = this.subset_name;
                else
                    var group_name__ = 'Board '+this.proofed_by_ident;

                if(subsets_suggested.length < 4 && $.inArray(group_name__, subsets_suggested) == -1)
                {
                    var group_name_stripped = group_name__.replace(/[^a-zA-Z0-9_ ]/g, "");
                    group_name_stripped = group_name_stripped.replace(/[^a-zA-Z0-9_]/g, "_");
                    group_name_stripped = group_name_stripped.replace(/AUTOGRAPHED/g, 'AUTO');
                    group_name_stripped = group_name_stripped.replace(/autographed/g, 'auto');
                    group_name_stripped = group_name_stripped.replace(/Autographed/g, 'Auto');
                    group_name_stripped = group_name_stripped.replace(/AUTOGRAPH/g, 'AUTO');
                    group_name_stripped = group_name_stripped.replace(/Autograph/g, 'Auto');
                    group_name_stripped = group_name_stripped.replace(/autograph/g, 'auto');

                    suggested_name_middle_.push(group_name_stripped);
                    subsets_suggested.push(group_name__);
                }
            });

            this.suggested_name_middle = suggested_name_middle_.join("_");
            table.append(tbody);
            scatter_wrapper.append(table);
            proof_confirmation_screen.append(scatter_wrapper);

            scatter_name_input.val(this.suggested_name_middle);
            scatter_name_input.trigger('keyup');
        });

        proof_confirmation_screen.append('<a href="javascript:;" id="confirm_create_scatters">Create These Proof Sets</a>');
    });

    $('.customize_scatter_name').live('keyup', function()
    {
        var that = $(this);
        var input_val = $.trim(that.val());
        input_val = input_val.replace(/[^a-zA-Z0-9_]/g, "");
        if(input_val) input_val += '_';
        var scatter_unq_str = that.attr('id').split('_').pop();
        var scatter = scatter_proofs[scatter_unq_str];
        var finder = 'SCATTER_';
        var pos = scatter.name.indexOf(finder);
        var end = finder.length;
        var position = pos+end;
        scatter.name = [scatter.original_name.slice(0, position), input_val, scatter.original_name.slice(position)].join('');
        that.parent().find('.scatter_display_name').text(scatter.name);
    });

    $('#confirm_create_scatters').live('click', function()
    {
        var api_req = "api_scatter_req=1&create_scatters=1"+
                    "&scatter_proofs="+encodeURIComponent(JSON.stringify(scatter_proofs));

        var main_content = $('#main_content');
        main_content.empty();
        main_content.append('Creating proofs... <img src="../images/spinner.gif" style="width: 16px;"/>');

        $.ajax(
        {
            type: "POST",
            url: "class.ScatterCreator.php",
            data: api_req,
            dataType: "json",
            success: function(data)
            {
                //console.log(data); return;
                main_content.empty();
                $.each(data, function(k,v)
                {
                    main_content.append('<a target="_blank" href="../ProofReviewCenter/proofReviewCenter.php?id='+k+'">'+v+'</a> <br/>');
                });
                main_content.show();
            }
        });
    });

    function get_cps_info(topps_card_id, panel_code, side)
    {
        var api_req = "api_scatter_req=1&get_cps_info=1"+
                    "&project_id="+project.id+
                    "&topps_card_id="+topps_card_id+
                    "&panel_code="+panel_code+
                    "&side="+side;

        var unq_str = topps_card_id + panel_code + side;

        if(selected_cps.hasOwnProperty(unq_str))
        {
            alert('This card panel side has already been selected.');
            reset_after_add_error();
            return;
        }

        $.ajax(
        {
            type: "GET",
            url: "class.ScatterCreator.php",
            data: api_req,
            dataType: "json",
            success: function(data)
            {
                //console.log(data); return;
                if(data && !data.error)
                {
                    var result = add_cps_from_data_row(data, side, panel_code);
                    if(result === false) reset_after_add_error();
                    $('#topps_card_id_add_cps').select();
                    $('#create_scatters').show();
                    $("a.view_licensor").fancybox({'type' : 'image'});
                }
                else
                {
                    alert('Error finding card. Please try again.');
                    reset_after_add_error();
                    return;
                }
            }
        });
    }

    function get_group_cps_info(group, panel_code, side)
    {
        var group_type, group_ident, group_split;
        group_split = group.split('_');
        group_type = group_split[0];
        group_ident = group_split[1];

        var api_req = "api_scatter_req=1&get_group_cps_info=1"+
                    "&project_id="+project.id+
                    "&group_type="+group_type+
                    "&group_ident="+group_ident+
                    "&panel_code="+panel_code+
                    "&side="+side;

        $.ajax(
        {
            type: "GET",
            url: "class.ScatterCreator.php",
            data: api_req,
            dataType: "json",
            success: function(data)
            {
                if(data && !data.error && data.length > 0)
                {
                    $.each(data, function()
                    {
                        var unq_str = this.topps_card_id + panel_code + side;
                        if(selected_cps.hasOwnProperty(unq_str))
                        {
                            selected_cps[unq_str].remove_cps();
                        }
                        var result = add_cps_from_data_row(this, side, panel_code);
                        if(result === false) reset_after_add_error();
                        $("a.view_licensor").fancybox({'type' : 'image'});
                    });

                    $('#create_scatters').show();
                }
                else
                {
                    if(data.group_has_proof)
                    {
                        alert('This group has already been proofed. It cannot be added.');
                    }
                    else
                    {
                        alert('Error finding cards. Please try again.');
                    }

                    reset_after_add_error();
                    return;
                }
            }
        });
    }

    function add_cps_from_data_row(data, side, panel_code)
    {
        if(data.cps_out_for_proof && data.cps_out_for_proof !== false)
        {
            var msg_ = 'This CPS is currently out for proof. It cannot be added: <a href="../ProofReviewCenter/proofReviewCenter.php?id='+data.cps_out_for_proof.id+'" target="_blank">'+data.cps_out_for_proof.file_name+'</a>';
            $('#error_list').append('<li>'+data.topps_card_id+'-'+panel_code+'-'+side+': '+msg_+'</li>');
            return false;
        }
        else if(data.has_been_imposed && data.has_been_imposed !== false)
        {
            $('#error_list').append('<li class="yellow_warning">'+data.topps_card_id+'-'+panel_code+'-'+side+': CPS has been added, but note that it has been imposed in the past: <a href="../ProofReviewCenter/getProofSetAnnotations.php?id='+data.has_been_imposed.id+'" target="_blank">'+data.has_been_imposed.file_name+'</a></li>');
        }
        var unq_str = data.topps_card_id + panel_code + side;
        var cps_ = new cps (
            data.card_panel_id, side, data.subset_id,
            panel_code, data.topps_card_id, data.subset_name,
            unq_str, data.production_status, data.status,
            data.proofed_by, data.proofed_by_ident, data.ripped
        );

        selected_cps[unq_str] = cps_;
        cps_.display_as_row_selected_cps_tbody();
        return true;
    }

    var cps = function(card_panel_id, side, subset_id, panel_code,
        topps_card_id, subset_name, unq_str, production_status, status,
        proofed_by, proofed_by_ident, ripped)
    {
        this.card_panel_id = card_panel_id;
        this.side = side;
        this.subset_id = subset_id;
        this.panel_code = panel_code;
        this.topps_card_id = topps_card_id;
        this.subset_name = subset_name;
        this.side_display = (this.side === 'F') ? 'FR' : 'BK';
        this.production_status = production_status;
        this.status = status;
        this.proofed_by = proofed_by;
        this.proofed_by_ident = proofed_by_ident;
        this.unq_str = unq_str;
        this.ripped = ripped;
    }

    cps.prototype.display_as_row_selected_cps_tbody = function()
    {
        var tstamp = new Date().getTime();
        var preview_ = '<a class="view_licensor" rel="group1" href="http://170.55.134.215/'+project.code+'/'+project.code+'_Forms/images/'+project.code+'_'+this.topps_card_id+'_'+this.side_display+'.jpg?'+tstamp+'"><img class="view_licensor_img" title="View licensor" width="12" height="12" src="../images/eye2.png"></a>';

        var production_status_td_class = '';
        var production_status_td_title = '';
        if(this.ripped == 0)
        {
            production_status_td_class += ' yellow_warning';
            production_status_td_title = 'This CPS cannot be reviewed in the proof until it has been composed / ripped. It will be automatically removed if left uncomposed when the user returns the proof.';
        }

        window['selected_cps_tbody'].append
        (
            $('<tr id="selected_cps_tbody_'+this.unq_str+'"/>')
                .append('<td>'+this.subset_name+'</td>')
                .append('<td>'+this.topps_card_id+'</td>')
                .append('<td>'+this.panel_code+'</td>')
                .append('<td>'+this.side_display+'</td>')
                .append('<td title="'+production_status_td_title+'" class="'+production_status_td_class+'">'+this.production_status+'</td>')
                .append('<td>'+preview_+'</td>')
                .append('<td class="cps_selected_action_wrap"><span title="Remove CPS from scatter" class="delete_cps_tbody">Remove</span></td>')
        );
    }

    cps.prototype.display_as_row_scatter_selected_cps_tbody = function(page_num)
    {
        this.page_number = page_num;
        return $('<tr id="scatter_selected_cps_tbody_'+this.unq_str+'"/>')
                .append('<td>'+page_num+'</td>')
                .append('<td>'+this.topps_card_id+'</td>')
                .append('<td>'+this.panel_code+'</td>');
    }

    cps.prototype.remove_cps = function()
    {
        $('#selected_cps_tbody_'+this.unq_str).remove();
        delete selected_cps[this.unq_str];
    }

    function get_cps_selected()
    {
        return Object.keys(selected_cps).length;;
    }

    $('.delete_cps_tbody').live('click', function()
    {
        var that_img = $(this);
        var row = that_img.closest('tr');
        var cps_unq = row.attr('id').split('_').pop();
        var cps = selected_cps[cps_unq];
        cps.remove_cps();

        var num_cps_left = get_cps_selected();
        var show_create = (num_cps_left > 0);
        reset_to_be_created_view(show_create);
        if(num_cps_left === 0)
            $('#create_scatters').hide();
    });

    function get_num_scatters_project(project_id, side, panel_code, group_ident)
    {
        var num = 0;

        $.ajax(
        {
            type: "GET",
            url: "class.ScatterCreator.php",
            data: "api_scatter_req=1&get_num_scatters_project="+project.id+
                    "&side="+side+"&panel_code="+panel_code+"&group_ident="+group_ident,
            dataType: "json",
            async: false,
            success: function(data)
            {
                num = data;
            }
        });

        return num;
    }
</script>
<?php include('../includes/footer.php'); ?>