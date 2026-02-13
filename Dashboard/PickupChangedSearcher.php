<?php

require_once('../login/loginChecker.php');

$res_changed = mysql_query("SELECT
                                ci.image_name,
                                pr.code project_code,
                                su.name subset_name,
                                su.id subset_id
                            FROM card_images ci
                            INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE
                                ci.pickup_image_changed = 1
                                AND ca.active = 1
                                AND pr.active = 1
                                AND pr.shipped_product = 0
                            ORDER BY
                                pr.code,
                                su.name,
                                ci.image_name");

$proj_i_changed = array();

while($row_i = mysql_fetch_assoc($res_changed)) {
    $proj_i_changed[$row_i['project_code']][$row_i['subset_name']][] = $row_i;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Pickup Changes</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            #content { width: 96.5%; padding-right: 14px; }
            select { font-size: 12px; font-family: Arial; }
            .project_wrap { margin-top: 15px; margin-bottom: 15px; }
            .project_wrap table { margin-top: 5px; width: auto; height: auto; }
            .project_wrap h5 { font-size: smaller; text-decoration: underline; }
            .to_be_copied { display: none; }
            .copy_container, .copy_project_container { position: relative !important; }
            .copy_button { color: #2D9AD3;}
        </style>

        <script type="text/javascript" src="../script/jquery.zclip.min.js"></script>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Pickup Changes
            <span id="project_info_holder">
                <b>Project:</b>
                <select id="project_select">
                <option value="">Project</option>
                <?php
                foreach($proj_i_changed as $project_code => $proj__) {
                    echo "<option value='{$project_code}'>{$project_code}</option>";
                }
                ?>
                </select>
            </span>
        </h5>
        <span id="right_top_menu"><span id="copy_all_projects" class="copy_button">Copy All Projects</span></span>
        <?php
        $all_projects_str = '';
        foreach($proj_i_changed as $project_code => $subsets) { ?>
        <div class="project_wrap" id="projectwrap_<?php echo $project_code; ?>">
            <h5><?php echo $project_code; ?></h5>
            <div class="copy_project_container"><span id='copyproject_<?php echo $project_code; ?>' class='copy_project_button copy_button'>Copy Project</span></div>
            <table>
                <thead>
                    <th>Subset</th>
                    <th>Changes PU Images</th>
                    <th>Copy</th>
                </thead>
                <tbody>
                <?php
                $project_images_str = '';
                foreach($subsets as $subset_name => $images) {
                    echo "<tr>
                              <td>{$subset_name}</td>
                              <td class='images_td'>";

                    $images_subset_str = '';
                    foreach($images as $image) {
                        $images_subset_str .= "{$image['image_name']} || ";
                        $subset_id = $image['subset_id'];
                    }
                    $project_images_str .= $images_subset_str;
                    $images_subset_str = substr($images_subset_str, 0, -4);
                    echo trim($images_subset_str);

                    echo "    </td>
                          <td>
                              <div class='copy_container'>
                                  <span id='copysubsetid_{$subset_id}' class='copy_subset_button copy_button'>Copy</span>
                                  <span id='copysubsetidtext_{$subset_id}' class='to_be_copied'>{$images_subset_str}</span>
                              </div>
                          </td>
                          </tr>";
                }
                ?>
                </tbody>
            </table>
            <?php
            $all_projects_str .= $project_images_str;
            $project_images_str = substr($project_images_str, 0, -4);
            ?>
            <span id='copyprojecttext_<?php echo $project_code; ?>' class='to_be_copied'><?php echo trim($project_images_str); ?></span>
        </div>
        <?php } ?>
        <?php $all_projects_str = substr($all_projects_str, 0, -4);  ?>
        <span id='copyallprojecttext' class='to_be_copied'><?php echo trim($all_projects_str); ?></span>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('.copy_subset_button').each(function() {
            var subset_id = $(this).attr('id').split('_').pop();

            $("#copysubsetid_"+subset_id).zclip({
                path:'../script/ZeroClipboard.swf',
                copy: $('#copysubsetidtext_'+subset_id).text()
            });
        });

        $('.copy_project_button').each(function() {
            var project_code = $(this).attr('id').split('_').pop();

            $("#copyproject_"+project_code).zclip({
                path:'../script/ZeroClipboard.swf',
                copy: $('#copyprojecttext_'+project_code).text()
            });
        });

        $("#copy_all_projects").zclip({
            path:'../script/ZeroClipboard.swf',
            copy: $('#copyallprojecttext').text()
        });
    });

    $('#project_select').change(function() {
        var project_code = $(this).val();
        var project_wraps = $('.project_wrap');

        if(project_code) {
            var sel_project_wrap = $('#projectwrap_'+project_code);
            project_wraps.hide();
            sel_project_wrap.show();
        } else {
            project_wraps.show();
        }
    });
</script>
<?php include('../includes/footer.php'); ?>