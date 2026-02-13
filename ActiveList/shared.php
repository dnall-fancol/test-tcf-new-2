<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.AGGridStates.php');

/**
 * @var ALInterfaceDefault $ALInterface
 */

$projectsT = new Projects();
$statesT = new AGGridStates();
$project = null;
$state = null;

if (!empty($_GET['projectCode'])) {
    $projectCode = trim($_GET['projectCode']);

    if ($projectCode) {
        $project = $projectsT->fetchByCode($projectCode);
    }
}

if (!empty($_GET['viewId'])) {
    $stateId = (int)$_GET['viewId'];

    if ($stateId) {
        $state = $statesT->fetchByIdAndInterface($stateId, $ALInterface->uniqueName());
    }
}

$projectsSelectList = $ALInterface->projectList($projectsT);

$gridStates = $statesT->fetchGridStatesForList(
    $User->id,
    $ALInterface->uniqueName()
);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title><?php echo $ALInterface->title(); ?></title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-grid.css"/>

        <link rel="stylesheet"
              href="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_styles_ag-theme-alpine.css"/>

        <link rel="stylesheet" href="css/page.css?v=5">
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="top-row">
                <h5><?php echo $ALInterface->title(); ?></h5>

                <div>
                    <select id="project_select">
                        <option value="">Project</option>

                        <?php foreach ($projectsSelectList as $projectSelectList) {
                            $PSLSel = ($project && $projectSelectList->id === $project->id) ? 'selected' : '';
                            echo "<option {$PSLSel} value='{$projectSelectList->code}'>{$projectSelectList->code}</option>";
                        } ?>
                    </select>
                </div>

                <div id="defaultViewWrap">
                    <button id="showViews">Show Views</button>
                    <button id="hideViews">Hide Views</button>
                </div>

                <div id="defaultMenuRight">
                    <button id="resetView">Reset View</button>
                </div>
            </div>

            <div class="clearfix"></div>

            <div id="activeListGridStateManagement">
                <div id="saveStateWrap">
                    <label class="view-label"
                           for="saveStateViewName">
                        Create new view
                    </label>

                    <input type="text"
                           id="saveStateViewName"
                           placeholder="New view name"
                           maxlength="25">

                    <button id="saveState">
                        Create View
                    </button>
                </div>

                <div id="myViewsWrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Load View</th>
                            <th>View Name</th>
                            <th>Created By</th>
                            <th>Delete</th>
                            <th>Sharing</th>
                        </tr>
                        </thead>
                        <tbody id="myViewsTbody">
                        <?php foreach ($gridStates as $gridState) { ?>
                            <tr>
                                <td>
                                    <button class="load-view"
                                            data-state-id="<?php echo $gridState->id; ?>">
                                        Load View
                                    </button>
                                </td>

                                <td>
                                    <?php echo $gridState->name; ?>
                                </td>

                                <td><?php echo $gridState->username(); ?></td>

                                <td>
                                    <?php if ($User->id === $gridState->user_id) { ?>
                                        <button class="delete-view"
                                                data-state-id="<?php echo $gridState->id; ?>">
                                            Delete View
                                        </button>
                                    <?php } ?>
                                </td>

                                <td>
                                    <?php if ($User->id === $gridState->user_id) { ?>
                                        <?php if ($gridState->shared) { ?>
                                            <button class="unshare-view"
                                                    data-state-id="<?php echo $gridState->id; ?>">
                                                Stop Sharing View
                                            </button>
                                        <?php } else { ?>
                                            <button class="share-view"
                                                    data-state-id="<?php echo $gridState->id; ?>">
                                                Share View
                                            </button>
                                        <?php } ?>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="activeListGrid" class="ag-theme-alpine"></div>

            <div id="activeListGlossary">
                <table class="table table-bordered table-condensed table-striped table-hover">
                    <tbody>
                    <tr>
                        <th>IR Status</th>
                        <td>
                            Matches the Image Status column on the Rex Image Report.
                            <br/>
                            Unassigned, Assigned, Confirmed, Received, Retouched, PIP'd, Staged, Rejected, N/A
                        </td>
                    </tr>
                    <tr>
                        <th>Cropster Status</th>
                        <td>
                            Matches the Cropster Status column on the Rex Image Report.
                            <br/>
                            Hidden, Cropping Data Received, PU Pip'd - Cropping Not Req, DNC - Cropping Not Req, PU Card - Cropping Not Req,
                            Cropping Req - No Frame, Cropping Req - Cropster Ready, Cropping Req - Not Ready
                        </td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            Matches the Status column on the Dashboard.
                            <br/>
                            Approved, Pending Revised Composition, Pending Review, Pending Content, Pending Composition
                        </td>
                    </tr>
                    <tr>
                        <th>Image Status</th>
                        <td>
                            Matches the Img column on the Dashboard.
                            <br/>
                            Received, Not Received, Some Received, Not Required
                        </td>
                    </tr>
                    <tr>
                        <th>Images Missing</th>
                        <td>
                            Number of images missing on the CPS
                            <br/>
                            images expected - pickups - images received
                        </td>
                    </tr>
                    <tr>
                        <th>Images</th>
                        <td>Number of images on the CPS.</td>
                    </tr>
                    <tr>
                        <th>Pickups</th>
                        <td>Number of pickup images on the CPS. Takes into account both TPIA and SL pickups.</td>
                    </tr>
                    <tr>
                        <th>Images Received</th>
                        <td>
                            Number of images received on the CPS.
                            Takes into account pickup images.
                            Pickup cards will not count on any of these image # columns. They will not be expected etc.
                        </td>
                    </tr>
                    <tr>
                        <th>Last Retouch</th>
                        <td>
                            Matches the Last Retouch Date column on the Rex Image Report.
                        </td>
                    </tr>
                    <tr>
                        <th>Last Image Received</th>
                        <td>
                            TPIA/Cumulus adds a received date to the image CF.
                            This is the last time an image was received for the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>Sched R1 Est</th>
                        <td>
                            The R1 Proofs prepress schedule estimate for the proof group related to the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>Sched F2P Est</th>
                        <td>
                            The Files to Printer prepress schedule estimate for the proof group related to the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>Group R1 Published</th>
                        <td>
                            The date that round 1 was published for the proof group related to the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>CPS R1 Published</th>
                        <td>
                            The date that round 1 was published for the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>Latest PS Published</th>
                        <td>
                            The date the last proof set was published on for the CPS.
                        </td>
                    </tr>
                    <tr>
                        <th>Latest PS Name</th>
                        <td>
                            The name of the last proof set this CPS was shown on.
                        </td>
                    </tr>
                    <tr>
                        <th>DR Text/Status/Vitals</th>
                        <td>
                            Identifies if Data Repository uploads exist for the Card and variable type.
                            <br/>
                            Missing, Received
                        </td>
                    </tr>
                    <tr>
                        <th>PU Var</th>
                        <td>
                            Identifies if the Subject List has the CPS flagged as a PU Var or PU Card.
                        </td>
                    </tr>
                    <tr>
                        <th>Pickup Img Conflict</th>
                        <td>
                            Identifies a conflict between the Source Image Name and the pickup image name supplied on the latest Subject List.
                            The Source Image Name is either the source name that Cumulus returns as the pickup OR if Cumulus does not return a name,
                            then it is the current assigned pickup image on the Card Factory Card Image record.

                            <ul>
                                <li>If the Source Image Name does not match the latest SL upload, then a conflict exists.</li>
                                <li>EXCEPT: If the latest SL has no Pickup Image entered.</li>
                                <li>EXCEPT: If the latest SL has * identifiers and the Source Image Name matches the latest SL Pickup Image minus the * identifiers and Cumulus has not manually edited the OSLE.</li>
                            </ul>

                            This behavior with * identifiers most likely requires more user input on how it should work.
                        </td>
                    </tr>
                    <tr>
                        <th>Pickup Img TPIA</th>
                        <td>
                            The pickup image name in TPIA.
                        </td>
                    </tr>
                    <tr>
                        <th>Pickup Img SL</th>
                        <td>
                            The pickup image name on the SL/OSLE.
                        </td>
                    </tr>
                    <tr>
                        <th>Approved/Rejected/Never Proofed/Published</th>
                        <td>
                            These are hidden by default.
                            When grouping by board or subset these columns allow you to view
                            totals of proof statuses. Used on the Active List Summary view to
                            show the number of card panel sides Approved etc.
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js" type="text/javascript"></script>
    <script src="../script/ag-grid/http_unpkg.com_ag-grid-enterprise_dist_ag-grid-enterprise.noStyle.js"
            type="text/javascript"></script>
    <script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
    <script type="text/javascript" src="js/page.js?v52=52"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            let defaultState = null

            <?php if ($state) { ?>
            defaultState = <?php echo $state->state; ?>;
            <?php } ?>

            initPage(
                '<?php echo $ALInterface->uniqueName(); ?>',
                '<?php echo $ALInterface->fetchUrl(); ?>',
                <?php echo $User->id; ?>,
                defaultState,
                <?php echo json_encode($ALInterface->showBoardColumn()); ?>
            )
        })
    </script>
<?php include('../includes/footer.php'); ?>