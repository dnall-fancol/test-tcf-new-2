<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');

$globalRecipientsT = new ContactListGlobalRecipients();
$contactListsT = new ContactLists();
$contactListsQ = $contactListsT->select()->order('name');
$project = null;
$contactListSearch = null;

if (!empty($_GET['projectCode'])) {
    $projectCode = trim($_GET['projectCode']);

    if ($projectCode) {
        $projectT = new Projects();
        $project = $projectT->fetchByCode($projectCode);
    }
}

if (!$project
    && !empty($_GET['projectId'])
    && is_numeric($_GET['projectId'])) {
    $projectId = (int)$_GET['projectId'];

    if ($projectId) {
        $projectT = new Projects();
        $project = $projectT->fetchById($projectId);
    }
}

if (!empty($_GET['contactListSearch'])) {
    $contactListSearch = trim($_GET['contactListSearch']);

    if ($contactListSearch) {
        $contactListsQ->where('name LIKE ?', "%{$contactListSearch}%");

        for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) {
            $contactListsQ->orWhere("keyword_$i LIKE ?", "%{$contactListSearch}%");
        }
    }
}

/**
 * @var ContactList[] $contactLists
 */
$contactLists = $contactListsT->fetchAll($contactListsQ);

/**
 * @var ContactListGlobalRecipient[] $globalRecipients
 */
