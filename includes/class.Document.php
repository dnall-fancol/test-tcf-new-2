<?php
require_once('../includes/config.inc.php');
require_once('class.DocumentPage.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DocumentTypes.php');
require_once('../Scheduling/class.ScheduleAPI.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class Document
{

    public $id;
    public $project_id;
    public $document_type_id = 1;
    public $published = 0;
    public $assigned_to = 0;
    public $downloaded_by = 0;
    public $returned_by = 0;
    public $uploaded_by = 0;
    public $is_published = false;
    public $is_downloaded = false;
    public $is_returned = false;
    public $is_assigned = false;
    public $downloaded_by_user = array();
    public $returned = 0;
    public $name;
    public $uploaded_name = "";
    public $dt_added;
    public $dt_added_str = '';
    public $dt_downloaded;
    public $dt_downloaded_str = '';
    public $dt_published;
    public $dt_published_str = '';
    public $dt_returned;
    public $dt_returned_str = '';
    public $dt_assigned;
    public $dt_assigned_str = '';
    public $returned_name = "";
    public $version = 1;

    /**
     * @var DocumentPage[]
     */
    public $pages = array();

    public $project = array();
    protected static $usersTable = null;
    protected static $documentTypesTable = null;
    protected $downloaded_by_usr = null;
    public $assigned_to_usr = null;
    protected $uploaded_by_usr = null;
    public $status = '';
    public $subsets_in_doc = array();
    public $document_type = null;
    public $document_type_name = '';
    protected static $get_current_version_cache = array();

    public static $to_select = " SELECT d.*,
                                        pr.code AS project_code,
                                        pr.name AS project_name,
                                        dt.name AS document_type_name,
                                        pc.name AS category_name,
                                        pc.id AS category_id,
                                        pd.id AS division_id ";

    public static $to_join = " INNER JOIN projects pr ON d.project_id = pr.id
                               INNER JOIN document_types dt ON d.document_type_id = dt.id
                               LEFT JOIN project_categories pc ON pr.project_category_id = pc.id
                               LEFT JOIN project_divisions pd ON pr.project_division_id = pd.id ";

    public function save($save_pages = false)
    {
        if (is_null($this->id) || empty($this->id)) {
            $extra = "";
            if ($this->published)
                $extra = " dt_published=NOW(), ";
            mysql_query("INSERT INTO documents
                         SET
                            project_id={$this->project_id},
                            document_type_id={$this->document_type_id},
                            dt_added=NOW(),
                            assigned_to={$this->assigned_to},
                            published={$this->published},
                            {$extra}
                            returned={$this->returned},
                            uploaded_by={$this->uploaded_by},
                            returned_name='{$this->returned_name}',
                            downloaded_by={$this->downloaded_by},
                            name='{$this->name}',
                            version={$this->version},
                            uploaded_name='{$this->uploaded_name}'");

            $this->id = mysql_insert_id();
        } else {
            mysql_query("UPDATE documents
                         SET
                            project_id={$this->project_id},
                            document_type_id={$this->document_type_id},
                            assigned_to={$this->assigned_to},
                            downloaded_by={$this->downloaded_by},
                            published={$this->published},
                            returned={$this->returned},
                            returned_name='{$this->returned_name}',
                            name='{$this->name}',
                            version={$this->version},
                            uploaded_name='{$this->uploaded_name}'
                         WHERE id={$this->id}");
        }

        if ($save_pages === true) {
            foreach ($this->pages as $page) {
                if (is_null($page->document_id) || empty($page->document_id))
                    $page->document_id = $this->id;

                $page->save(true);
            }
        }
    }

    protected function get_status_info()
    {

        if (!empty($this->published))
            $this->is_published = true;

        if (!empty($this->downloaded_by))
            $this->is_downloaded = true;

        if (!empty($this->returned))
            $this->is_returned = true;

        if (!empty($this->assigned_to))
            $this->is_assigned = true;

        $this->get_status();
    }

    protected function get_status()
    {

    }

    protected function get_dates_info()
    {
        $this->dt_added_str = date("m/d", strtotime($this->dt_added));

        if ($this->is_published)
            $this->dt_published_str = date("m/d", strtotime($this->dt_published));

        if ($this->is_downloaded)
            $this->dt_downloaded_str = date("m/d", strtotime($this->dt_downloaded));

        if ($this->is_returned)
            $this->dt_returned_str = date("m/d", strtotime($this->dt_returned));

        if ($this->is_assigned)
            $this->dt_assigned_str = date("m/d", strtotime($this->dt_assigned));
    }

    protected function get_changeable()
    {
        $this->get_status_info();
        $this->get_users();
        $this->get_dates_info();
    }

    public function get_document_type_name()
    {
        if (empty($this->document_type_name)) {
            $this->document_type_name = $this->get_document_type()->name;
        }

        return $this->document_type_name;
    }

    /**
     * @return DocumentType|null
     */
    public function get_document_type()
    {
        if ($this->document_type === null) {
            if (!self::$documentTypesTable) self::$documentTypesTable = new DocumentTypes();
            $this->document_type = self::$documentTypesTable->fetchById($this->document_type_id);
        }

        return $this->document_type;
    }

    public function load_pages()
    {
        $this->pages = DocumentPage::load_by_document($this->id);
    }

    public function get_subsets_in_doc()
    {
        if (!empty($this->subsets_in_doc)) {
            return $this->subsets_in_doc;
        }

        if (empty($this->pages)) {
            $this->load_pages();
        }

        $subsets = array();
        $subsetIds = array();

        foreach ($this->pages as $page) {
            foreach ($page->categories as $category) {
                if (!in_array($category->subset['id'], $subsetIds)) {
                    $subsets[] = $category->subset;
                    $subsetIds[] = $category->subset['id'];
                }
            }
        }

        $this->subsets_in_doc = $subsets;
        return $this->subsets_in_doc;
    }

    protected function get_users()
    {

        if (!self::$usersTable) self::$usersTable = new Users();

        if ($this->is_downloaded) {
            $this->downloaded_by_usr = self::$usersTable->fetchById($this->downloaded_by);
            $downloaded_by_res = mysql_query("SELECT * FROM users WHERE id={$this->downloaded_by}");
            $this->downloaded_by_user = mysql_fetch_assoc($downloaded_by_res);
        }

        $this->uploaded_by_usr = self::$usersTable->fetchById($this->uploaded_by);

        if ($this->is_assigned)
            $this->assigned_to_usr = self::$usersTable->fetchById($this->assigned_to);
    }

    public function g_uploaded_by($prop)
    {
        if ($this->uploaded_by_usr && $this->uploaded_by_usr->{$prop})
            return $this->uploaded_by_usr->{$prop};

        return '';
    }

    public function g_downloaded_by($prop)
    {
        if ($this->downloaded_by_usr && $this->downloaded_by_usr->{$prop})
            return $this->downloaded_by_usr->{$prop};

        return '';
    }

    public function g_assigned_to($prop = null)
    {
        if (!$prop && !empty($this->assigned_to_usr))
            return $this->assigned_to_usr;
        else if ($this->assigned_to_usr && $this->assigned_to_usr->{$prop})
            return $this->assigned_to_usr->{$prop};
        else
            return '';
    }

    public static function get_available_projects_list()
    {
        $projects = array();
        $res = mysql_query("SELECT pr.id, pr.code, pr.name FROM projects pr WHERE pr.active=1");
        while ($project = mysql_fetch_assoc($res)) {
            $projects[$project['id']] = $project;
        }

        return $projects;
    }

    public static function get_available_components_and_subsets($project_id, $return_json = true)
    {
        $components = array();
        $res = mysql_query("SELECT co.id, co.name FROM components co WHERE co.project_id={$project_id} ORDER BY co.name");
        while ($component = mysql_fetch_assoc($res)) {

            $res_su = mysql_query("SELECT id, name FROM subsets WHERE component_id={$component['id']} ORDER BY name");
            $component['subsets'] = array();
            while ($subset = mysql_fetch_assoc($res_su)) {
                $component['subsets'][] = $subset;
            }

            $components[] = $component;
        }

        if ($return_json)
            echo json_encode($components);
        else
            return $components;
    }

    public function get_classes()
    {
        $classes = "";

        if ($this->is_returned)
            $classes .= "returned ";

        if ($this->is_downloaded)
            $classes .= "downloaded ";

        if ($this->is_assigned) {
            $classes .= "assigned ";
            $classes .= "assigned_to_user_{$this->assigned_to} ";
        }

        if ($this->is_published)
            $classes .= "published ";

        $classes .= "{$this->project['code']} ";

        return $classes;
    }

    public static function publish($document_id)
    {
        mysql_query("UPDATE documents SET published=1, dt_published=NOW() WHERE id={$document_id}");

        $dm = DesignMaster::get_by_id($document_id);

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if (TCF_APP_ENV == 'PROD') {
            $mail->addCc('prooftracker@topps.com');

            $mail->addTo($dm->uploaded_by_usr->email, "{$dm->uploaded_by_usr->first_name} {$dm->uploaded_by_usr->last_name}");
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setSubject("New DM - {$dm->uploaded_name}");
        $emailBody = "A new {$dm->get_document_type_name()} has been published: {$dm->uploaded_name} <br/><br/>";
        $emailBody .= "View the {$dm->get_document_type_name()}: http://toppscardfactory.rex3.com/ProofReviewCenter/DocumentReview.php?document_id={$dm->id}";

        $mail->setBodyHtml($emailBody);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function load($document_id)
    {
        $d_res = mysql_query("SELECT * FROM documents WHERE id={$document_id}");
        if (mysql_num_rows($d_res) === 0) {
            return null;
        }
        $d = mysql_fetch_assoc($d_res);
        $doc = new Document();
        $doc->id = $d['id'];
        $doc->name = $d['name'];
        $doc->version = $d['version'];
        $doc->uploaded_name = $d['uploaded_name'];
        $doc->returned_name = $d['returned_name'];
        $doc->project_id = $d['project_id'];
        $doc->document_type_id = $d['document_type_id'];
        $doc->published = $d['published'];
        $doc->assigned_to = $d['assigned_to'];
        $doc->downloaded_by = $d['downloaded_by'];
        $doc->get_document_type_name();

        if ($doc->downloaded_by != 0) {
            $downloaded_by_res = mysql_query("SELECT * FROM users WHERE id={$doc->downloaded_by}");
            $doc->downloaded_by_user = mysql_fetch_assoc($downloaded_by_res);
        }

        $doc->returned = $d['returned'];
        $doc->pages = DocumentPage::load_by_document($doc->id);

        $pr_res = mysql_query("SELECT pr.id, pr.code, pr.name, pc.name AS category_name, pc.id AS category_id
                               FROM projects pr
                               LEFT JOIN project_categories pc ON pr.project_category_id = pc.id
                               WHERE pr.id={$doc->project_id}");
        $doc->project = mysql_fetch_assoc($pr_res);
        $doc->project['components'] = self::get_available_components_and_subsets($doc->project_id, false);

        return $doc;
    }

    public static function return_to_rex($document_id)
    {

        if (!self::$usersTable)
            self::$usersTable = new Users();

        $projectsTable = new Projects();

        @session_start();
        $user_returning = self::$usersTable->fetchById($_SESSION['Login']['UserID']);
        $returned_by = ($user_returning && is_numeric($user_returning->id)) ? $user_returning->id : 0;
        mysql_query("UPDATE documents SET returned=1, returned_by={$returned_by}, dt_returned=NOW(), assigned_to=0, dt_assigned=NOW() WHERE id={$document_id}");

        $dm = DesignMaster::get_by_id($document_id);

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if ($dm->all_rejected) {
            $project = $projectsTable->fetchById($dm->project['id']);

            if ($project && !empty($project->mastered_by)) {
                $masterer = self::$usersTable->fetchById($project->mastered_by);

                if ($masterer) {
                    mysql_query("UPDATE documents SET assigned_to={$masterer->id}, dt_assigned=NOW() WHERE id={$document_id}");
                }
            }
        }

        if (TCF_APP_ENV == 'PROD') {
            if ($dm->get_document_type_name() !== 'Design Master') {
                $mail->addTo("MSmith@collectfanatics.com", "Michelle Smith");
                $mail->addTo("ETanelli@collectfanatics.com", "Evan Tanelli");

                if ("MSmith@collectfanatics.com" != $dm->uploaded_by_usr->email && "ETanelli@collectfanatics.com" != $dm->uploaded_by_usr->email) {
                    $mail->addTo($dm->uploaded_by_usr->email, "{$dm->uploaded_by_usr->first_name} {$dm->uploaded_by_usr->last_name}");
                }
            } else {
                $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
                $mail->addTo($dm->uploaded_by_usr->email, "{$dm->uploaded_by_usr->first_name} {$dm->uploaded_by_usr->last_name}");
            }

            $mail->addCc('prooftracker@topps.com');
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setSubject("A {$dm->get_document_type_name()} has been returned - {$dm->uploaded_name}");
        $emailBody = "{$user_returning->first_name} {$user_returning->last_name} has returned {$dm->uploaded_name} <br/><br/>";
        $emailBody .= "View the {$dm->get_document_type_name()}: http://toppscardfactory.rex3.com/ProofReviewCenter/DocumentReview.php?document_id={$dm->id} <br/><br/>";
        $emailBody .= "<b>Page status</b> <br/><br/>";
        $dm->load_pages();

        foreach ($dm->pages as $page) {
            $pg_status = $page->get_status_str();
            $emailBody .= "{$page->page_number}: {$pg_status} <br/>";
        }

        $dm->get_subsets_in_doc();
        if (count($dm->subsets_in_doc)) {
            $emailBody .= "<br/><br/><b>Subsets</b><br/>";
            foreach ($dm->subsets_in_doc as $subset) {
                $emailBody .= $subset['name'] . "<br/>";
            }
        }

        $mail->setBodyHtml($emailBody);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    /**
     * @param Document $document
     * @param $user_subscribing_to
     */
    public static function sendToUserProjectNotifiers($document, $user_subscribing_to)
    {
        $res = mysql_query("SELECT
								u.email,
								u.first_name,
								u.last_name,
								u.username,
								u.id
							FROM proof_assignment_subscriptions pas
							INNER JOIN users u ON u.id = pas.user_id
							WHERE
								pas.user_subscribing_to='{$user_subscribing_to['id']}'
								AND pas.project_subscribing_to='{$document->project['id']}'");

        if (mysql_num_rows($res) == 0) {
            return;
        }
        $resUserSubbedTo = mysql_query("SELECT first_name, last_name FROM users WHERE id='{$user_subscribing_to['id']}'");
        $user_subbed_to = mysql_fetch_assoc($resUserSubbedTo);
        while ($user_to_send_to = mysql_fetch_assoc($res)) {
            $message = "<html><head></head><body>";
            $message .= "{$user_subbed_to['first_name']} {$user_subbed_to['last_name']} was just assigned this {$document->get_document_type_name()}: {$document->uploaded_name}<br><br>";
            $message .= "You are receiving this email because you are subscribed to {$user_subbed_to['first_name']} {$user_subbed_to['last_name']} :: {$document->project['code']}. <br><br>
						View the {$document->get_document_type_name()}: http://toppscardfactory.rex3.com/ProofReviewCenter/DocumentReview.php?document_id={$document->id} <br/><br/>
						<a href=\"http://toppscardfactory.rex3.com/Messaging/proof_subscriptions.php\">Click here</a> to change your subscriptions.";

            if (TCF_APP_ENV != 'PROD' && $user_to_send_to['username'] != "krio")
                return; // if in dev don't send to topps

            $message .= "</body></html>";
            require_once('Zend/Mail.php');
            require_once('Zend/Mail/Transport/Smtp.php');
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            $mail->addTo($user_to_send_to['email'], $user_to_send_to['username']);
            $mail->setFrom("noreply@rex3.com", "Design Notifier");
            $mail->setSubject("{$document->get_document_type_name()} Subscription Assignment Change");
            $mail->setBodyHtml($message);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }
    }

    public static function change_assignment($document_id, $new_assignment_id)
    {
        mysql_query("UPDATE documents SET assigned_to={$new_assignment_id}, dt_assigned=NOW() WHERE id={$document_id}");

        $dm = DesignMaster::get_by_id($document_id);

        if (!self::$usersTable)
            self::$usersTable = new Users();

        $user = self::$usersTable->fetchById($new_assignment_id);
        @session_start();
        $user_assigning = self::$usersTable->fetchById($_SESSION['Login']['UserID']);

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if (TCF_APP_ENV == 'PROD') {
            $mail->addTo($user->email, "{$user->first_name} {$user->last_name}");
            $mail->addCc('prooftracker@topps.com');
            //$mail->addCc("krio@collectfanatics.com");
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setSubject("You have been assigned a {$dm->get_document_type_name()} to review - {$dm->uploaded_name}");
        $emailBody = "{$user->first_name} {$user->last_name}, <br/><br/> {$user_assigning->username} has assigned you {$dm->uploaded_name} <br/><br/>";
        $emailBody .= "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/DocumentReview.php?document_id={$dm->id}'>Click here</a> to view the {$dm->get_document_type_name()}.";

        $dm->get_subsets_in_doc();
        if (count($dm->subsets_in_doc)) {
            $emailBody .= "<br/><br/><b>Subsets</b><br/>";
            foreach ($dm->subsets_in_doc as $subset) {
                $emailBody .= $subset['name'] . "<br/>";
            }
        }

        $mail->setBodyHtml($emailBody);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }

        self::sendToUserProjectNotifiers($dm, $user);
    }

    public static function get_current_version($uploaded_file_name, $use_cache = false, $document_type_id = 1)
    {
        $cache_key = $document_type_id . '_' . $uploaded_file_name;
        if ($use_cache && isset(self::$get_current_version_cache[$cache_key])) {
            return self::$get_current_version_cache[$cache_key];
        }

        $res = mysql_query("SELECT MAX(d.version) AS version
                            FROM documents d
                            WHERE
                                d.uploaded_name='{$uploaded_file_name}'
                                AND d.document_type_id={$document_type_id}
                                AND d.published=1
                            GROUP BY d.uploaded_name, d.document_type_id");
        $row = mysql_fetch_assoc($res);
        $v = (int)$row['version'];
        self::$get_current_version_cache[$cache_key] = $v;
        return $v;
    }

    public static function get_next_version($uploaded_file_name, $document_type_id = 1)
    {
        return self::get_current_version($uploaded_file_name, false, $document_type_id) + 1;
    }

    public static function get_correct_round($dm_name)
    {
        if (file_exists(self::getDMFolderPath() . $dm_name)) {
            $dm_name = self::get_next_dm_revision($dm_name);
        }

        return $dm_name;
    }

    public static function getDMFolderPath($useArchive = false)
    {
        if ($useArchive) {
            $folder = '\\\\192.168.14.202\main\t\topps\CARDS\DesignMasterUploads\\';
        } else {
            $folder = PATH_APPLICATION_BASE . 'ProofReviewCenter\design_master_uploads\\';
        }

        return $folder;
    }

    public static function get_next_dm_revision($dm_name)
    {
        $dh = opendir(Document::getDMFolderPath());
        $dms_for_project = array();
        $current_dm_project = substr($dm_name, 0, 6);

        while ($file = readdir($dh)) {
            $extension = substr(strrchr($file, '.'), 1);
            if ($extension == 'pdf' || $extension == 'PDF') {
                $file_project = substr($file, 0, 6);
                if ($file_project == $current_dm_project) {
                    $dms_for_project[] = $file;
                }
            }
        }

        closedir($dh);

        $num_dms = count($dms_for_project);
        $new_rev = $num_dms + 1;

        $e = explode(".", $dm_name);
        $e[0] .= "_{$new_rev}";
        $dm_name = implode(".", $e);

        return $dm_name;
    }

    private static function get_string_between($string, $start, $end)
    {
        $string = ' ' . $string;
        $ini = strpos($string, $start);
        if ($ini == 0) return '';
        $ini += strlen($start);
        $len = strpos($string, $end, $ini) - $ini;
        return substr($string, $ini, $len);
    }

    public static function parse_design_master_info($file_name, $project, $dmLogger = null)
    {
        $subsetsT = new Subsets();
        $dmErrors = array();
        $file = array('name' => $file_name, 'pages' => array());
        // where the PDF was uploaded to
        $pdfPath = self::getDMFolderPath() . $file_name;
        // format how the JPEG file names will look
        $newJpgFileName = str_replace('.pdf', '_pagenum-%d.jpeg', $file_name);
        // where the JPEGs will be stored
        $jpegGenericPath = PATH_APPLICATION_BASE . 'ProofReviewCenter\design_master_page_images\\' . $newJpgFileName;
        Document::writeDMLogger($dmLogger, "Creating JPEGs for DM {$file_name} - {$newJpgFileName}");
        // convert every page in the PDF into a JPEG
        $cmd = "magick convert -scene 1 -density 300 -colorspace rgb \"{$pdfPath}\" -quality 100 -alpha remove \"{$jpegGenericPath}\"";
        shell_exec($cmd);

        $eachSlugMustMatchSubset = false;

        // go through the filesystem and search for each new JPEG that was created
        for ($i = 1; $i < 500; $i++) {
            $jpegPageLookup = str_replace('%d', $i, $jpegGenericPath);
            Document::writeDMLogger($dmLogger, "Looking for JPEG path {$jpegPageLookup}");

            // does a JPEG exist for this page number?
            if (file_exists($jpegPageLookup)) {
                Document::writeDMLogger($dmLogger, "Found JPEG path {$jpegPageLookup}");
                $subsetIds = array();
                // use pdftotext to extract text from the PDF page
                // subset information is stored as text in the PDF for each page
                $cmdGetSubText = "C:\pdftotext.exe -f {$i} -l {$i} \"{$pdfPath}\" \"-\"";
                $resultSubText = shell_exec($cmdGetSubText);
                Document::writeDMLogger($dmLogger, "Found text on page: {$resultSubText}");

                // this for loop attempts to extract the subset slugs from the text blob
                // and match to a subset row in the project
                /**
                 * The blob of text might look like this
                 * Random text Subset: BASE CARDS I ; BASE CARDS II Subset1: BASE CARDS VAR Subset2: BASE CARDS VAR II Filename: 99ZZZZ_CFB.pdf Random text
                 */
                for ($subI = 0; $subI < 500; $subI++) {
                    // try to match each subset marker to the beginning and the end
                    if ($subI === 0) {
                        $startText = 'Subset:';
                        $endText = 'Subset1:';
                    } else {
                        $startText = "Subset{$subI}:";
                        $endI = $subI + 1;
                        $endText = "Subset{$endI}:";
                    }

                    $startPos = strpos($resultSubText, $startText);
                    $endPos = strpos($resultSubText, $endText);

                    if ($startPos !== false && $endPos === false) {
                        // The last subset marker will end where Filename starts
                        $endPos = strpos($resultSubText, 'Filename:');
                        $endText = 'Filename:';
                    }

                    if ($startPos !== false
                        && $endPos !== false) {
                        // get the text between two markers
                        $subTextLine = trim(self::get_string_between($resultSubText, $startText, $endText));
                        // markers can have multiple subsets, so explode on the separator ;
                        $subsetNames = explode(";", $subTextLine);

                        foreach ($subsetNames as $subsetName) {
                            $subsetName = trim($subsetName);

                            if (strlen($subsetName)) {
                                // match the subset name to a subset inside the project
                                $subsetRec = $subsetsT->fetchByNameAndProject($subsetName, $project['id']);

                                if ($subsetRec) {
                                    // subset name was matched, add it to the list of subsets for the page
                                    $subsetIds[] = $subsetRec->id;
                                } else if ($eachSlugMustMatchSubset) {
                                    // subset was not matched, and this option tells us we should throw an error because of that
                                    $dmErrors[] = "Unable to find subset match for slug {$subsetName}";
                                    Document::writeDMLogger($dmLogger, "Error Unable to find subset match slug {$subsetName}");
                                }
                            }
                        }
                    }

                    if ($endText === 'Filename:') {
                        // once we get to the Filename marker, we are at the end of the subset markers
                        break;
                    }
                }
                /**
                 * End try to extract subsets from text blob
                 */

                // create a page entry with the thumbnail and the subsets that were matched
                $file['pages'][] = array(
                    'page_number' => $i,
                    'cumulus_record_id' => null,
                    'image' => "../ProofReviewCenter/design_master_page_images/" . basename($jpegPageLookup),
                    'suggested_categories' => $subsetIds,
                );

                // if the page has no subset matches then throw an error
                if (!count($subsetIds)) {
                    $dmErrors[] = "Page {$i} does not have subset in CF.";
                    Document::writeDMLogger($dmLogger, "Unable to find subset in DM PDF");
                } else {
                    Document::writeDMLogger($dmLogger, "Assigned subsets to page {$i} " . implode(",", $subsetIds));
                }
            } else {
                break;
            }
        }

        // if no pages could be extracted throw an error
        if (!count($file['pages'])) {
            Document::writeDMLogger($dmLogger, "No pages found in DM PDF");
            $dmErrors[] = 'No pages found in Design Master PDF.';
        }

        $file['dm_has_error'] = (bool)count($dmErrors);
        $file['dm_errors'] = $dmErrors;

        return $file;
    }

    public static function create_design_masters($new_dms, $document_type_id, User $user, $dmLogger)
    {
        self::$usersTable = new Users();
        $projectsT = new Projects();
        $documentTypesT = new DocumentTypes();
        $documentType = $documentTypesT->fetchById((int)$document_type_id);

        if (!$documentType) {
            throw new Exception('Unable to find document type.');
        }

        $not_created_dms = array();
        $created_dms = array();
        $new_dms_email_str = "";
        $projectsInUpload = array();
        $subsetIdsInUpload = array();
        $hasTestProjectInUpload = false;

        foreach ($new_dms as $dm_raw) {
            Document::writeDMLogger($dmLogger, "Looping DM {$dm_raw['name']}");
            $project_code = substr($dm_raw['name'], 0, 6);
            $res_proj = mysql_query("SELECT * FROM projects WHERE code='{$project_code}'");
            $project = mysql_fetch_assoc($res_proj);

            if (!$project) {
                throw new Exception("Project code {$project_code} not found in Card Factory.");
            }

            $new_dm = new Document();
            $new_dm->project_id = $project['id'];
            $new_dm->name = mysql_real_escape_string($dm_raw['response_name']);
            $new_dm->uploaded_name = mysql_real_escape_string($dm_raw['name']);
            $new_dm->version = self::get_next_version($new_dm->uploaded_name, $document_type_id);
            $new_dm->uploaded_by = $user['id'];
            $new_dm->document_type_id = $document_type_id;
            $new_dm->published = 1;
            $new_dm->project = array('id' => $new_dm->project_id, 'code' => $project['code']);

            if ($projectO = $projectsT->fetchById($new_dm->project_id)) {
                $projectsInUpload[$projectO->id] = $projectO;

                if ($projectO->is_test_project) {
                    $hasTestProjectInUpload = true;
                }
            }

            $dm_response = self::parse_design_master_info($new_dm->name, $project, $dmLogger);

            if ($dm_response['dm_has_error']) {
                $not_created_dms[] = $dm_response;
            } else {
                foreach ($dm_response['pages'] as $page) {
                    $new_dm_page = new DocumentPage();

                    if ($page['cumulus_record_id']) {
                        $new_dm_page->cumulus_record_id = mysql_real_escape_string($page['cumulus_record_id']);
                    } else {
                        $new_dm_page->cumulus_record_id = null;
                    }

                    $new_dm_page->page_number = mysql_real_escape_string($page['page_number']);
                    $new_dm_page->image = mysql_real_escape_string($page['image']);

                    foreach ($page['suggested_categories'] as $category) {
                        $new_dm_category = new DocumentPageCategory();
                        $new_dm_category->category_id = mysql_real_escape_string($category);
                        $new_dm_page->categories[] = $new_dm_category;
                        $subsetIdsInUpload["{$project['id']}_{$category}"] = array('project_id' => $project['id'], 'subset_id' => $category);
                    }

                    $new_dm->pages[] = $new_dm_page;

                    Document::writeDMLogger($dmLogger, "Creating page {$new_dm_page->page_number}");
                }

                $new_dm->save(true);
                Document::writeDMLogger($dmLogger, "Saving DM {$new_dm->name}");
                $new_dms_email_str .= "<a href='https://toppscardfactory.rex3.com/ProofReviewCenter/DocumentReview.php?document_id={$new_dm->id}'>{$new_dm->uploaded_name}</a> <br/>";
                $created_dms[] = $new_dm;
            }
        }

        $document_type_name = 'Design Master';

        if (count($created_dms)) {
            $document_type_name = $created_dms[0]->get_document_type_name();
        } else if (count($not_created_dms)) {
            $document_type_name = $documentType->name;
        }

        if (count($created_dms) || count($not_created_dms)) {
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

            if (TCF_APP_ENV === 'PROD') {
                $recipients = array();
                $recipients[$user->id] = $user;

                if ($user->username !== 'krio') {
                    $recs = array();

                    if ($hasTestProjectInUpload) {
                        $recs[] = 'krio@collectfanatics.com';
                    } else {
                        $recs[] = 'msmith@collectfanatics.com';
                        $recs[] = 'lveraslandron@collectfanatics.com';
                        $recs[] = 'kwaterhouse@collectfanatics.com';
                    }

                    foreach ($projectsInUpload as $projectInUpload) {
                        foreach (array('art_director', 'lead_designer', 'designer', 'associate_project_manager', 'mastered_by') as $managerProjectIdent) {
                            if ($recipient = $projectInUpload->get_manager($managerProjectIdent)) {
                                $recipients[$recipient->id] = $recipient;
                            }
                        }

                        $projectCategory = $projectInUpload->getProjectCategory();

                        if ($projectCategory) {
                            if ($projectCategory->name === 'Football') {
                                $recs[] = 'mmulkey@collectfanatics.com';
                                $recs[] = 'blewis@collectfanatics.com';
                            }
                        }
                    }

                    foreach ($recs as $rec) {
                        if ($recipient = self::$usersTable->fetchByEmail($rec)) {
                            $recipients[$recipient->id] = $recipient;
                        }
                    }
                }

                foreach ($recipients as $recipient) {
                    $mail->addTo($recipient->email, "{$recipient->first_name} {$recipient->last_name}");
                }
            } else {
                $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
            }

            $mail->setSubject("{$document_type_name} Upload Results");

            $emailBody = "";
        }

        if (count($created_dms)) {
            $emailBody .= "The following {$document_type_name} have been uploaded. <br/><br/>";
            $emailBody .= $new_dms_email_str;
        }

        if (count($not_created_dms)) {
            $emailBody .= "<b>ATTENTION! UPLOAD ERROR NOTIFICATION FOLLOWS:</b> <br/>The following {$document_type_name} were not uploaded.
                              Please make sure that the subset slugs for each page have a Card Factory match. <br/><br/>";

            foreach ($not_created_dms as $not_created_dm) {
                $emailBody .= "{$not_created_dm['name']} <br/>";
            }
        }

        if (count($created_dms) || count($not_created_dms)) {
            $mail->setBodyHtml($emailBody);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }

        if (count($created_dms)) {
            foreach ($subsetIdsInUpload as $subsetIdInUpload) {
                ScheduleAPI::run_milestones($subsetIdInUpload['project_id'], $subsetIdInUpload['subset_id'], 'subset');
            }
        }

        return array('created_dms' => $created_dms, 'not_created_dms' => $not_created_dms);
    }

    public static function getDMLogger($postFix)
    {
        $unq = date('Y-m-d');
        return fopen(PATH_APPLICATION_BASE . "logs\\design_masters\\{$unq}_{$postFix}.log", 'a');
    }

    public static function closeDMLogger($dmLogger)
    {
        if ($dmLogger) {
            fclose($dmLogger);
        }
    }

    public static function writeDMLogger($dmLogger, $msg)
    {
        if ($dmLogger) {
            $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
            fwrite($dmLogger, $line);
        }
    }
}

if (isset($_POST)) {
    if (isset($_POST['get_available_projects_list'])) {
        Document::get_available_projects_list();
    } else if (isset($_POST['get_available_components_and_subsets'])) {
        Document::get_available_components_and_subsets($_POST['get_available_components_and_subsets']);
    } else if (isset($_POST['create_document'])) {
        @session_start();
        $new_dm = new Document();
        $new_dm->project_id = mysql_real_escape_string($_POST['doc_project_id']);
        $new_dm->name = mysql_real_escape_string($_POST['doc_name']);
        $new_dm->version = mysql_real_escape_string($_POST['doc_version']);
        $new_dm->uploaded_name = mysql_real_escape_string($_POST['doc_uploaded_name']);
        $new_dm->document_type_id = mysql_real_escape_string($_POST['document_type_id']);
        $new_dm->uploaded_by = $_SESSION['Login']['UserID'];

        $new_pages = json_decode($_POST['doc_pages'], true);
        foreach ($new_pages as $page) {
            $new_dm_page = new DocumentPage();
            $new_dm_page->cumulus_record_id = mysql_real_escape_string($page['cumulus_record_id']);
            $new_dm_page->page_number = mysql_real_escape_string($page['page_number']);
            $new_dm_page->image = mysql_real_escape_string($page['image']);

            foreach ($page['categories'] as $category) {
                $new_dm_category = new DocumentPageCategory();
                $new_dm_category->category_id = mysql_real_escape_string($category['category_id']);

                $new_dm_page->categories[] = $new_dm_category;
            }

            $new_dm->pages[] = $new_dm_page;
        }

        $new_dm->save(true);

        echo json_encode(array('id' => $new_dm->id));
    } else if (isset($_POST['load_document'])) {
        $document = Document::load($_POST['load_document']);
        if ($document === null) {
            echo json_encode(array('no_doc_found' => true));
            exit();
        }
        echo json_encode($document);
    }
}