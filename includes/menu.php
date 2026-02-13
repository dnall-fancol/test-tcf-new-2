<?php
    $path = $_SERVER['SCRIPT_NAME'];
    $pathArr = explode("/", $path);
    $currentFile = array_pop($pathArr);
    $currentDir = array_pop($pathArr);

    if(!isset($User)) {
        require_once("../includes/class.Users.php");
        @session_start();
        $UsersTable = new Users();
        $User = $UsersTable->fetchById($_SESSION['Login']['UserID']);
    }

    require_once("../includes/class.DocumentTypes.php");

    $documentTypesT = new DocumentTypes();
    $allDocumentTypes = $documentTypesT->fetchAll();
?>
<div id="top_nav" class="nav_down bar_nav">
    <ul id="top_nav_main" class="clearfix">
        <?php if($User->has_perm('Document Management')
                || $User->has_perm('Subject List Management')
                    || $User->has_perm('Document Upload')
                        || $User->has_perm('Document Versioning')) { ?>
            <li><a href="../Excel_V2/index.php" <?php echo ($currentFile != 'CreateChecklist.php' && ($currentDir == 'DataRepository' || $currentDir == 'DocumentCenter' || $currentDir == 'Excel_V2')) ? 'class="active"' : ''; ?>>
                <img src="../images/icons/subjectlist.png"/>
                Uploads
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <?php if($User->has_perm('Document Upload')) { ?><li><a href="../DataRepository/dataRepository.php">Upload Data</a></li><?php } ?>
                    <?php if($User->has_perm('Document Upload')) { ?><li><a href="../DataRepository/dataRepositoryReport.php">Search Data</a></li><?php } ?>
                    <?php if($User->has_perm('Subject List Management')) { ?><li><a href="../Excel_V2/index.php">Upload SL</a></li><?php } ?>
                    <li><a href="http://dam.rex3.com/ImageUpload/index.jsp?user=<?php echo $_SESSION["Login"]["UserID"]; ?>" target="_blank">Upload Image</a></li>
                </ul>
            </li>
        <?php } ?>

        <?php if($User->has_perm('User Management')
                || $User->has_perm('Role Management')
                    || $User->has_perm('Project Management')
                        || $User->has_perm('Card Management')) { ?>
            <li><a href="../AdministrativeCenter/managementCenter.php" <?php echo ($currentDir == 'AdministrativeCenter' || $currentDir == 'ObjectManagementTools') ? 'class="active"' : ''; ?>>
                <img src="../images/icons/tools_32.png"/>
                Admin
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <?php if($User->has_perm('User Management')) { ?><li><a href="../AdministrativeCenter/userList.php">Manage Users</a></li><?php } ?>
                    <?php if($User->has_perm('Role Management')) { ?><li><a href="../AdministrativeCenter/roleList.php">Manage Roles</a></li><?php } ?>
                    <?php if($User->has_perm('Project Management') || $User->has_perm('Card Management')) { ?><li><a href="../ObjectManagementTools/ProjectList.php">Project Admin</a></li><?php } ?>
                    <?php if($User->has_perm('Project Management') || $User->has_perm('Card Management')) { ?><li><a href="../ObjectManagementTools/adminUtilities.php">Admin Utilities</a></li><?php } ?>
					<?php
						if($User->has_perm('Milestone Management', 'update') || $User->has_perm('Milestone Management', 'create') || $User->has_perm('Milestone Management', 'delete'))
						{
							?>
							<li><a href="../Scheduling/projectScheduleStatus.php">Scheduling</a>
		                        <span class="icon">&nbsp;</span>
		                        <ul>
		                            <li><a href="../Scheduling/manageMilestones.php">Edit Default Milestones</a></li>
		                            <li><a href="../Scheduling/manageMilestoneTypes.php">Edit Milestone Types</a></li>
                                    <li><a href="../Scheduling/unscheduledProjects.php">Unscheduled Projects</a></li>
		                        </ul>
		                    </li>
							<?php
						}
					?>
                    <?php
                    if(defined('ENABLE_2020_CARD_FACTORY_DUAL_LOGIN') && ENABLE_2020_CARD_FACTORY_DUAL_LOGIN) {
                        echo '<li><a href="../2020/subject-db-lite">Subject Admin</a></li>';
                    }
                    ?>
                    <?php if($User->has_perm('Project Management')) { ?><li><a href="../Dashboard/ProjectCategories.php">Project Categories</a></li><?php } ?>
                    <?php if($User->has_perm('Project Management')) { ?><li><a href="../Dashboard/Teams.php">Teams</a></li><?php } ?>
                </ul>
            </li>
        <?php } ?>

        

        <!-- DEV -->
        <?php if($User->hasRole('Lead Retoucher')) { ?>
            <li><a href="">
                <img src="../images/Utilities.png"/>
                Utilities
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="../Dashboard/ActionQueueHold.php">Action Queue Hold</a></li>
                    <li><a href="../jobJackets/assign_assitant.php">Assign Assistant</a></li>  
                    <li><a href="http://192.168.14.200:9975/my_reports_02/newImagesReportStar.jsp?email=<?php echo $User['email'];?>" target="_blank">Email Image Report</a></li>
                    <li><a href="http://192.168.14.200:9955/queue/queue.jsp?ps=" target="_blank">TNG Queue Display</a></li>
                    <!-- <li><a href="http://toppslicensor.rex3.com/pipqueue9/action_queue_list.asp?a=showall" target="_blank">Action Queue</a></li> -->
                    <li><a href="http://toppscardfactory.rex3.com/toppslicensor/pipqueue9/action_queue_list.asp?a=showall" target="_blank">Action Queue</a></li>
                    <li><a href="https://tcf-test.web2.rex3.com/JobJackets/index.php" target="_blank">Testing Server</a></li>
                    <li><a href="http://192.168.14.200:9975/my_reports_02/checkOut.jsp?params=checkOut.jsp&work=33&email=<?php echo $User['email'];?>&user=<?php echo $User['email'];?>" target="_blank">Checked Out Images</a></li>
                    <li><a href="http://192.168.14.200:9975/my_reports_02/queuePriority.jsp?params=&work=33&startDate=07-15-2022&endDate=07-20-2022&email=ydelsol@collectfanatics.com" target="_blank">Retouching Priority</a></li>
                    <li><a href="https://devhelp.rex3.com/tickets.php?id=163" target="_blank">Rex Help Desk</a></li>
                    <li><a href="http://192.168.14.198/pps/" target="_blank">Pree Press S.O.P</a></li>                  
                </ul> 
            </li>
        <?php } ?>

        <?php if($User->is_rex_user() && $User->has_perm('Rex Coordinating')) { ?>
            <li><a href="../Dashboard/budgetStatusDataBudgetAnalysis.php">
                <img src="../images/icons/billing-icon.png"/>
                Billing
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="../Dashboard/enterBudgetDataBudgetAnalysis.php">Create Budget</a></li>
                    <li><a href="../Dashboard/budgetStatusDataBudgetAnalysis.php">Budget Analysis</a></li>
                    <li><a href="../Dashboard/imageBillingView.php">Billing View</a></li>
                    <li><a href="../Dashboard/imageBillingOptions.php">Image Options</a></li>
                </ul>
            </li>
        <?php } ?>

        <?php if($User->hasRole('Topps Image Billing') || $User->hasRole('Prepress Supervisor')) { ?>
            <li><a href="../Dashboard/imageBillingView.php">
                    <img src="../images/icons/billing-icon.png"/>
                    Billing
                    <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="../Dashboard/imageBillingView.php">Billing View</a></li>
                </ul>
            </li>
        <?php } ?>

		<li>
			<a href="../Scheduling/projectScheduleStatus.php" <?php echo ($currentDir == 'Scheduling') ? 'class="active"' : ''; ?>>
			<img src="../images/schedule.png"/>
			Schedule
			<span class="icon">&nbsp;</span></a>
			<ul>
                <li><a href="../Scheduling/projectScheduleStatus.php">Views</a>
                    <span class="icon">&nbsp;</span>
                    <ul>
                        <li><a href="../Scheduling/projectScheduleStatus.php">Project Schedule</a></li>
                        <li><a href="../Scheduling/designScheduleStatus.php">Design Schedule</a></li>
                        <li><a href="../Scheduling/milestoneReport.php?from=menu">User Tasks</a></li>
                        <?php
                            if($User->hasRole('Associate Project Manager') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=associate\">APM</a></li>";

                            if($User->has_perm('Topps Coordinating') || $User->has_perm('Rex Coordinating') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=project\">Project Manager</a></li>";

                            if($User->has_perm('Brand Managing') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=brand\">Brand Manager</a></li>";

                            if($User->hasRole('Designer'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=design\">Designer</a></li>";

                            if($User->has_perm('Topps Coordinating') || $User->has_perm('Rex Coordinating') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportCategory.php\">Team</a></li>";

							if($User->hasRole('Master Due') || $User->has_perm('Imitate User Controls'))
								echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=mastering\">Mastering</a></li>";

                            if($User->hasRole('Assistant Brand Manager') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=file_to_print\">Files to Print</a></li>";

                            if($User->has_perm('Rex Coordinating') || $User->has_perm('Imitate User Controls'))
                                echo "<li><a href=\"../Scheduling/milestoneReportProjectUser.php?view=csr_r1_due\">CSR R1 Proofs</a></li>";
                        ?>
                    </ul>
                </li>

                <?php if($User->has_perm('Project Schedule', 'update') || $User->has_perm('Project Schedule', 'create')) { ?><li><a href="../Scheduling/manageProjectSchedule.php">Edit Project Schedule</a></li><?php } ?>
                <?php if($User->has_perm('Design Schedule', 'update') || $User->has_perm('Design Schedule', 'create')) { ?><li><a href="../Scheduling/manageDesignSchedule.php">Edit Design Schedule</a></li><?php } ?>
                <?php if($User->has_perm('Project Milestone Management', 'create') || $User->has_perm('Project Milestone Management', 'update')) { ?><li><a href="../Scheduling/manageProjectMilestones.php">Edit Project Milestone</a></li><?php } ?>
                <?php if($User->has_perm('Topps Daily Schedule')) { ?><li><a href="../ToppsDailySchedule/">Topps Daily</a></li><?php } ?>
                <?php if($User->has_perm('Design Schedule', 'update') || $User->has_perm('Design Schedule', 'create')) { ?><li><a href="../Scheduling/manageDesignMilestones.php">Edit Design Milestones</a></li><?php } ?>

                <?php if($User->has_perm('Project Management', 'create')) { ?>
                    <!--<li><a href="../ProjectSchedule/view-schedule-list.php">Global</a>
                        <span class="icon">&nbsp;</span>
                        <ul>
                            <li><a href="../ProjectSchedule/view-template-select.php">Templates</a></li>
                            <li><a href="../ProjectSchedule/view-schedule-list.php">Schedules</a></li>
                        </ul>
                    </li>-->
                <?php } ?>
            </ul>
		</li>

        <?php if($User->has_perm('Card Revisions') || $User->hasRole('Prepress Supervisor')) { ?>
            <li><a href="../CardRevisionCenter/showCardVariableStatus.php" <?php echo ($currentDir == 'CardRevisionCenter') ? 'class="active"' : ''; ?>>
                <img src="../images/icons/eraser.png"/>
                Card Data
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="../CardRevisionCenter/showCardVariableStatus.php">Card Variable Status</a></li>
                    <li><a href="../ObjectManagementTools/dataRequestCenter.php">Data Request Center</a></li>
                    <li><a href="../CardRevisionCenter/projectUndefinedVariables.php">Project Undefined Vars</a></li>
                    <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?>
                    <li><a href="../CardRevisionCenter/uploadVariableText.php">Upload Text</a></li>
                    <?php } ?>
                </ul>
            </li>
        <?php } ?>

        <?php if($User->has_perm('Proof Review')) { ?>
            <li><a href="../ProofReviewCenter/selectProofSet.php" <?php echo ($currentDir == 'ProofReviewCenter') ? 'class="active"' : ''; ?>>
                <img src="../images/icons/review.png"/>
                Proofs
                <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="../ProofReviewCenter/selectProofSet.php">Proof Review Center</a></li>
                    <li><a href="../ProofReviewCenter/proofSetList.php">Proof Archive</a></li>
                    <li><a href="../ProofReviewCenter/proofGroupReport.php">Proof Group Report</a></li>
                    <li><a href="../ProofReviewCenter/annotationEntry.php">Annotation Entry</a></li>
                    <?php if($User->has_perm('Rex Coordinating')
                             || $User->has_perm('Topps Coordinating')
                             || $User->has_perm('Proof Review')
                             || $User->has_perm('CSR')) { ?>
                        <li><a href="../ProofReviewCenter/AnnotationCenter.php">Annotation Center</a></li>
                    <?php } ?>
                    <li>
                        <!-- <a target="_blank" href="http://toppslicensortemp.rex3.com/licensors/topps_licensors_list.asp">Topps Licensors</a> -->
                        <a target="_blank" href="http://toppscardfactory.rex3.com/toppslicensor/licensors/topps_licensors_list.asp">Topps Licensors</a>
                        <span class="icon">&nbsp;</span>
                        <ul>
                            <!-- <li><a target="_blank" href="http://toppslicensortemp.rex3.com/licensors/topps_licensors_list.asp">Get Licensor Proofs</a></li> -->
                            <li><a target="_blank" href="http://toppscardfactory.rex3.com/toppslicensor/licensors/topps_licensors_list.asp">Get Licensor Proofs</a></li>
                            <!-- <li><a target="_blank" href="http://toppslicensortemp.rex3.com/LicensorImages/SelectLicensors.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Search Licensor Images</a></li> -->
                            <li><a target="_blank" href="http://toppscardfactory.rex3.com/toppslicensor/LicensorImages/SelectLicensors.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Search Licensor Images</a></li>
                            <?php if($User->has_perm('Licensor Management')) { ?><li><a href="../Dashboard/ToppsLicensorsSchedule.php">Licensor Proof Status</a></li><?php } ?>
                        </ul>
                    </li>
                    <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?>
                        <!-- <li><a href="http://toppsproofs.rex3.com/ProofingSelect.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Topps Proofing</a></li> -->
                        <li><a href="http://toppscardfactory.rex3.com/toppsproofs/ProofingSelect.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Topps Proofing</a></li>
                        <!-- <li><a href="http://toppsproofs.rex3.com/FTPforms.asp?SessionID=<?php echo htmlentities(session_id()); ?>">FTP Forms</a></li> -->
                        <li><a href="http://toppscardfactory.rex3.com/toppsproofs/FTPforms.asp?SessionID=<?php echo htmlentities(session_id()); ?>">FTP Forms</a></li>
                    <?php } ?>
                    <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor') || $User->hasRole('Assembly')) { ?>
                        <!-- <li><a href="http://toppsproofs.rex3.com/SelectInk.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Subset Inks</a></li> -->
                        <li><a href="http://toppscardfactory.rex3.com/toppsproofs/SelectInk.asp?SessionID=<?php echo htmlentities(session_id()); ?>">Subset Inks</a></li>
                    <?php } ?>
                    <?php foreach($allDocumentTypes as $allDocumentType) { ?>
                        <li><a href="../ProofReviewCenter/DesignMasterReviewList.php?document_type_id=<?php echo $allDocumentType->id; ?>"><?php echo $allDocumentType->name; ?></a></li>
                    <?php } ?>
                </ul>
            </li>
        <?php } ?>

        <?php if ($User->has_perm('Cropster')) { ?>
            <?php
            $cf2020BaseAppUrl = "https://toppscardfactory.rex3.com/cia/";
            $cf2020ImageAssignment = "{$cf2020BaseAppUrl}image-assignment";
            $cf2020ImageLibrary = "{$cf2020BaseAppUrl}image-library";
            ?>

            <li>
                <a href="<?php echo $cf2020ImageAssignment; ?>">
                    <img src="../images/crop_tool.png"/>
                    Images
                    <span class="icon">&nbsp;</span></a>
                <ul>
                    <li><a href="<?php echo $cf2020ImageAssignment; ?>">Image Assignment</a></li>
                    <li><a href="<?php echo $cf2020ImageLibrary; ?>">Image Library</a></li>

                    <?php if (defined('URL_CROPSTER_TCF_LOGIN')) { ?>
                        <?php $cropsterUrl = URL_CROPSTER_TCF_LOGIN . htmlentities(session_id()); ?>

                        <li><a href="<?php echo $cropsterUrl; ?>"
                               target="_blank" <?php echo ($currentDir == 'Cropster') ? 'class="active"' : ''; ?>>Cropster</a>
                        </li>
                    <?php } ?>
                </ul>
            </li>
        <?php } ?>

        <li><a href="../Dashboard/DashMain.php" <?php echo ($currentDir == 'Dashboard' || $currentFile == 'CreateChecklist.php') ? 'class="active"' : ''; ?>>
            <img src="../images/icons/board.png"/>
            Dashboard
            <span class="icon">&nbsp;</span></a>
            <ul>
                <li><a href="../Dashboard/DashMain.php">Production View</a></li>
	            <?php if($User->has_perm('PCR')) { ?>
		            <li><a href="../ProductChangeRequest/">PCR View</a></li>
	            <?php } ?>
                <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?>
	                <li>
		                <a href="#">Image Views</a>
		                <span class="icon">&nbsp;</span>
		                <ul>
			                <li><a href="../Dashboard/DashMainImageView.php">Image View - Topps</a></li>
			                <li><a href="../Dashboard/SubsetImagesInfo.php">Image View - Rex</a></li>
			                <?php if($User->has_perm('Rex Coordinating') || $User->has_perm('CSR')) { ?>
				                <li><a href="../Dashboard/imagesReceived.php">Images Received</a></li>
			                <?php } ?>
                            <?php if($User->hasRole('Rex Coordinator') || $User->hasRole('Lead Retoucher') || $User->hasRole('Prepress Supervisor')) { ?>
                                <li><a href="../Dashboard/Pickup.php">Pickup Images</a></li>
                            <?php } ?>
		                </ul>
	                </li>
	                <li><a href="../Dashboard/SubsetPickupCardsInfo.php">PU Cards View</a></li>
                    <?php if($User->has_perm('Parallels Outline')) { ?>
                        <li><a href="../Dashboard/ParallelsOutline.php">Card Manufacturing View</a></li>
                    <?php } ?>
                <?php } else { ?>
                    <li><a href="../Dashboard/DashMainImageView.php">Image View</a></li>
                <?php } ?>
                <li><a target="_blank" href="../Dashboard/DashMain_V2.php">Grid View</a></li>
                <li><a href="../Excel_V2/CreateChecklist.php">Checklist</a></li>
                <li><a href="../Dashboard/subjectRelationships.php">Subject Relationships</a></li>
                <li><a href="../Dashboard/projectContacts.php">Project Contacts</a></li>
                <li><a href="../Dashboard/Licensor.php">Licensor</a></li>
                <li><a href="../Dashboard/SellSheet.php">Sales Images</a></li>
            </ul>
        </li>




        <li class="has_mega_menu send_right"><a id="pending_messages" href="../Messaging/messages.php">
            <img src="../images/icons/user_32.png">
            <?php echo $User->getFirstInitialLastName(); ?>
            <span class="icon">&nbsp;</span></a>
            <div class="mega_menu user_top_menu">
                <div class="topps_menu_user_mini">
					<a class="override_menu" href="../Scheduling/milestoneReport.php?from=user">My Tasks</a>
                    <a class="override_menu" href="../Messaging/userPreferences.php">User Settings</a>
                    <a class="override_menu" href="../login/login.php?logout=1">Logout</a>
                </div>
                <h6>Messages assigned to me</h6>
                <div class="top_menu_messages_wrapper">
                    <?php
                        $assigned_messages = $User->getAssignedMessages();
                        if(count($assigned_messages) == 0) {
                            echo "<span style='margin-left: 10px;'>You currently have no messages assigned to you.</span>";
                        } else {
                            foreach($assigned_messages as $msg) {
                                $created_by_user = $msg->get_created_by();
                                $subject_ = $msg->subject;

                                if(strlen($subject_) > 55)
                                    $subject_ = substr($subject_, 0, 55) . '...';

                                echo "<a href=\"../Messaging/message.php?messageId={$msg->id}\"><span class=\"top_menu_message\"><span class='created_by'>{$created_by_user->username}</span>{$subject_}</span></a>";
                            }
                        }
                    ?>
                </div>
            </div>
        </li>
    </ul>
</div>