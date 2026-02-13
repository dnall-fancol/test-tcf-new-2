<?php
set_time_limit(0);
date_default_timezone_set('America/New_York');
set_include_path(get_include_path() . PATH_SEPARATOR . '../Excel_V2/phpexcel/Classes_new/');

require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php';
require_once 'class.Projects.php';
require_once('class.ParallelCards.php');
require_once('class.ParallelTypes.php');
require_once('class.ParallelSubsets.php');
require_once('class.ParallelCardInspectionRejectionReasons.php');
require_once('class.ParallelFileImports.php');

class ParallelsInspectionParser
{
    private $filePath;
    private $parsed = false;
    private $imported = false;
    private $errors = array();
    private $data = array();
    private $columnHeaders = array();
    private $columnHeadersNotInFile = array();
    private $user;

    public static $columns = array(
        'project_code' => array('verify_presence' => true),
        'card_num_prefix' => array(),
        'card_num' => array('verify_presence' => true),
        'parallel' => array('verify_presence' => true),
        'num_inspected' => array('verify_presence' => true),
        'num_rejected' => array('verify_presence' => true),
        'note' => array(),
        'serial_num' => array()
    );

    public function __construct($filePath, $user)
    {
        $this->filePath = $filePath;
        $this->user = $user;

        if(!file_exists($this->filePath))
        {
            throw new Exception('File not found');
        }

        $parallelFileImportsT = new ParallelFileImports();
        if($parallelFileImportsT->fetchByFilePath($this->filePath))
        {
            throw new Exception('File uploaded already');
        }

        $this->parse();
    }