$globalRecipients = $globalRecipientsT->fetchAll($globalRecipientsT->select()->order('contactable'));
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Contact Lists: List</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/index.css?v6=6"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <form class="filter-form" action="index.php" method="get">
                <div class="filter-form-group">
                    <h5>Contact Lists</h5>
                    <div class="download-email-instructions">
                        <a href="email_instructions.pdf" target="_blank" title="Download email instructions document">
                            <img src="../images/download_pdf.png" alt="Download email instructions document"/>
                        </a>
                    </div>
                </div>

                <div class="filter-form-group">
                    <label for="projectCode">Project Code</label>

                    <input type="text" id="projectCode" name="projectCode"
                           value="<?php if ($project) echo $project->code; ?>"
                           placeholder="Project Code"/>
                </div>

                <div class="filter-form-group">
                    <label for="contactListSearch">Find List</label>

                    <input type="text" id="contactListSearch" name="contactListSearch"
                           value="<?php if ($contactListSearch) echo $contactListSearch; ?>"
                           placeholder="Contact List Name/Keyword"/>
                </div>

                <div class="filter-form-group">
                    <input type="submit" value="Submit"/>
                </div>
            </form>
            <div class="clearfix"></div>
            <div class="contact-lists">
                <?php
                $extraDescriptionAllLists = "&lt;b&gt;FOR ESCALATIONS NEEDS&lt;/b&gt;: manually add this email: DL-PPEscalation@collectfanatics.com";
                ?>

                <?php foreach ($contactLists as $contactList) { ?>
                    <div class="contact-list-entry" data-contact-list-id="<?php echo $contactList->id; ?>">
                        <div class="contact-list-entry-header">
                            <h3>
                                <?php echo $contactList->name; ?>
                                <span class="copy-contact-list-recipients">Copy Contacts</span>
                            </h3>
                            <?php if (count($contactList->keywords())) { ?>
                                <p class="contact-list-keywords-list">
                                    Keywords: <?php echo $contactList->getKeywordsAsString(); ?></p>
                            <?php } ?>
                        </div>
                        <div class="contact-list-entry-description">
                            <?php if ($contactList->description) { ?>
                                <p><?php echo nl2br(html_entity_decode(trim($contactList->description))); ?></p>
                            <?php } ?>

                            <?php if ($extraDescriptionAllLists) { ?>
                                <p><?php echo nl2br(html_entity_decode(trim($extraDescriptionAllLists))); ?></p>
                            <?php } ?>
                        </div>
                        <div>
                            <table class="recipients-list">
                                <tbody>
                                <?php
                                $mergedRecipients = array();

                                foreach ($contactList->recipients() as $recipient) {
                                    $clReqEmail = $recipient->getEmailAddress($project);
                                    $clRecUnq = ($clReqEmail) ? $clReqEmail : $recipient->contactable;

                                    if (!isset($mergedRecipients[$clRecUnq]) && (!$project || $clReqEmail)) {
                                        $mergedRecipients[$clRecUnq] = $recipient;
                                    }

                                    if ($recipient->contactable === 'subject_list_editor' && $project) {
                                        $editorialTeam = new CLProjectCategoryTeams('Editorial', $project, array('Managing', 'Supervising'));

                                        foreach ($editorialTeam->getRecipients() as $editorialTeamRecipient) {
                                            $editorialTeamEmail = $editorialTeamRecipient->getEmailAddress($project);

                                            if (!isset($mergedRecipients[$editorialTeamEmail])) {
                                                $mergedRecipients[$editorialTeamEmail] = $editorialTeamRecipient;
                                            }
                                        }
                                    }
                                }

                                if ($contactList->include_globals) {
                                    foreach ($globalRecipients as $globalRecipient) {
                                        $globalEmailAddress = $globalRecipient->getEmailAddress($project);
                                        $clGlUnq = ($globalEmailAddress) ? $globalEmailAddress : $globalRecipient->contactable;

                                        if (!isset($mergedRecipients[$clGlUnq]) && (!$project || $globalEmailAddress)) {
                                            $mergedRecipients[$clGlUnq] = $globalRecipient;
                                        }
                                    }
                                }

                                if ($contactList->include_edr_team) {
                                    $edrTeam = new CLTeams('EDR');

                                    foreach ($edrTeam->getRecipients() as $edrTeamRecipient) {
                                        $edrTeamEmail = $edrTeamRecipient->getEmailAddress($project);

                                        if (!isset($mergedRecipients[$edrTeamEmail])) {
                                            $mergedRecipients[$edrTeamEmail] = $edrTeamRecipient;
                                        }
                                    }
                                }

                                if ($contactList->include_editorial_team) {
                                    if ($project) {
                                        $editorialTeam = new CLProjectCategoryTeams('Editorial', $project);

                                        foreach ($editorialTeam->getRecipients() as $editorialTeamRecipient) {
                                            $editorialTeamEmail = $editorialTeamRecipient->getEmailAddress($project);

                                            if (!isset($mergedRecipients[$editorialTeamEmail])) {
                                                $mergedRecipients[$editorialTeamEmail] = $editorialTeamRecipient;
                                            }
                                        }
                                    } else {
                                        $mergedRecipients['Editorial'] = new CLTeamRecipient('', 'Editorial');
                                    }
                                }

                                ksort($mergedRecipients);
                                /*
                                $escalationRecipient = new CLGeneralEmailRecipient('DL-PPEscalation@collectfanatics.com', false);
                                array_unshift($mergedRecipients, $escalationRecipient);
                                */
                                ?>
                                <?php foreach ($mergedRecipients as $recipient) { ?>
                                    <?php
                                    $recEmailAddress = $recipient->getEmailAddress($project);
                                    ?>
                                    <tr class="recipient-row"
                                        data-recipient-email="<?php echo $recEmailAddress; ?>">
                                        <td>
                                            <?php
                                            $recContactableType = $recipient->getContactableType();
                                            $recDescription = $recipient->getDescription();

                                            if ($recDescription) {
                                                echo "<span class='recipient-description-flag'>{$recDescription}</span>";
                                            }

                                            if ($recContactableType === ContactableTypeEnum::Email) {
                                                if ($recEmailAddress) {
                                                    echo $recEmailAddress;
                                                } else {
                                                    echo "<span class='recipient-project-manager-flag'>" . $recipient->contactable . "</span>";
                                                }
                                            } else if ($recContactableType === ContactableTypeEnum::Team) {
                                                echo "<span class='recipient-project-manager-flag'>" . $recipient->getTeam() . "</span>";

                                                if ($recEmailAddress) {
                                                    echo $recEmailAddress;
                                                }
                                            } else if ($recContactableType === ContactableTypeEnum::ProjectManager) {
                                                if ($project && $recEmailAddress) {
                                                    echo "<span class='recipient-project-manager-flag'>" . ContactListGlobalRecipient::convertContactableProjectManagerToShort($recipient->contactable) . "</span>";
                                                    echo $recEmailAddress;
                                                } else {
                                                    echo "<span class='recipient-project-manager-flag'>" . ContactListGlobalRecipient::convertContactableProjectManagerToReadable($recipient->contactable) . "</span>";
                                                }
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="js/index.js?v3=3"></script>
<?php include('../includes/footer.php'); ?>