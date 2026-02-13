<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

class DataSetTxtTool
{
    /**
     * @var Project
     */
    protected $project;

    protected $dataSets;

    /**
     * DataSetTxtTool constructor.
     * @param Project $project
     */
    public function __construct(Project $project)
    {
        $this->project = $project;
    }

    public function generate()
    {
        $this->getSubsetsForProject();
    }

    public function getDataSets()
    {
        return $this->dataSets;
    }

    protected function createNewDataSet(Subset $subset)
    {
        $url = URL_APPLICATION_BASE."api/createCompositionDataSet.php?projectId={$this->project->id}&subsetIds={$subset->id}&excludeApprovedFront=0&excludeApprovedBack=0&setProductionLockFront=0&setProductionLockBack=0&setAltLockFront=0&setAltLockBack=0";
        $dataSetId = null;

        try {
            $res = $this->quickPostCIP($url);

            if(!empty($res)) {
                $xml = new SimpleXMLElement(utf8_encode($res), LIBXML_NOERROR | LIBXML_NOWARNING);

                if($xml->error == 0) {
                    $dataSetId = intval($xml->compositionDataSet["id"]);
                }
            }
        } catch(Exception $e) {
            error_log($e->getMessage());
            error_log($e->getTraceAsString());
        }

        return $dataSetId;
    }

    protected function quickPostCIP($url, $fields = array())
    {
        set_time_limit(600);
        $ch = curl_init();
        if ($ch === false) throw new Exception(curl_error($ch));
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 10000000);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_URL, $url);
        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            throw new Exception(curl_error($ch));
        } else {
            curl_close($ch);
        }

        return $result;
    }

    protected function getSubsetsForProject()
    {
        $this->dataSets = array();

        $projectSubsets = $this->project->getSubsets('subsets.name');

        foreach($projectSubsets as $projectSubset) {
            $hasAPanel = false;

            foreach($projectSubset->getPanels() as $panel) {
                if($panel->panel_code === 'A') {
                    $hasAPanel = true;
                    break;
                }
            }

            if($hasAPanel) {
                $subsetDataSet = $this->getDataSetForSubset($projectSubset);

                if($subsetDataSet) {
                    $this->dataSets[] = $subsetDataSet;
                }
            }
        }
    }

    protected function getDataSetForSubset(Subset $subset)
    {
        $dataSetId = $this->createNewDataSet($subset);
        $dataSet = null;

        if($dataSetId) {
            $q = "SELECT cdr.*
              FROM composition_data_records cdr
              WHERE
                  cdr.Data_Set_ID = {$dataSetId}
              ORDER BY Topps_Card_ID ASC";

            $res = mysql_query($q);

            if(mysql_num_rows($res)) {
                $dataSet = array(
                    'data_set_id' => $dataSetId,
                    'subset_name' => $subset->name,
                    'first_card_id' => null,
                    'last_card_id' => null
                );

                while($row = mysql_fetch_assoc($res)) {
                    if($dataSet['first_card_id'] === null && !empty($row['Card_ID'])) {
                        $dataSet['first_card_id'] = $row['Topps_Card_ID'];
                    }

                    $dataSet['last_card_id'] = $row['Topps_Card_ID'];
                }
            }
        }

        return $dataSet;
    }
}

$dataSetTxtTool = null;
$projectCode = null;

if(!empty($_POST['data'])) {
    $projectCode = strtoupper(trim($_GET['projectCode']));

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=datasetTxtTool_'.$projectCode.'_'.uniqid().'.txt');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    echo $_POST['data'];

    exit;
}

if(!empty($_GET['projectCode'])) {
    $projectCode = strtoupper(trim($_GET['projectCode']));
    $projectsT = new Projects();
    $project = $projectsT->fetchByCode($projectCode);

    if(!$project) {
        throw new Exception('Project not found.');
    }

    $dataSetTxtTool = new DataSetTxtTool($project);
    $dataSetTxtTool->generate();
}
?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Dataset TXT Tool</title>
    <script src="http://code.jquery.com/jquery-1.9.1.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Dataset TXT Tool</h5>
            <div>
                <form method="get" action="datasetTxtTool.php">
                    <input type="text" name="projectCode" value="<?php echo $projectCode; ?>" placeholder="Project Code" />

                    <input type="submit" value="Generate" />
                </form>
            </div>
            <?php if($dataSetTxtTool) { ?>
                <div style="margin-top: 20px;">
                    <h6>Results</h6>

                    <div style="margin-top: 20px;">
                        <form action="datasetTxtTool.php?projectCode=<?php echo $projectCode; ?>" method="post">
                            <textarea name="data" rows="30" style="width: 85%;"><?php foreach($dataSetTxtTool->getDataSets() as $set) { ?>-<?php echo $set['subset_name']; ?> :: <?php echo $set['first_card_id'].'-'.$set['last_card_id']; ?> - <?php echo $set['data_set_id'] . "\n\n"; ?><?php } ?></textarea>
                            <br/><br/>
                            <input type="submit" value="Download">
                        </form>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>