    public function parse()
    {
        $objPHPExcel = PHPExcel_IOFactory::load($this->filePath);
        $objPHPExcel->setActiveSheetIndex(0);
        $tmp = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);
        $this->columnHeaders = array_shift($tmp);
        $this->verifyColumnHeaders();
        if(count($tmp) < 1) $this->errors[] = 'No rows could be found';
        $parallelTypesT = new ParallelTypes();
        $parallelSubsetsT = new ParallelSubsets();
        $parallelCardsT = new ParallelCards();
        $parallelRRT = new ParallelCardInspectionRejectionReasons();
        $tbd = $parallelRRT->fetchByName('TBD');
        if(!$tbd) throw new Exception('TBD reason could not be found');
        $serialNumStatuses = array();
        $serialNumColKey = array_search('serial_num', $this->columnHeaders);
        if($serialNumColKey === false) die('Excel doc must have a serial_num column');
        usort($tmp, function($a, $b) use($serialNumColKey) {
            $serial_num_a = intval($a[$serialNumColKey]);
            $serial_num_b = intval($b[$serialNumColKey]);
            if($serial_num_a === 0) $serial_num_a = 99999999;
            if($serial_num_b === 0) $serial_num_b = 99999999;

            return $serial_num_a - $serial_num_b;
        });
        foreach($tmp as $rowKey => $tmpRow) {
            $data = array_combine($this->columnHeaders, $tmpRow);

            foreach($this->columnHeadersNotInFile as $columnHeaderNotInFile) {
                $data[$columnHeaderNotInFile] = '';
            }

            $trueRow = $data['project_code'].'-'.$data['card_num_prefix'].$data['card_num'];

            $projectCodeTrim = trim($data['project_code']);
            if(empty($projectCodeTrim)) continue; // if the project_code is empty just ignore the entire row

            foreach($data as $k => &$v)
            {
                if($v === null)
                {
                    $v = '';
                }
                else
                {
                    $v = trim($v);
                }

                if(isset(self::$columns[$k]['verify_presence']) && self::$columns[$k]['verify_presence'])
                {
                    if($v === '')
                    {
                        $this->errors[] = 'No '.$k.' provided on line: '.$trueRow;
                    }
                }
            }

            $data['card_number'] = $data['card_num_prefix'].$data['card_num'];

            $resCard = mysql_query("SELECT ca.id card_id, cs.plate_number, ca.subset_id
                FROM cards ca
                INNER JOIN subsets su ON ca.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                INNER JOIN card_panels cp ON ca.id = cp.card_id
                INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                WHERE
                    pr.code = '{$data['project_code']}'
                    AND cs.card_number = '{$data['card_number']}'");
            $numCardResults = mysql_num_rows($resCard);
            if($numCardResults === 0)
            {
                $this->errors[] = 'No cards found for project / card num on line '.$trueRow.': '.$data['project_code'].' '.$data['card_number'];
            }
            else if($numCardResults > 1)
            {
                $this->errors[] = 'Multiple cards found on line '.$trueRow.' for: '.$data['project_code'].' '.$data['card_number'];
            }
            $rowCard = mysql_fetch_assoc($resCard);
            $cardId = $rowCard['card_id'];
            $plateNumber = $rowCard['plate_number'];
            $subsetId = $rowCard['subset_id'];

            $data['num_inspected'] = intval($data['num_inspected']);
            if($data['num_inspected'] < 1)
            {
                $this->errors[] = 'Num inspection should be a least 1 on line '.$trueRow;
            }
            $data['num_rejected'] = intval($data['num_rejected']);
            $data['num_approved'] = $data['num_inspected'] - $data['num_rejected'];
            $data['serial_num'] = intval($data['serial_num']);
            if($data['serial_num'] === 0) $data['serial_num'] = '';
            $data['note'] = trim($data['note']);
            if(empty($data['note']) && $data['num_rejected'] > 0)
            {
                $this->errors[] = 'A note must be provided for rejected rows on line '.$trueRow;
            }
            else if(!empty($data['note']) && $data['num_rejected'] === 0)
            {
                $this->errors[] = 'Note should be blank since num rejected is 0 on line '.$trueRow;
            }

            if($data['num_rejected'] > $data['num_inspected'])
            {
                $this->errors[] = 'Num rejected cannot be larger than num inspected on line '.$trueRow;
            }

            if(!empty($data['serial_num']) && $data['num_inspected'] !== 1)
            {
                $this->errors[] = 'When providing a serial num the num inspected should be 1 on line '.$trueRow;
            }

            $data['_parallel_type'] = $parallelTypesT->fetchByName($data['parallel']);
            if(!$data['_parallel_type'])
            {
                $this->errors[] = 'Parallel type not found on line '.$trueRow.': '.$data['parallel'];
            }

            if(!$this->hasErrors())
            {
                $data['_parallel_subset'] = $parallelSubsetsT->fetchBySubsetIdAndParallelTypeId($subsetId, $data['_parallel_type']->id);
                if(!$data['_parallel_subset'])
                {
                    $this->errors[] = 'Parallel subset not found on line '.$trueRow;
                }
                else
                {
                    $data['_parallel_card'] = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber($data['_parallel_subset']->id, $cardId, $plateNumber);
                    $data['_parallel_card']->fetchCard();
                    $data['_parallel_card']->getNumRequired($data['_parallel_subset']);
                    if(!$data['_parallel_card'])
                    {
                        $this->errors[] = 'Parallel card not found on line '.$trueRow;
                    }
                    else
                    {
                        if(!empty($data['serial_num']))
                        {
                            if($data['serial_num'] > $data['_parallel_card']->num_required)
                            {
                                $this->errors[] = 'Serial num cannot be larger than the num required on line '.$trueRow;
                            }
                        }
                    }
                }
            }

            if(!$this->hasErrors())
            {
                if(!isset($serialNumStatuses[$data['_parallel_card']->id]))
                {
                    $allSerialNumStatuses = $data['_parallel_card']->getSerialNumberStatuses();
                    foreach($allSerialNumStatuses as $serialNumStatus)
                    {
                        $serialNumStatuses[$data['_parallel_card']->id][$serialNumStatus['status']][$serialNumStatus['parallel_card_number']] = $serialNumStatus;
                    }
                }

                $data['inspections'] = array();

                if(!empty($data['serial_num']))
                {
                    $data['inspections'][0]['rejection_reasons_notes'] = array();
                    $data['inspections'][0]['parallel_card_id'] = $data['_parallel_card']->id;
                    $data['inspections'][0]['inspected_by_group_id'] = 1;
                    $data['inspections'][0]['num_approved'] = $data['num_approved'];
                    $data['inspections'][0]['user_id'] = $this->user->id;
                    $data['inspections'][0]['parallel_card_number'] = $data['serial_num'];
                    $data['inspections'][0]['note'] = 'From excel';

                    if($data['num_rejected'] > 0)
                    {
                        $data['inspections'][0]['rejection_reasons_notes'][] = array(
                            'reason_id' => $tbd->id,
                            'user_id' => $this->user->id,
                            'note' => $data['note']
                        );


                    }

                    foreach(array('Approved', 'Rejected', 'Missing') as $status__)
                    {
                        if(isset($serialNumStatuses[$data['_parallel_card']->id][$status__])
                            && isset($serialNumStatuses[$data['_parallel_card']->id][$status__][$data['serial_num']]))
                        {
                            $serialNumStatuses[$data['_parallel_card']->id][$status__][$data['serial_num']]['used'] = true;
                            break;
                        }
                    }
                }
                else
                {
                    $serialNumbersToApprove = array();
                    $serialNumbersToReject = array();

                    if($data['num_approved'] > 0)
                    {
                        for($i=1;$i<=$data['num_approved'];$i++)
                        {
                            $serialNumToUseFound = null;

                            if(isset($serialNumStatuses[$data['_parallel_card']->id]['Rejected']))
                            {
                                foreach($serialNumStatuses[$data['_parallel_card']->id]['Rejected'] as $serialNumKey => $serialsNums_)
                                {
                                    if(isset($serialNumStatuses[$data['_parallel_card']->id]['Rejected'][$serialNumKey]['used'])) continue;
                                    $serialNumToUseFound = $serialsNums_['parallel_card_number'];
                                    $serialNumStatuses[$data['_parallel_card']->id]['Rejected'][$serialNumKey]['used'] = true;
                                    break;
                                }
                            }

                            if(!$serialNumToUseFound)
                            {
                                if(isset($serialNumStatuses[$data['_parallel_card']->id]['Missing']))
                                {
                                    foreach($serialNumStatuses[$data['_parallel_card']->id]['Missing'] as $serialNumKey => $serialsNums_)
                                    {
                                        if(isset($serialNumStatuses[$data['_parallel_card']->id]['Missing'][$serialNumKey]['used'])) continue;
                                        $serialNumToUseFound = $serialsNums_['parallel_card_number'];
                                        $serialNumStatuses[$data['_parallel_card']->id]['Missing'][$serialNumKey]['used'] = true;
                                        break;
                                    }
                                }
                            }

                            if($serialNumToUseFound)
                            {
                                $serialNumbersToApprove[] = $serialNumToUseFound;
                            }
                        }
                    }

                    if($data['num_rejected'] > 0)
                    {
                        for($i=1;$i<=$data['num_rejected'];$i++)
                        {
                            $serialNumToUseFound = null;

                            if(isset($serialNumStatuses[$data['_parallel_card']->id]['Missing']))
                            {
                                foreach($serialNumStatuses[$data['_parallel_card']->id]['Missing'] as $serialNumKey => $serialsNums_)
                                {
                                    if(isset($serialNumStatuses[$data['_parallel_card']->id]['Missing'][$serialNumKey]['used'])) continue;
                                    $serialNumToUseFound = $serialsNums_['parallel_card_number'];
                                    $serialNumStatuses[$data['_parallel_card']->id]['Missing'][$serialNumKey]['used'] = true;
                                    break;
                                }
                            }

                            if(!$serialNumToUseFound)
                            {
                                if(isset($serialNumStatuses[$data['_parallel_card']->id]['Rejected']))
                                {
                                    foreach($serialNumStatuses[$data['_parallel_card']->id]['Rejected'] as $serialNumKey => $serialsNums_)
                                    {
                                        if(isset($serialNumStatuses[$data['_parallel_card']->id]['Rejected'][$serialNumKey]['used'])) continue;
                                        $serialNumToUseFound = $serialsNums_['parallel_card_number'];
                                        $serialNumStatuses[$data['_parallel_card']->id]['Rejected'][$serialNumKey]['used'] = true;
                                        break;
                                    }
                                }

                                if(!$serialNumToUseFound)
                                {
                                    if(isset($serialNumStatuses[$data['_parallel_card']->id]['Approved']))
                                    {
                                        foreach($serialNumStatuses[$data['_parallel_card']->id]['Approved'] as $serialNumKey => $serialsNums_)
                                        {
                                            if(isset($serialNumStatuses[$data['_parallel_card']->id]['Approved'][$serialNumKey]['used'])) continue;
                                            $serialNumToUseFound = $serialsNums_['parallel_card_number'];
                                            $serialNumStatuses[$data['_parallel_card']->id]['Approved'][$serialNumKey]['used'] = true;
                                            break;
                                        }
                                    }
                                }
                            }

                            if($serialNumToUseFound)
                            {
                                $serialNumbersToReject[] = $serialNumToUseFound;
                            }
                        }
                    }

                    $numSerialsToApprove = count($serialNumbersToApprove);
                    $numSerialsToReject = count($serialNumbersToReject);

                    if($data['num_approved'] != $numSerialsToApprove)
                    {
                        $this->errors[] = 'Not enough ('.$data['num_approved'].') serial numbers ('.$numSerialsToApprove.') found to approve on line '.$trueRow;
                    }

                    if($data['num_rejected'] != $numSerialsToReject)
                    {
                        $this->errors[] = 'Not enough serial numbers found to reject on line '.$trueRow;
                    }

                    $inspKey = 0;

                    foreach($serialNumbersToApprove as $serialNum)
                    {
                        $data['inspections'][$inspKey]['rejection_reasons_notes'] = array();
                        $data['inspections'][$inspKey]['parallel_card_id'] = $data['_parallel_card']->id;
                        $data['inspections'][$inspKey]['inspected_by_group_id'] = 1;
                        $data['inspections'][$inspKey]['num_approved'] = 1;
                        $data['inspections'][$inspKey]['user_id'] = $this->user->id;
                        $data['inspections'][$inspKey]['parallel_card_number'] = $serialNum;
                        $data['inspections'][$inspKey]['note'] = 'From excel';

                        $inspKey++;
                    }

                    foreach($serialNumbersToReject as $serialNum)
                    {
                        $data['inspections'][$inspKey]['rejection_reasons_notes'] = array();
                        $data['inspections'][$inspKey]['parallel_card_id'] = $data['_parallel_card']->id;
                        $data['inspections'][$inspKey]['inspected_by_group_id'] = 1;
                        $data['inspections'][$inspKey]['num_approved'] = 0;
                        $data['inspections'][$inspKey]['user_id'] = $this->user->id;
                        $data['inspections'][$inspKey]['parallel_card_number'] = $serialNum;
                        $data['inspections'][$inspKey]['note'] = 'From excel';

                        $data['inspections'][$inspKey]['rejection_reasons_notes'][] = array(
                            'reason_id' => $tbd->id,
                            'user_id' => $this->user->id,
                            'note' => $data['note']
                        );

                        $inspKey++;
                    }
                }
            }

            $this->data[] = $data;
        }

        foreach($this->columnHeadersNotInFile as $columnHeaderNotInFile) {
            $this->columnHeaders[] = $columnHeaderNotInFile;
        }

        $this->parsed = true;
    }

