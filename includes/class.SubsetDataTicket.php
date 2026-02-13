<?php
/*
require_once('class.Components.php');
require_once('class.Subsets.php');
require_once('class.Forms.php');
require_once('class.CardImages.php');
require_once('class.ProjectVariables.php');
require_once('class.Vendors.php');
require_once('class.Users.php');
require_once('class.ProjectContentDocuments.php');
require_once('class.EPaceObject.php');
require_once('class.PaceJobs.php');
require_once('class.SubsetDataRequestTickets.php');
require_once('class.SubsetPanels.php');
require_once('class.ProjectVariables.php');
*/
class SubsetDataTicket extends Zend_Db_Table_Row_Abstract
{
    protected static $subsetsClass = null;
    protected $subset = null;

    public function getTicketInfo() {
			return true;
    }
}

?>