<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');

$subsetsT = new Subsets();
$subsetTypesT = new SubsetTypes();
$subsetAutoTypesT = new SubsetAutoTypes();
$subsetRelicTypesT = new SubsetRelicTypes();
$subsetRelicSizesT = new SubsetRelicSizes();

if(empty($_GET['subsetId'])) die('No subsetId provided');
$subset = $subsetsT->fetchById($_GET['subsetId']);
if(!$subset) die('Subset not found');
$component = $subset->getComponent();
$project = $component->getProject();
$allSubsetTypes = $subsetTypesT->all(array());
$allSubsetAutoTypes = $subsetAutoTypesT->all(array());
$allSubsetRelicTypes = $subsetRelicTypesT->all();
$allSubsetRelicSizes = $subsetRelicSizesT->all();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
        <title>TCF :: Subset Relic Settings</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #rel_auto_left, #rel_auto_right { display: inline; float: left; }
            #rel_auto_left { width: 30%; }
            #rel_auto_right { width: 68%; }
            #rel_auto_left > div { margin-bottom: 8px; }
            #save_wrap { margin-top: 45px; }
            #save_errors { color: #eb5058; margin-top: 20px; }
            h5 { padding-top: 0px; margin-top: 5px; margin-bottom: 0; padding-bottom: 0; }
            h3 { font-size: 12px; color: #666666; margin-top: 3px; margin-bottom: 12px; padding-bottom: 5px; letter-spacing: normal; }
            input.relic_width, input.relic_height { width: 45px; }
            input.relic_height { margin-right: 10px; }
            td.size-wrap {
                white-space: nowrap;
                width: 250px;
                vertical-align: top;
            }
        </style>
    </head>
<body>
<div id="contatiner">
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="rel_auto_left">
                <h5>Subset ATO/REL Configuration</h5>
                <h3><?php echo "{$project->code} - {$component->name} - {$subset->name}"; ?></h3>
                <div>
                    <label for="subset_type_id">Subset Type</label>
                    <select id="subset_type_id">
                        <option value=""></option>
                        <?php
                        foreach($allSubsetTypes as $subsetType) {
                            $sel = ($subsetType->id === $subset->subset_type_id) ? "selected='selected'" : "";
                            echo "<option {$sel} value='{$subsetType->id}'>{$subsetType->name}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label for="subset_auto_type_id">Auto Type</label>
                    <select id="subset_auto_type_id">
                        <option value=""></option>
                        <?php
                        foreach($allSubsetAutoTypes as $subsetAutoType) {
                            $sel = ($subsetAutoType->id == $subset->subset_auto_type_id) ? "selected='selected'" : "";
                            echo "<option {$sel} value='{$subsetAutoType->id}'>{$subsetAutoType->name}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label for="relics_per_subject"># REL/Subject</label>
                    <select id="relics_per_subject">
                        <option value=""></option>
                        <?php
                        for($i=1;$i<11;$i++) {
                            $sel = ($i == $subset->relics_per_subject) ? "selected='selected'" : "";
                            echo "<option {$sel} value='{$i}'>{$i}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div id="save_wrap">
                    <button id="save">Save Configuration</button>
                    <ul id="save_errors"></ul>
                </div>
            </div>
            <div id="rel_auto_right">
                <div id="relics_wrap"></div>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript" src="../script/jquery-2.0.3.min.js"></script>
<script type="text/javascript">
    var subset = <?php echo json_encode($subset->toArray()); ?>;
    var allSubsetTypes = <?php echo json_encode($allSubsetTypes->toArray()); ?>;
    var allSubsetAutoTypes = <?php echo json_encode($allSubsetAutoTypes->toArray()); ?>;
    var allSubsetRelicTypes = <?php echo json_encode($allSubsetRelicTypes->toArray()); ?>;
    var allSubsetRelicSizes = <?php echo json_encode($allSubsetRelicSizes->toArray()); ?>;

    var save_errors = $('#save_errors');
    var relics_wrap = $('#relics_wrap');

    var relicItemTypeSelectExample = $('<select class="subset_relic_type_id"/>');
    $.each(allSubsetRelicTypes, function() {
        var sel = (this.name === 'Swatch') ? 'selected="selected"' : '';
        relicItemTypeSelectExample.append($('<option '+sel+' value="'+this.id+'">'+this.name+'</option>'));
    });

    var relicAltItemTypeSelectExample = $('<select class="alternate_relic_type_id"/>');
    relicAltItemTypeSelectExample.append($('<option value=""></option>'));
    $.each(allSubsetRelicTypes, function() {
        relicAltItemTypeSelectExample.append($('<option value="'+this.id+'">'+this.name+'</option>'));
    });

    var relicItemSizeSelectExample = $('<select class="subset_relic_size_id" />');
    relicItemSizeSelectExample.append($('<option selected="selected" value="">Common Sizes</option>'));
    $.each(allSubsetRelicSizes, function() {
        relicItemSizeSelectExample.append($('<option value="'+this.id+'">'+this.width+' &times; '+this.height+'</option>'));
    });

    $(document).ready(function() {
        $('#save').click(function() {
            var that = $(this);

            that.prop('disabled', true);
            save_errors.empty();
            var errors = [];

            var subset_type_id = $('#subset_type_id').val();
            var subset_auto_type_id = $('#subset_auto_type_id').val();
            var relics_per_subject = $('#relics_per_subject').val();

            if(subset_type_id) {
                var subset_type = getFromCollectionById(allSubsetTypes, subset_type_id);
                if(subset_type.is_auto == '1' && !subset_auto_type_id) errors.push('Please select a subset auto type');
                if(subset_type.is_relic == '1' && !relics_per_subject) errors.push('Please select the number of relics per subject');
            } else {
                errors.push('Please select a subset type');
            }

            if(errors.length > 0) {
                $.each(errors, function() {
                    save_errors.append('<li>'+this+'</li>');
                });
                that.prop('disabled', false);
                return;
            }

            var subset_relics = [];

            $('#subset_relics_row_wrap tr').each(function() {
                var row = $(this);
                subset_relics.push({
                    subset_relic_type_id: row.find('.subset_relic_type_id').val(),
                    alternate_relic_type_id: row.find('.alternate_relic_type_id').val(),
                    relic_width: parseFloat(row.find('.relic_width').val()),
                    relic_height: parseFloat(row.find('.relic_height').val())
                });
            });

            $.post(
                'SubsetATORELConfigHelper.php',
                {
                    save: 1,
                    subset_type_id: subset_type_id,
                    subset_auto_type_id: subset_auto_type_id,
                    relics_per_subject: relics_per_subject,
                    subset_id: subset.id,
                    subset_relics: subset_relics
                },
                function(response) {
                    if(response.hasOwnProperty('status') && response.status == 'error' && response.hasOwnProperty('errors')) {
                        save_errors.empty();
                        $.each(response.errors, function() {
                            save_errors.append('<li>'+this+'</li>');
                        });
                    } else {
                        window.opener.refreshLastSubsetTypePopup();
                        window.close();
                    }
                    that.prop('disabled', false);
                },
                'json'
            );
        });

        $('#subset_type_id').change(function() {
            enableOrDisableSubsetAutoType();
            enableOrDisableRelicsPerSubject();
            displayOrHideRelics();
        });

        $('#relics_per_subject').change(function() {
            displayOrHideRelics();
        });

        enableOrDisableSubsetAutoType();
        enableOrDisableRelicsPerSubject();
        displayOrHideRelics();
    });

    function getFromCollectionById(collection, id) {
        var found = null;
        $.each(collection, function() {
            if(this.id == id) {
                found = this;
                return false;
            }
        });
        return found;
    }

    function enableOrDisableSubsetAutoType() {
        var subset_type_id = $('#subset_type_id');
        var subset_auto_type_id = $('#subset_auto_type_id');
        var subset_type = getFromCollectionById(allSubsetTypes, subset_type_id.val());

        if(subset_type.is_auto == '1') {
            subset_auto_type_id.prop('disabled', false);
        } else {
            subset_auto_type_id.prop('disabled', true);
            subset_auto_type_id.val('');
        }
    }

    function enableOrDisableRelicsPerSubject() {
        var subset_type_id = $('#subset_type_id');
        var relics_per_subject = $('#relics_per_subject');
        var subset_type = getFromCollectionById(allSubsetTypes, subset_type_id.val());

        if(subset_type.is_relic == '1') {
            relics_per_subject.prop('disabled', false);
        } else {
            relics_per_subject.prop('disabled', true);
            relics_per_subject.val('');
        }
    }

    function displayOrHideRelics() {
        var relics_per_subject = $('#relics_per_subject').val();
        relics_wrap.empty();

        if(relics_per_subject) {
            $.getJSON('subsetATORELConfigHelper.php', { get_subset_relics: subset.id }, function(subsetRelics) {
                var table = $('<table/>').append($('<thead/>').append($('<tr/>').append('<th/>').append('<th>Item Type</th>').append('<th>Alt Item Type</th>').append('<th>Item Size (Inches - W &times; H)</th>')));
                var tbody = $('<tbody id="subset_relics_row_wrap"/>');
                var relicNum = 0;
                var maxRelicsToShow = parseInt(relics_per_subject);

                $.each(subsetRelics, function() {
                    if(relicNum >= maxRelicsToShow) return false;
                    relicNum++;
                    addRelicRow(tbody, relicNum, this);
                });

                if(relicNum < 10) {
                    for(var i=0;i<10;i++) {
                        if(relicNum >= maxRelicsToShow) break;
                        relicNum++;
                        addRelicRow(tbody, relicNum, null);
                    }
                }

                relics_wrap.append(table.append(tbody));
            });
        }
    }

    function addRelicRow(tbody, num, subset_relic) {
        var row = $('<tr/>');

        var itemTypeSel = relicItemTypeSelectExample.clone();
        var altItemTypeSel = relicAltItemTypeSelectExample.clone();
        var itemSizeSel = relicItemSizeSelectExample.clone();

        var widthInput = $('<input type="text" class="relic_width" placeholder="Width:" />');
        var heightInput = $('<input type="text" class="relic_height" placeholder="Height:" />');

        if(subset_relic) {
            itemTypeSel.val(''+subset_relic.subset_relic_type_id);
            if(subset_relic.alternate_relic_type_id) {
                altItemTypeSel.val(''+subset_relic.alternate_relic_type_id);
            }
            widthInput.val(subset_relic.relic_width);
            heightInput.val(subset_relic.relic_height);
        }

        row.append($('<td>Relic #'+num+'</td>'));
        row.append($('<td/>').append(itemTypeSel));
        row.append($('<td/>').append(altItemTypeSel));
        var sizeTd = $('<td class="size-wrap"/>');
        sizeTd.append(widthInput);
        sizeTd.append(' &times; ');
        sizeTd.append(heightInput);
        sizeTd.append(itemSizeSel);
        row.append(sizeTd);
        tbody.append(row);

        itemSizeSel.change(function() {
            var that = $(this);
            var size_id = that.val();
            if(size_id) {
                $.each(allSubsetRelicSizes, function() {
                    if(this.id == size_id) {
                        widthInput.val(''+this.width);
                        heightInput.val(''+this.height);
                    }
                });
                that.val('');
            }
        });
    }
</script>
</body>
</html>