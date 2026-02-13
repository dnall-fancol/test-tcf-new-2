<?php

require_once('../includes/config.inc.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

$dbConfig = array(
    'host' => $dbCardFactoryParams['host'],
    'database' => $dbCardFactoryParams['dbname'],
    'username' => $dbCardFactoryParams['username'],
    'password' => $dbCardFactoryParams['password'],
    'charset' => 'utf8mb4'
);

$emailConfig = array(
    'to' => 'jravelo@collectfanatics.com',
    'from' => 'noreply@rex3.com',
    'subject' => 'Getty Report - Excel Export'
);

require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel.php';
require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php';
require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php';
require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php';
require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php';
require_once '../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php';


function connectDatabase($config) {
    try {
        $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
}

function parseMetadata($metadataString) {
    if (empty($metadataString)) {
        return array();
    }

    $metadataString = mb_convert_encoding($metadataString, 'UTF-8', 'UTF-8');
    $metadataString = html_entity_decode($metadataString, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $jsonData = json_decode($metadataString, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($jsonData)) {
        return $jsonData;
    }

    $metadata = array();
    $lines = explode("\n", $metadataString);

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;

        $delimiters = array(':');
        $parsed = false;

        foreach ($delimiters as $delimiter) {
            if (strpos($line, $delimiter) !== false) {
                $parts = explode($delimiter, $line, 2);
                if (count($parts) === 2) {
                    $key = trim($parts[0]);
                    $value = trim($parts[1]);

                    //-- Clean up key and value
                    $key = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
                    $value = stripslashes($value);

                    if (!empty($key) && !empty($value)) {
                        $metadata[$key] = $value;
                        $parsed = true;
                        break;
                    }
                }
            }
        }

        //-- If no delimiter found, try to extract key-value from patterns
        if (!$parsed) {
            //-- Pattern: "FileName: value" or "AssetName: value"
            if (preg_match('/^([A-Za-z]+):\s*(.+)$/', $line, $matches)) {
                $key = trim($matches[1]);
                $value = trim($matches[2]);
                if (!empty($key) && !empty($value)) {
                    $metadata[$key] = $value;
                }
            }
        }
    }

    return $metadata;
}

function extractMetadataField($metadataString, $field) {
    $parsedData = parseMetadata($metadataString);
    $metadata = json_decode(json_encode($parsedData), true);

    if (empty($metadata)) {
        return '';
    }

    $fieldMappings = array(
        'title' => array("2#005", "ObjectName", "Title", "2#105", "AssetName"),
        'notes' => array("2#120", "Description"),
        'copyright' => array("2#116", "Copyright"),
        'source' => array("2#115", "Source"),
        'headline' => array("2#105", "Subject", "Headline")
    );

    $jsonIndexList = array("2#005","2#105","2#120","2#116","2#115","2#105");

    if (isset($fieldMappings[$field])) {
        foreach ($fieldMappings[$field] as $possibleKey) {
            
            if (isset($metadata[$possibleKey][0]) && !empty($metadata[$possibleKey][0]) && in_array($possibleKey, $jsonIndexList)) {
                $value = $metadata[$possibleKey][0];

                $value = strip_tags($value);
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $value;
            } elseif (isset($metadata[$possibleKey]) && !empty($metadata[$possibleKey])) {
                $value = $metadata[$possibleKey];

                $value = strip_tags($value);
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $value;
            }
        }
    }

    return isset($metadata[$field]) ? $metadata[$field] : '';
}

function buildQuery($projectCodes) {
    $placeholders = str_repeat('?,', count($projectCodes) - 1) . '?';

    $sql = "
        SELECT 
            card_images.id, 
            card_images.image_name, 
            components.name as component_name,
            subsets.name as subset_name, 
            card_images.pickup_image, 
            assets.name as getty_name, 
            card_subjects.first_name, 
            card_subjects.last_name, 
            card_subjects.team,
            card_subjects.card_title, 
            card_subjects.card_number, 
            asset_metadata.metadata
        FROM card_images
        JOIN card_image_assets ON card_images.id = card_image_assets.card_image_id 
            AND card_image_assets.is_active_assignment = 1 
        JOIN dam_assets ON card_image_assets.dam_asset_id = dam_assets.id
        JOIN assets ON dam_assets.proxy_record_id = assets.id
        LEFT JOIN asset_metadata ON assets.id = asset_metadata.asset_id 
            AND asset_metadata.type = 'search'
        JOIN card_panels ON card_images.card_panel_id = card_panels.id
        JOIN cards ON card_panels.card_id = cards.id
        JOIN subsets ON cards.subset_id = subsets.id
        JOIN components ON subsets.component_id = components.id
        JOIN projects ON components.project_id = projects.id 
            AND projects.code IN ($placeholders)
        LEFT JOIN card_subjects ON card_subjects.card_panel_id = card_panels.id
            AND card_subjects.subject_number = 1 
            AND card_subjects.plate_number = 1
        ORDER BY card_images.image_name
    ";

    return $sql;
}

function createExcelReport($data, $filename) {
    $objPHPExcel = new PHPExcel();

    $objPHPExcel->getProperties()
        ->setCreator("Getty Report System")
        ->setLastModifiedBy("Getty Report System")
        ->setTitle("Getty Report")
        ->setSubject("Getty Report Export")
        ->setDescription("Getty Report generated on " . date('Y-m-d H:i:s'));

    $objWorksheet = $objPHPExcel->getActiveSheet();
    $objWorksheet->setTitle('Getty Report');

    $headers = array(
        'A1' => 'Title',
        'B1' => 'Component',
        'C1' => 'Subset',
        'D1' => 'First Name',
        'E1' => 'Last Name',
        'F1' => 'Team',
        'G1' => 'Card Number',
        'H1' => 'Notes',
        'I1' => 'Copyright',
        'J1' => 'Source',
        'K1' => 'Headline',
        'L1' => 'Topps Assigned Name',
        'M1' => 'Getty Name',
        'N1' => 'Slot Name'
    );

    foreach ($headers as $cell => $value) {
        $objWorksheet->setCellValue($cell, $value);
    }

    $objWorksheet->getStyle('A1:N1')->getFont()->setBold(true);
    $objWorksheet->getStyle('A1:N1')->getFont()->setSize(12);
    $objWorksheet->getStyle('A1:N1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

    foreach (range('A', 'N') as $column) {
        $objWorksheet->getColumnDimension($column)->setAutoSize(true);
    }

    $row = 2;
    foreach ($data as $record) {
        $title = extractMetadataField($record['metadata'], 'title');
        $notes = extractMetadataField($record['metadata'], 'notes');
        $copyright = extractMetadataField($record['metadata'], 'copyright');
        $source = extractMetadataField($record['metadata'], 'source');
        $headline = extractMetadataField($record['metadata'], 'headline');

        $assignedName = !empty($record['pickup_image']) ? $record['pickup_image'] : $record['image_name'];

        $objWorksheet->setCellValue('A' . $row, $title);
        $objWorksheet->setCellValue('B' . $row, $record['component_name']);
        $objWorksheet->setCellValue('C' . $row, $record['subset_name']);
        $objWorksheet->setCellValue('D' . $row, $record['first_name']);
        $objWorksheet->setCellValue('E' . $row, $record['last_name']);
        $objWorksheet->setCellValue('F' . $row, $record['team']);
        $objWorksheet->setCellValue('G' . $row, $record['card_number']);
        $objWorksheet->setCellValue('H' . $row, $notes);
        $objWorksheet->setCellValue('I' . $row, $copyright);
        $objWorksheet->setCellValue('J' . $row, $source);
        $objWorksheet->setCellValue('K' . $row, $headline);
        $objWorksheet->setCellValue('L' . $row, $assignedName);
        $objWorksheet->setCellValue('M' . $row, $record['getty_name']);
        $objWorksheet->setCellValue('N' . $row, $record['image_name']);        

        $row++;
    }

    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
    $objWriter->save($filename);

    $objPHPExcel->disconnectWorksheets();
    unset($objPHPExcel);

    return $filename;
}

function sendEmailWithAttachment($emailConfig, $filename, $projectCodes) {
    $to = $emailConfig['to'];
    $from = $emailConfig['from'];
    $subject = $emailConfig['subject'] . ' - ' . date('Y-m-d H:i:s');

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    $mail->addTo('vsita@collectfanatics.com', 'Vince Sita');
    $mail->setFrom("noreply@rex3.com", "TCF-Getty report");
    $mail->setSubject($subject);

    $message = "<html><head></head><body>";
    $message .= "<h2>Getty Report Generated</h2>\n";
    $message .= "<p>A new Getty report has been generated with the following details:</p>\n";
    $message .= "<ul>\n";
    $message .= "<li><strong>Generated:</strong> " . date('Y-m-d H:i:s') . "</li>\n";
    $message .= "<li><strong>Project Codes:</strong> " . implode(', ', $projectCodes) . "</li>\n";
    $message .= "</ul>\n";
    $message .= "<p>Please find the Excel report attached to this email.</p>\n\r\n";
    $message .= "</body></html>";
    $mail->setBodyHtml($message);

    $at = new Zend_Mime_Part(file_get_contents($filename));
    $at->type = 'application/vnd.ms-excel';
    $at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
    $at->encoding = Zend_Mime::ENCODING_BASE64;
    $at->filename = basename($filename);
    $mail->addAttachment($at);    

    return $mail->send();
}

try {
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['projects'])) {
        throw new Exception('No projects selected for report generation.');
    }

    $selectedProjects = $_POST['projects'];
    $category = isset($_POST['category']) ? $_POST['category'] : '';
    $year = isset($_POST['year']) ? $_POST['year'] : '';

    if (!is_array($selectedProjects) || count($selectedProjects) === 0) {
        throw new Exception('Invalid project selection.');
    }

    $pdo = connectDatabase($dbConfig);

    $sql = buildQuery($selectedProjects);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($selectedProjects);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($data)) {
        throw new Exception('No data found for the selected projects.');
    }

    $timestamp = date('Y-m-d_H-i-s');
    $filename = "getty_report_{$timestamp}.xls";

    $reportsDir = './misc-files/getty-reports';
    // if (!is_dir($reportsDir)) {
    //     mkdir($reportsDir, 0755, true);
    // }

    $fullPath = $reportsDir . '/' . $filename;

    createExcelReport($data, $fullPath);

    if (!file_exists($fullPath)) {
        throw new Exception('Failed to create Excel file.');
    }

    $emailSent = sendEmailWithAttachment($emailConfig, $fullPath, $selectedProjects);

    $response = array(
        'success' => true,
        'message' => 'Report generated successfully!',
        'download_url' => $fullPath,
        'filename' => $filename,
        'email_sent' => $emailSent,
        'record_count' => count($data),
        'projects' => $selectedProjects
    );

    echo json_encode($response);

} catch (Exception $e) {
    $response = array(
        'success' => false,
        'message' => $e->getMessage()
    );

    echo json_encode($response);
}
?>