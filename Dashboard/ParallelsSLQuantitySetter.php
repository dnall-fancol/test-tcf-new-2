<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.ParallelSubsets.php');
require_once('../includes/class.ParallelTypes.php');

if(!$User->hasRole('System Administrator') && !$User->hasRole('Rex Coordinator')) {
	die('Insufficient permissions to view page.');
}

$projectsClass = new Projects();
$parallelSubsetsT = new ParallelSubsets();
$project = null;
$projects = $projectsClass->fetchActiveAndNotShipped('code ASC');
$filter_component_id = null;
$filter_subset_id = null;
$filter_parallel_type_id = null;

if(!empty($_REQUEST['project_id']) || !empty($_REQUEST['project_code'])) {
	if(!$project && !empty($_REQUEST['project_id']) && is_numeric($_REQUEST['project_id'])) {
		$project = $projectsClass->fetchById($_REQUEST['project_id']);
	}
	if(!$project && !empty($_REQUEST['project_code'])) {
		$project = $projectsClass->fetchByCode($_REQUEST['project_code']);
	}
	if(!$project) {
		die('Unable to load project.');
	}
	$resSL = mysql_query("SELECT sheet_column_map_assoc FROM subject_lists
                            WHERE
                                project_id={$project->id}
                                AND completed_upload=1
                            ORDER BY id DESC
                            LIMIT 1");
	if($rowSL = mysql_fetch_assoc($resSL)) {
		$sheetColumnMap = json_decode($rowSL['sheet_column_map_assoc'], true);
	} else {
		die('No SL upload could be found for this project.');
	}
}

if(!empty($_REQUEST['filter_component_id'])) {
	$filter_component_id = $_REQUEST['filter_component_id'];
}
if(!empty($_REQUEST['filter_subset_id'])) {
	$filter_subset_id = $_REQUEST['filter_subset_id'];
}
if(!empty($_REQUEST['filter_parallel_type_id'])) {
	$filter_parallel_type_id = $_REQUEST['filter_parallel_type_id'];
}
$components_on_page = array();
$subsets_on_page = array();
$parallel_types_on_page = array();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Parallels SL Quantity Setter</title>
		<script src="../script/jquery-1.9.1.min.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
		<style type="text/css">
			#content { width: 96.5%; padding-right: 14px; }
			select { font-size: 12px; font-family: Arial, Helvetica, sans-serif; }
			#page_menu { margin-top: 10px; margin-bottom: 10px; }
			#page_menu select, #page_menu input { margin-right: 10px; }
			#prestyle_wrap { display: none; }
			.menu-control { display: inline; }
		</style>
	</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
	<div id="content">
		<div id="main_content" class="fullwidth">
			<h5>Parallels SL Quantity Setter</h5>
			<div id="page_menu">
				<div class="menu-control">
					<b>Project:</b>
					<select id="project_select">
						<option value=""></option>
						<?php
						foreach($projects as $project_) {
							if($project_->id == $project->id) $sel = 'selected="selected"';
							else $sel = '';
							echo "<option {$sel} value='{$project_->code}'>{$project_->code}</option>";
						}
						?>
					</select>
				</div>
			</div>
			<?php if($project) { ?>
				<table id="main_table">
					<thead>
					<tr>
						<th>Component</th>
						<th>Subset</th>
						<th>Parallel Type</th>
						<th>SL Col</th>
						<th>Set Cards Required</th>
					</tr>
					</thead>
					<tbody>
					<?php
					foreach($project->getComponents() as $component) {
						if(!isset($sheetColumnMap[$component->name])) {
							continue;
						}
						$quantityMap = array();
						foreach($sheetColumnMap[$component->name] as $CFCol => $SLCol) {
							if(strpos($CFCol, 'Quantity ') === 0 && !empty($SLCol)) {
								$quantityMap[$SLCol] = $CFCol;
							}
						}
						if(!count($quantityMap)) {
							continue;
						}
						foreach($component->getSubsets() as $subset) {
							foreach($parallelSubsetsT->fetchBySubsetId($subset->id) as $parallelSubset) {
								$parallelType = $parallelSubset->fetchParallelType();

								echo '<tr class="setter-row" data-component_id="'.$component->id.'" data-subset_id="'.$subset->id.'" data-parallel_type_id="'.$parallelType->id.'">';

								echo '<td>'.$component->name.'</td>';
								echo '<td>'.$subset->name.'</td>';
								echo '<td>'.$parallelType->name.'</td>';

								echo '<td>';
								echo '<select class="quantity_mapped">';
								echo '<option value=""></option>';
								foreach($quantityMap as $SLCol => $CFCol) {
									echo '<option value="'.$CFCol.'">'.$SLCol.' ('.$CFCol.')</option>';
								}
								echo '</select>';
								echo '</td>';

								echo '<td>';
								echo '<button data-subset_id="'.$subset->id.'" data-parallel_type_id="'.$parallelType->id.'" class="set_quantity">Set</button>';
								echo '</td>';

								echo '</tr>';

								$components_on_page[$component->id] = $component;
								$subsets_on_page[$subset->id] = $subset;
								$parallel_types_on_page[$parallelType->id] = $parallelType;
							}
						}
					}

					usort($components_on_page, function($a, $b)
					{
						return strcmp($a->name, $b->name);
					});

					usort($subsets_on_page, function($a, $b)
					{
						return strcmp($a->name, $b->name);
					});

					usort($parallel_types_on_page, function($a, $b)
					{
						return strcmp($a->name, $b->name);
					});
					?>
					</tbody>
				</table>
				<div id="prestyle_wrap">
					<div class="menu-control" id="filter_component_wrap">
						<b>Component:</b>
						<select id="filter_component">
							<option value=""></option>
							<?php
							foreach($components_on_page as $component_on_page) {
								$sel = ($filter_component_id == $component_on_page->id) ? 'selected="selected"' : '';
								echo "<option {$sel} value='{$component_on_page->id}'>{$component_on_page->name}</option>";
							}
							?>
						</select>
					</div>
					<div class="menu-control" id="filter_subset_wrap">
						<b>Subset:</b>
						<select id="filter_subset">
							<option value=""></option>
							<?php
							foreach($subsets_on_page as $subset_on_page) {
								$sel = ($filter_subset_id == $subset_on_page->id) ? 'selected="selected"' : '';
								echo "<option {$sel} value='{$subset_on_page->id}'>{$subset_on_page->name}</option>";
							}
							?>
						</select>
					</div>
					<div class="menu-control" id="filter_parallel_type_wrap">
						<b>Parallel Type:</b>
						<select id="filter_parallel_type">
							<option value=""></option>
							<?php
							foreach($parallel_types_on_page as $parallel_type_on_page) {
								$sel = ($filter_parallel_type_id == $parallel_type_on_page->id) ? 'selected="selected"' : '';
								echo "<option {$sel} value='{$parallel_type_on_page->id}'>{$parallel_type_on_page->name}</option>";
							}
							?>
						</select>
					</div>
				</div>
			<?php } ?>
		</div>
	</div>
	<script type="text/javascript">
		$('#project_select').change(function() {
			var $that = $(this);
			var project_code = $that.val();
			if(!project_code) return;
			window.location = "ParallelsSLQuantitySetter.php?project_code="+project_code;
		});

		$('button.set_quantity').click(function(e) {
			e.preventDefault();
			var $button = $(this);
			$button.prop('disabled', true);
			$button.text('Working...');

			var card_subject_col = '';
			var col_mapped = $button.closest('tr').find('.quantity_mapped').val();
			if(!col_mapped) {
				alert('Select a SL mapping.');
				$button.prop('disabled', false);
				$button.text('Set');
				return;
			}

			var index_matches = col_mapped.match(/\d+$/);
			if (index_matches) {
				card_subject_col = 'quantity_'+index_matches[0];
			}

			if(!card_subject_col) {
				alert('Unable to use SL mapping');
				return;
			}

			var data = {
				subset_id: $button.data('subset_id'),
				parallel_type_id: $button.data('parallel_type_id'),
				card_subject_col: card_subject_col
			};

			$.post(
				'ParallelsSLQuantitySetterHelper.php',
				data,
				function(res) {
					if(res.hasOwnProperty('errors') && res.errors.length > 0) {
						alert(res.errors.join('\n'));
						$button.replaceWith('<span>Error</span>');
					} else {
						$button.replaceWith('<span>Complete</span>');
					}
				},
				'json'
			);

			return false;
		});

		function filter_setter_rows(component_id, subset_id, parallel_type_id) {
			var rows = $('tr.setter-row');
			rows.show();
			rows.each(function() {
				var $that_row = $(this);
				var row_component_id = $that_row.data('component_id');
				var row_subset_id = $that_row.data('subset_id');
				var row_parallel_type_id = $that_row.data('parallel_type_id');

				var hide = false;

				if(component_id && component_id != row_component_id) {
					hide = true;
				}

				if(subset_id && subset_id != row_subset_id) {
					hide = true;
				}

				if(parallel_type_id && parallel_type_id != row_parallel_type_id) {
					hide = true;
				}

				if(hide) {
					$that_row.hide();
				}
			});
		}

		function filter_change() {
			filter_setter_rows(
				$('#filter_component').val(),
				$('#filter_subset').val(),
				$('#filter_parallel_type').val()
			);
		}

		$(document).ready(function() {
			var filter_component_id = <?php echo json_encode($filter_component_id); ?>;
			var filter_subset_id = <?php echo json_encode($filter_subset_id); ?>;
			var filter_parallel_type_id = <?php echo json_encode($filter_parallel_type_id); ?>;

			var page_menu = $('#page_menu');
			var filter_component_wrap = $('#filter_component_wrap');
			var filter_subset_wrap = $('#filter_subset_wrap');
			var filter_parallel_type_wrap = $('#filter_parallel_type_wrap');
			filter_component_wrap.remove().appendTo(page_menu);
			filter_subset_wrap.remove().appendTo(page_menu);
			filter_parallel_type_wrap.remove().appendTo(page_menu);

			$('#filter_component').change(filter_change);
			$('#filter_subset').change(filter_change);
			$('#filter_parallel_type').change(filter_change);

			filter_setter_rows(filter_component_id, filter_subset_id, filter_parallel_type_id);
		});
	</script>
<?php include('../includes/footer.php'); ?>