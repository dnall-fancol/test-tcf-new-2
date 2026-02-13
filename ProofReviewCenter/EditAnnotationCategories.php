<?php
require_once('../login/loginChecker.php');
require_once('class.CardPanelSideAnnotationCategory.php');
require_once('class.CardPanelSideAnnotationTemplate.php');

$categories = CardPanelSideAnnotationCategory::fetch_all(false, true, true);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
        <title>TCF - Standard Annos &amp; Categories</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/edit_annotation_categories.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4>Standard Annotation &amp; Category Maintenance</h4>

            <table cellpadding="0" cellspacing="0" id="categories_table">
                <thead>
                <tr>
                    <th>Category</th>
                    <th>Keyword</th>
                    <th>Keyword2</th>
                    <th>Keyword3</th>
                    <th>Keyword4</th>
                    <th>Keyword5</th>
                    <th>Used</th>
                    <th>Active</th>
                    <th>Standard Annos</th>
                    <th></th>
                </tr>
                </thead>
                <tbody id="categories_wrapper"></tbody>
            </table>

            <label>Add Category</label>
            <input type="text" id="add_category_name"/>
            <a class="button2" href="javascript:;" id="add_category">Add</a>
        </div>
    </div>
    <script type="text/javascript">
    var categories = <?php echo json_encode($categories); ?>;
    var inactive_flag = '<img class="active_image" title="Inactive. Click to activate." src="../images/flag_red.png"/>';
    var active_flag = '<img class="active_image" title="Active. Click to deactivate." src="../images/flag_green.png"/>';

    $(document).ready(function () {
        $.each(categories, function () {
            if (this.name == 'Normal')
                return true;

            add_category_to_table(this);
        });
    });

    $('#add_category').click(function () {
        $(this).hide();
        var that_add_cat = this;
        var new_cat = {};
        new_cat.name = $('#add_category_name').val();

        if (!new_cat.name) {
            alert('Please enter a category.');
            $(that_add_cat).show();
            return;
        }

        new_cat = JSON.stringify(new_cat);

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "add_annotation_category=" + new_cat,
            dataType: "json",
            success: function (data) {
                add_category_to_table(data);
                $(that_add_cat).show();
                $('#add_category_name').val('');
            }
        });
    });

    $('.add_template').live('click', function () {
        $(this).hide();
        var that_add_temp = $(this);
        var new_temp = {};
        var add_temp_input_ = that_add_temp.parent().find('.add_template_name');
        new_temp.name = add_temp_input_.val();
        new_temp.category_id = that_add_temp.closest('tr.category').attr('id').split('_').pop();

        if (!new_temp.name) {
            alert('Please enter a standard annotation.');
            that_add_temp.show();
            return;
        }

        new_temp = encodeURIComponent(JSON.stringify(new_temp));

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "add_annotation_template=" + new_temp,
            dataType: "json",
            success: function (data) {
                var cat_row = $('#categoryid_' + data.id);
                cat_row.replaceWith(add_category_to_table(data, true));
                that_add_temp.show();
                add_temp_input_.val('');
            }
        });
    });

    $('.category_keyword_column').live('click', function () {
        var keyword_text = $(this).find('.category_keyword_text');
        var keyword_input = $(this).find('.category_keyword_input');

        if (keyword_text.not(':hidden')) {
            keyword_text.hide();
            keyword_input.show();
        } else {
            keyword_text.show();
            keyword_input.hide();
        }
    });

    $('.keyword_column').live('click', function () {
        var keyword_text = $(this).find('.keyword_text');
        var keyword_input = $(this).find('.keyword_input');

        if (keyword_text.not(':hidden')) {
            keyword_text.hide();
            keyword_input.show();
        } else {
            keyword_text.show();
            keyword_input.hide();
        }
    });

    $('.category_name_column').live('click', function () {
        var category_name_text = $(this).find('.category_name_text');
        var category_name_input = $(this).find('.category_name_input');

        if (category_name_text.not(':hidden')) {
            category_name_text.hide();
            category_name_input.show();
        } else {
            category_name_text.show();
            category_name_input.hide();
        }
    });

    $('.category_name_input').live('blur keyup', function (e) {
        if (e.type === 'keyup') {
            var code = (e.keyCode ? e.keyCode : e.which);
            if (code != 13)
                return;
        }

        var parent_ = $(this).parent();

        var category_name = $(this).val();
        var category_id = parent_.parent().attr('id').split('_').pop();

        if (!category_name) {
            alert('Please enter a category.');
            return;
        }

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "edit_annotation_category=" + category_id + "&name=" + category_name,
            dataType: "text",
            success: function (data) {

            }
        });

        $(this).hide();
        parent_.find('.category_name_text').show().text(category_name);
    });

    $('.category_keyword_input').live('blur keyup', function (e) {
        if (e.type === 'keyup') {
            var code = (e.keyCode ? e.keyCode : e.which);
            if (code != 13)
                return;
        }

        var parent_ = $(this).parent();

        var keyword = $(this).val();
        var splitId = parent_.attr('id').split('_');
        var keyword_num = splitId.pop();
        if (keyword_num == '1') {
            keyword_num = '';
        }
        var category_id = splitId.pop();

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: {
                edit_annotation_category_keyword: keyword,
                category_id: category_id,
                keyword_num: keyword_num
            },
            dataType: "text",
            success: function (data) {

            }
        });

        $(this).hide();
        parent_.find('.category_keyword_text').show().text(keyword);
    });

    $('.keyword_input').live('blur keyup', function (e) {
        if (e.type === 'keyup') {
            var code = (e.keyCode ? e.keyCode : e.which);
            if (code != 13)
                return;
        }

        var parent_ = $(this).parent();

        var keyword = $(this).val();
        var template_id = parent_.parent().attr('id').split('_').pop();
        var keyword_num = parent_.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "edit_annotation_template_keyword=" + keyword + "&keyword_num=" + keyword_num + "&template_id=" + template_id,
            dataType: "text",
            success: function (data) {

            }
        });

        $(this).hide();
        parent_.find('.keyword_text').show().text(keyword);
    });

    $('.delete_template').live('click', function () {
        var template_row = $(this).parent().parent();

        if (template_row.hasClass('is_being_used')) {
            alert('This standard annotation is being used. It cannot be deleted.');
            return;
        }

        var template_id = template_row.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "delete_annotation_template=" + template_id,
            dataType: "text",
            success: function (data) {

            }
        });

        template_row.remove();
    });

    $('.delete_category').live('click', function () {
        var cat_row = $(this).parent().parent();

        if (cat_row.hasClass('is_being_used')) {
            alert('This category is being used. It cannot be deleted.');
            return;
        }

        var cat_id = cat_row.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "delete_annotation_category=" + cat_id,
            dataType: "text",
            success: function (data) {

            }
        });

        cat_row.remove();
    });

    function toggle_active(id, toggle, type) {
        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "anno_" + type + "_toggle_active=" + id + "&toggle=" + toggle,
            dataType: "json",
            success: function (data) {

            }
        });
    }

    $('.active_image').live('click', function () {
        var row = $(this).parent().parent();
        var active_image = $(this);

        if (row.hasClass('template')) {
            var type = 'template';
        } else {
            var type = 'category';
        }

        if (row.hasClass('active')) {
            var toggle = 0;
            row.removeClass('active');
            active_image.replaceWith(inactive_flag);

            if (type == 'category') {
                var temps_ = row.find('.template');
                temps_.removeClass('active');
                temps_.find('.active_image').replaceWith(inactive_flag);
            }
        } else {
            if (type == 'template') {
                var cat_row = row.closest('tr.category');
                if (!cat_row.hasClass('active')) {
                    alert('This standard annotation cannot be activated because the category is inactive.');
                    return;
                }
            }

            var toggle = 1;
            row.addClass('active');
            active_image.replaceWith(active_flag);
        }

        toggle_active(row.attr('id').split('_').pop(), toggle, type);
    });

    function add_template_to_table_body(table_body, template) {
        var temps_classes = 'template';

        if (template.is_being_used)
            temps_classes += ' is_being_used';

        if (template.active == 1) {
            var active_inner = active_flag;
            temps_classes += ' active';
        } else {
            var active_inner = inactive_flag;
        }

        var active_wrapper = $('<td class="active_wrapper">' + active_inner + '</td>');

        var row = $('<tr class="' + temps_classes + '" id="templateid_' + template.id + '"></tr>');
        row.append('<td class="template_name"><span class="template_name_text">' + template.name + '</span><input type="text" class="template_name_input" value="' + template.name + '"/></td>');
        row.append('<td id="keywordtd_' + template.id + '_1" class="keyword_column"><span class="keyword_text">' + template.keyword + '</span><input type="text" class="keyword_input" value="' + template.keyword + '"/></td>');
        row.append('<td id="keywordtd_' + template.id + '_2" class="keyword_column"><span class="keyword_text">' + template.keyword2 + '</span><input type="text" class="keyword_input" value="' + template.keyword2 + '"/></td>');
        row.append('<td id="keywordtd_' + template.id + '_3" class="keyword_column"><span class="keyword_text">' + template.keyword3 + '</span><input type="text" class="keyword_input" value="' + template.keyword3 + '"/></td>');
        row.append('<td id="keywordtd_' + template.id + '_4" class="keyword_column"><span class="keyword_text">' + template.keyword4 + '</span><input type="text" class="keyword_input" value="' + template.keyword4 + '"/></td>');
        row.append('<td id="keywordtd_' + template.id + '_5" class="keyword_column"><span class="keyword_text">' + template.keyword5 + '</span><input type="text" class="keyword_input" value="' + template.keyword5 + '"/></td>');
        row.append('<td>' + template.times_used + '</td>');
        row.append(active_wrapper);
        row.append('<td class="template_edit"><img class="delete_template" title="Delete Standard Anno" src="../images/delete.png"/></td>');

        table_body.append(row);
    }

    function add_category_to_table(new_cat, return_it) {
        var template_body = $('<tbody class="templates_wrapper"></tbody>');

        $.each(new_cat.templates, function () {
            add_template_to_table_body(template_body, this);
        });

        var templates = $('<table cellpadding="0" cellspacing="0"><thead><tr><th>Standard Anno</th><th>Keyword</th><th>Keyword2</th><th>Keyword3</th><th>Keyword4</th><th>Keyword5</th><th>Used</th><th>Active</th><th></th></tr></thead></table>')
            .append(template_body);

        var temp_td = $('<td></td>')
            .append($('<div/>').append(templates));

        temp_td.append('<div class="template_input_options"><label>Add Standard Anno</label><input type="text" class="add_template_name"/><a class="button2 add_template" href="javascript:;">Add</a></div>');

        var cats_classes = 'category';

        if (new_cat.is_being_used)
            cats_classes += ' is_being_used';

        if (new_cat.active == 1) {
            var active_inner = active_flag;
            cats_classes += ' active';
        } else {
            var active_inner = inactive_flag;
        }

        var active_wrapper = $('<td class="active_wrapper">' + active_inner + '</td>');

        var new_row = $('<tr class="' + cats_classes + '" id="categoryid_' + new_cat.id + '"></tr>')
            .append('<td class="category_name_column"><span class="category_name_text">' + new_cat.name + '</span><input type="text" class="category_name_input" value="' + new_cat.name + '"/></td>')
            .append('<td id="keywordtd_' + new_cat.id + '_1" class="category_keyword_column"><span class="category_keyword_text">' + new_cat.keyword + '</span><input type="text" class="category_keyword_input" value="' + new_cat.keyword + '"/></td>')
            .append('<td id="keywordtd_' + new_cat.id + '_2" class="category_keyword_column"><span class="category_keyword_text">' + new_cat.keyword2 + '</span><input type="text" class="category_keyword_input" value="' + new_cat.keyword2 + '"/></td>')
            .append('<td id="keywordtd_' + new_cat.id + '_3" class="category_keyword_column"><span class="category_keyword_text">' + new_cat.keyword3 + '</span><input type="text" class="category_keyword_input" value="' + new_cat.keyword3 + '"/></td>')
            .append('<td id="keywordtd_' + new_cat.id + '_4" class="category_keyword_column"><span class="category_keyword_text">' + new_cat.keyword4 + '</span><input type="text" class="category_keyword_input" value="' + new_cat.keyword4 + '"/></td>')
            .append('<td id="keywordtd_' + new_cat.id + '_5" class="category_keyword_column"><span class="category_keyword_text">' + new_cat.keyword5 + '</span><input type="text" class="category_keyword_input" value="' + new_cat.keyword5 + '"/></td>')
            .append('<td>' + new_cat.times_used + '</td>')
            .append(active_wrapper)
            .append(temp_td)
            .append('<td class="category_edit"><img title="Delete Category" class="delete_category" src="../images/delete.png"/></td>');

        if (return_it)
            return new_row;

        $('#categories_wrapper').append(new_row);
    }

    $('.template_name').live('click', function () {
        var template_row = $(this).parent();

        if (template_row.hasClass('is_being_used')) {
            alert('This standard annotation is being used. It\'s text cannot be edited.');
            return;
        }

        var template_name_text = $(this).find('.template_name_text');
        var template_name_input = $(this).find('.template_name_input');

        if (template_name_text.not(':hidden')) {
            template_name_text.hide();
            template_name_input.show();
        } else {
            template_name_text.show();
            template_name_input.hide();
        }
    });

    $('.template_name_input').live('blur keyup', function (e) {
        if (e.type === 'keyup') {
            var code = (e.keyCode ? e.keyCode : e.which);
            if (code != 13)
                return;
        }

        var parent_ = $(this).parent();

        var template_name = $(this).val();
        var template_id = parent_.parent().attr('id').split('_').pop();

        if (!template_name) {
            alert('Please enter a standard anno.');
            return;
        }

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "edit_annotation_template=" + template_id + "&name=" + template_name,
            dataType: "text",
            success: function (data) {

            }
        });

        $(this).hide();
        parent_.find('.template_name_text').show().text(template_name);
    });
    </script>
<?php include('../includes/footer.php'); ?>