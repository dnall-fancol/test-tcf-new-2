<?php

require_once '../libs/phpseclib/Net/SFTP.php';

class ToppsSubjectIdReport
{
    /**
     * @var Project[] $projects
     */
    private $projects;
    private $reportName;
    private $db;
    private $sendToAgiloft;

    public function __construct($projects, $sendToAgiloft)
    {
        $this->db = Zend_Registry::get('dbCardFactory');
        $this->projects = $projects;
        $this->reportName = "CardFactory_" . date('Y-m-d_H-i-s') . "_" . uniqid("", true) . ".csv";
        $this->sendToAgiloft = $sendToAgiloft;
    }

    public function invoke()
    {
        $fp = fopen($this->getReportPath(), 'w');
        $rowNum = 1;

        foreach ($this->projects as $project) {
            $projectRows = $this->loadRows($project);

            foreach ($projectRows as $row) {
                if ($rowNum === 1) {
                    fputcsv($fp, array_keys($row));
                }

                if ($row['Agiloft Subject No'] === '#N/A') {
                    $row['Agiloft Subject No'] = 'NULL';
                }

                fputcsv($fp, $row);
                $rowNum++;
            }
        }

        fclose($fp);

        if ($this->sendToAgiloft && $rowNum > 1) {
            $this->moveToAgiloft();
        }
    }