    public function import()
    {
        if(!$this->parsed || $this->hasErrors()) throw new Exception("File not parsed");
        if($this->imported) throw new Exception('Already imported');

        $inspectionsT = new ParallelCardInspections();
        $inspectionTNT = new ParallelCardInspectionRejectionReasonNotes();

        foreach($this->data as $data)
        {
            foreach($data['inspections'] as $inspection)
            {
                $reasonNotes = $inspection['rejection_reasons_notes'];
                unset($inspection['rejection_reasons_notes']);
                $inspection_id = $inspectionsT->insert($inspection);
                foreach($reasonNotes as $reason)
                {
                    $reason['inspection_id'] = $inspection_id;
                    $inspectionTNT->insert($reason);
                }
            }
        }

        $this->imported = true;
        $fileImportsT = new ParallelFileImports();
        $fileImportsT->insert(array(
            'user_id' => $this->user->id,
            'file_path' => $this->filePath
        ));
    }

    public function getData()
    {
        return $this->data;
    }

    public function hasErrors()
    {
        return (count($this->errors) > 0) ? true : false;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getFilePath()
    {
        return $this->filePath;
    }

    private function getRequiredColumnHeaders()
    {
        $req = array();
        foreach(self::$columns as $columnName => $columnInfo) {
            $req[] = $columnName;
        }
        return $req;
    }

    private function verifyColumnHeaders()
    {
        $diff = array_diff($this->getRequiredColumnHeaders(), $this->columnHeaders);
        if(count($diff)) {
            $this->errors[] = 'The following columns were not found in the document: '.implode(', ', $diff);
        }
        $this->columnHeadersNotInFile = array_diff(array_keys(self::$columns), $this->columnHeaders);
    }
}
