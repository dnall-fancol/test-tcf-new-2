<?php

require_once('../includes/config.inc.php');
require_once('class.DashboardMain.php');
	
class ColumnConfigurator 
{    
    public $allColumnsArr = array();
    public $userColumnsToHide = array();
    public $userSettingsId = null;
    public $userId = null;
    public $page = 'Main'; // Main, Project Details, Subset Details
    public $projectDetailsColumnsNeverShow = array("component");
        
    public function __construct($page, $userId, $userSettingsId = null)
    {
        $this->page = $page;
        $this->userId = $userId;
        
        if($userSettingsId)
            $this->userSettingsId = $userSettingsId;
                        
        $this->getColumnsToHide();
        $this->getAllColumnsForPage();
        $this->hideColumns();
    }
    
    protected function hideColumns()
    {
        if(count($this->userColumnsToHide) > 0)
        {
            foreach($this->allColumnsArr as $allColumnsKey => $allColumnsVal)
            {
                if(in_array($this->allColumnsArr[$allColumnsKey]->columnName, $this->userColumnsToHide))
                {
                    $this->allColumnsArr[$allColumnsKey]->initializeValue = '{ "bVisible": false }';
                }
            }
        }
    }
    
    protected function getColumnsToHide()
    {   // get the columns that the user does not want to see
        if($this->userSettingsId)
        {
            if($this->page == 'Main')
                $res = mysql_query("SELECT project_headings_hide AS headings_hide FROM user_settings WHERE id='{$this->userSettingsId}' AND project_headings_hide IS NOT NULL");
            if($this->page == 'Project Details')
                $res = mysql_query("SELECT subset_headings_hide AS headings_hide FROM user_settings WHERE id='{$this->userSettingsId}' AND subset_headings_hide IS NOT NULL");
            if($this->page == 'Subset Details')
                $res = mysql_query("SELECT card_headings_hide AS headings_hide FROM user_settings WHERE id='{$this->userSettingsId}' AND card_headings_hide IS NOT NULL");
        }
        else
        {
            if($this->page == 'Main')
                $res = mysql_query("SELECT project_headings_hide AS headings_hide FROM user_settings WHERE user_id='{$this->userId}' AND project_headings_hide IS NOT NULL ORDER BY id DESC LIMIT 1");
            if($this->page == 'Project Details')
                $res = mysql_query("SELECT subset_headings_hide AS headings_hide FROM user_settings WHERE user_id='{$this->userId}' AND subset_headings_hide IS NOT NULL ORDER BY id DESC LIMIT 1");
            if($this->page == 'Subset Details')
                $res = mysql_query("SELECT card_headings_hide AS headings_hide FROM user_settings WHERE user_id='{$this->userId}' AND card_headings_hide IS NOT NULL ORDER BY id DESC LIMIT 1");
        }
        
        if(mysql_num_rows($res) > 0)
        {
            $obj = mysql_fetch_object($res);
            
            if(is_object($obj) && !empty($obj->headings_hide))
            {
                $this->userColumnsToHide = json_decode($obj->headings_hide);
                
                foreach($this->userColumnsToHide as $key => $val)
                {
                    $this->userColumnsToHide[$key] = strtolower($val);
                }
            } 
        }    
    }
    
    protected function getAllColumnsForPage()
    {   // get all the columns that can be shown for a page
        // the initialize values for the columns will be echoed as strings into the javascript variables
        if($this->page == 'Main')
        {   
            $this->allColumnsArr[] = new Column('project', 'null');
            $this->allColumnsArr[] = new Column('name', 'null');
            $this->allColumnsArr[] = new Column('total cards', 'null');
            $this->allColumnsArr[] = new Column('total card panel sides', 'null');
            $this->allColumnsArr[] = new Column('total approved', 'null');
            $this->allColumnsArr[] = new Column('total composed', 'null');
            $this->allColumnsArr[] = new Column('out for proof', 'null');
            $this->allColumnsArr[] = new Column('total images', 'null');
            $this->allColumnsArr[] = new Column('images received', 'null');
            $this->allColumnsArr[] = new Column('subject lists', 'null');
            $this->allColumnsArr[] = new Column('rex contact', 'null');
            $this->allColumnsArr[] = new Column('topps contact', 'null');
        }
        if($this->page == 'Project Details')
        {   
            $this->allColumnsArr[] = new Column('subsets', 'null');
            $this->allColumnsArr[] = new Column('card type', 'null');
            $this->allColumnsArr[] = new Column('total cards', 'null');
            $this->allColumnsArr[] = new Column('total card panel sides', 'null');
            $this->allColumnsArr[] = new Column('total approved', 'null');
            $this->allColumnsArr[] = new Column('total composed', 'null');
            $this->allColumnsArr[] = new Column('out for proof', 'null');
            $this->allColumnsArr[] = new Column('total images', 'null');
            $this->allColumnsArr[] = new Column('images received', 'null');
            $this->allColumnsArr[] = new Column('text content', '{ "sType": "html" }');
            $this->allColumnsArr[] = new Column('component', '{ "bVisible": false }');
        }
    }
    
    public static function saveColumnsToHide($postedData, $page = 'Main')
    {
        @session_start();        
        $columnsDoNotUseArr = array();
        
        foreach($postedData as $key => $val)
        {
            if($key != 'saveColumnSettings' && $key != 'page')
            {
                $columnsDoNotUseArr[] = str_replace('_', ' ', $key);   
            }
            else if ($key == 'page')
            {
                $page = $val;
            }               
        }
        
        $jsonString = json_encode($columnsDoNotUseArr);        
        
        if($page == 'Main')
            mysql_query("INSERT INTO user_settings SET project_headings_hide='{$jsonString}', user_id='{$_SESSION['Login']['UserID']}'");
        else if($page == 'Project Details')
            mysql_query("INSERT INTO user_settings SET subset_headings_hide='{$jsonString}', user_id='{$_SESSION['Login']['UserID']}'");
        else if($page == 'Subset Details')
            mysql_query("INSERT INTO user_settings SET card_headings_hide='{$jsonString}', user_id='{$_SESSION['Login']['UserID']}'");
    }
}  

class Column 
{
    public $columnName;
    public $initializeValue; // null, hidden, not-searchable etc...
    
    public function __construct($columnName, $initializeValue)
    {
        $this->columnName = $columnName;
        $this->initializeValue = $initializeValue;
    }
}

if(isset($_POST['saveColumnSettings']))
    ColumnConfigurator::saveColumnsToHide($_POST);
    
?>