    private function loadRows(Project $project)
    {
        $q = "select
                    projects.code as 'CF Product Code',
                    projects.name as 'CF Product Name',
                    cards.topps_card_id as 'Card ID',
                    card_subjects.card_number as 'Card No',
                    card_subjects.topps_subject_id as 'Agiloft Subject No',
                    CASE WHEN card_subject_auto_types.name IS NULL THEN '' else card_subject_auto_types.name END as 'Auto Type', 
                    CONCAT(card_subjects.first_name, card_subjects.last_name) as 'Subject Name',
                    card_subjects.first_name as 'Subject First Name',
                    card_subjects.last_name as 'Subject Last Name',
                    card_subjects.team as 'Subject Team',
                    components.name as 'Card Type',
                    subsets.name as 'Subset',
                    card_subjects.alternate as 'Alternate_Yes_No',
                    card_subjects.inactive as 'Inactive_Yes_No',
                    projects.street_date as 'Due Date',
                    sum(card_subjects.total_card_quantity) as 'Total Qty',
                    sum(card_subjects.quantity_base) as 'Base Qty',
                    sum(card_subjects.quantity_parallel_1) as 'Parallel1 Qty',
                    sum(card_subjects.quantity_parallel_2) as 'Parallel2 Qty',
                    sum(card_subjects.quantity_parallel_3) as 'Parallel3 Qty',
                    sum(card_subjects.quantity_parallel_4) as 'Parallel4 Qty',
                    sum(card_subjects.quantity_parallel_5) as 'Parallel5 Qty',
                    sum(card_subjects.quantity_parallel_6) as 'Parallel6 Qty',
                    sum(card_subjects.quantity_parallel_7) as 'Parallel7 Qty',
                    sum(card_subjects.quantity_parallel_8) as 'Parallel8 Qty',
                    sum(card_subjects.quantity_parallel_9) as 'Parallel9 Qty',
                    sum(card_subjects.quantity_parallel_10) as 'Parallel10 Qty',
                    sum(card_subjects.quantity_parallel_11) as 'Parallel11 Qty',
                    sum(card_subjects.quantity_parallel_12) as 'Parallel12 Qty',
                    sum(card_subjects.quantity_parallel_13) as 'Parallel13 Qty',
                    sum(card_subjects.quantity_parallel_14) as 'Parallel14 Qty',
                    sum(card_subjects.quantity_parallel_15) as 'Parallel15 Qty',
                    sum(card_subjects.quantity_parallel_16) as 'Parallel16 Qty',
                    sum(card_subjects.quantity_parallel_17) as 'Parallel17 Qty',
                    sum(card_subjects.quantity_parallel_18) as 'Parallel18 Qty',
                    sum(card_subjects.quantity_parallel_19) as 'Parallel19 Qty',
                    sum(card_subjects.quantity_parallel_20) as 'Parallel20 Qty',
                    sum(card_subjects.quantity_parallel_21) as 'Parallel21 Qty',
                    sum(card_subjects.quantity_parallel_22) as 'Parallel22 Qty',
                    sum(card_subjects.quantity_parallel_23) as 'Parallel23 Qty',
                    sum(card_subjects.quantity_parallel_24) as 'Parallel24 Qty',
                    sum(card_subjects.quantity_parallel_25) as 'Parallel25 Qty',
                    sum(card_subjects.quantity_parallel_26) as 'Parallel26 Qty',
                    sum(card_subjects.quantity_parallel_27) as 'Parallel27 Qty',
                    sum(card_subjects.quantity_parallel_28) as 'Parallel28 Qty',
                    sum(card_subjects.quantity_parallel_29) as 'Parallel29 Qty',
                    sum(card_subjects.quantity_parallel_30) as 'Parallel30 Qty',
                    sum(card_subjects.quantity_parallel_31) as 'Parallel31 Qty',
                    sum(card_subjects.quantity_parallel_32) as 'Parallel32 Qty',
                    sum(card_subjects.quantity_parallel_33) as 'Parallel33 Qty',
                    sum(card_subjects.quantity_parallel_34) as 'Parallel34 Qty',
                    sum(card_subjects.quantity_parallel_35) as 'Parallel35 Qty',
                    sum(card_subjects.quantity_parallel_36) as 'Parallel36 Qty',
                    sum(card_subjects.quantity_parallel_37) as 'Parallel37 Qty',
                    sum(card_subjects.quantity_parallel_38) as 'Parallel38 Qty',
                    sum(card_subjects.quantity_parallel_39) as 'Parallel39 Qty',
                    sum(card_subjects.quantity_parallel_40) as 'Parallel40 Qty',
                    sum(card_subjects.quantity_parallel_41) as 'Parallel41 Qty',
                    sum(card_subjects.quantity_parallel_42) as 'Parallel42 Qty',
                    sum(card_subjects.quantity_parallel_43) as 'Parallel43 Qty',
                    sum(card_subjects.quantity_parallel_44) as 'Parallel44 Qty',
                    sum(card_subjects.quantity_parallel_45) as 'Parallel45 Qty',                    
                    sum(card_subjects.quantity_parallel_46) as 'Parallel46 Qty',
                    sum(card_subjects.quantity_parallel_47) as 'Parallel47 Qty',
                    sum(card_subjects.quantity_parallel_48) as 'Parallel48 Qty',
                    sum(card_subjects.quantity_parallel_49) as 'Parallel49 Qty',
                    sum(card_subjects.quantity_parallel_50) as 'Parallel50 Qty',
                    '' as 'Last Change Reason',
                    '' as 'Last Change Date'
            from card_subjects
            inner join card_panels on card_panels.id = card_subjects.card_panel_id
            inner join cards on cards.id = card_panels.card_id
            inner join subsets on subsets.id = cards.subset_id
            inner join components on components.id = subsets.component_id
            inner join projects on projects.id = components.project_id
            left join card_subject_auto_types on card_subject_auto_types.id = card_subjects.auto_type_id
            where 
                  projects.id = {$project->id}
                  and card_subjects.topps_subject_id != ''
            group by cards.id, card_subjects.topps_subject_id, CONCAT(card_subjects.first_name, card_subjects.last_name), card_subjects.auto_type_id";

        return $this->db->query($q)->fetchAll();
    }

    private function moveToAgiloft()
    {
        $sftp = new Net_SFTP("us-sftp.agiloft.com");

        if (!$sftp->login("topps-sftp", "6My2cUq79jSM7AFK")) {
            throw new Exception('Unable to login to SFTP Agiloft server.');
        }

        $putRes = $sftp->put($this->getAgiloftPath(), $this->getReportPath(), NET_SFTP_LOCAL_FILE);

        if (!$putRes) {
            throw new Exception('Unable to save topps subject id report file to Agiloft.');
        }
    }

    private function getAgiloftPath()
    {
        return AGILOFT_DROP_FOLDER . $this->reportName;
    }

    private function getReportPath()
    {
        return $this->getReportLocation() . $this->reportName;
    }

    private function getReportLocation()
    {
        return PATH_APPLICATION_BASE . "RequestReports\\misc-files\\ToppsSubjectIdReports\\";
    }

    public function getReportHttp()
    {
        return URL_APPLICATION_BASE . "RequestReports/misc-files/ToppsSubjectIdReports/" . $this->reportName;
    }
}
