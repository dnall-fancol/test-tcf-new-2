<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');

if (!$User->hasRole('System Administrator')
    && !$User->hasRole('Rex Coordinator')
    && !$User->hasRole('Prepress Supervisor')) {
    die('Insufficient permissions to view page.');
}

$contactListsT = new ContactLists();
$globalRecipientsT = new ContactListGlobalRecipients();
$contactListSearch = null;
$focusContactListId = null;
$contactListsQ = $contactListsT->select()->order('name');

if (!empty($_GET['contactListSearch'])) {
    $contactListSearch = trim($_GET['contactListSearch']);

    if ($contactListSearch) {
        $contactListsQ->where('name LIKE ?', "%{$contactListSearch}%");

        for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) {
            $contactListsQ->orWhere("keyword_$i LIKE ?", "%{$contactListSearch}%");
        }
    }
}

if (!empty($_GET['focusContactListId'])) {
    $focusContactListId = (int)$_GET['focusContactListId'];
}

/**
 * @var ContactList[] $contactLists
 */
$contactLists = $contactListsT->fetchAll($contactListsQ);

/**
 * @var ContactListGlobalRecipient[] $globalRecipients
 */
$globalRecipients = $globalRecipientsT->fetchAll($globalRecipientsT->select()->order('contactable'));

$defaultAcceptableProjectContacts = ContactLists::defaultAcceptableProjectContacts();
sort($defaultAcceptableProjectContacts);
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Contact Lists: Manage</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/manage.css?v2=2"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5>Manage Contact Lists</h5>
            </div>
            <div class="add-contact-list-form">
                <div>
                    <h6>Create New Contact List</h6>
                </div>

                <div class="add-contact-list-form-group">
                    <input type="text" class="add-contact-list-name" id="list_name"
                           placeholder="Contact List Name"/>
                </div>

                <div class="add-contact-list-form-group">
                    <?php for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) { ?>
                        <input type="text" class="keyword" id="keyword_<?php echo $i; ?>"
                               placeholder="Keyword <?php echo $i; ?>"/>

                        <?php if ($i % 2 === 0) echo "<br/>"; ?>
                    <?php } ?>
                </div>

                <div class="add-contact-list-form-group">
                    <textarea class="add-contact-list-description" id="description"
                              placeholder="Optional Description/Instructions"></textarea>
                </div>

                <div class="add-contact-list-form-group">
                    <button id="add-contact-list">Create Contact List</button>
                </div>
            </div>
            <div class="top-info">
                <p class="acceptable-project-contact-list-header">
                    For recipients, enter either an email address or a project user identifier. Valid project user
                    identifiers are:
                </p>
                <p>
                    <?php foreach ($defaultAcceptableProjectContacts as $acceptableProjectContact) { ?>
                        <span class="acceptable-project-contact-list"><?php echo $acceptableProjectContact; ?></span>
                    <?php } ?>
                </p>
                <p class="acceptable-project-contact-list-header">
                    Global recipients are (message dev to update this list):
                </p>
                <p>
                    <?php foreach ($globalRecipients as $globalRecipient) { ?>
                        <span class="acceptable-project-contact-list">
                            <span class="recipient-project-manager-flag"><?php echo $globalRecipient->contactable; ?></span>
                        </span>
                    <?php } ?>
                </p>
            </div>
            <form class="filter-form" action="manage.php" method="get">
                <label for="contactListSearch">Find List</label>

                <input type="text" id="contactListSearch" name="contactListSearch"
                       value="<?php if ($contactListSearch) echo $contactListSearch; ?>"
                       placeholder="Contact List Name/Keyword"/>

                <input type="submit" value="Search"/>
            </form>
            <div class="clearfix"></div>
            <div class="contact-list-entry-container">
                <?php foreach ($contactLists as $contactList) { ?>
                    <div class="contact-list-entry" data-contact-list-id="<?php echo $contactList->id; ?>"
                         id="contact_list_<?php echo $contactList->id; ?>">
                        <div class="contact-list-entry-header">
                            <h3><?php echo $contactList->name; ?></h3>
                        </div>
                        <div class="recipients-header"><h4>Recipients</h4></div>
                        <div class="add-recipient-form">
                            <input type="text" class="add-recipient-input"
                                   placeholder="New email or project identifier"/>

                            <button class="add-recipient">Add Recipient</button>
                        </div>
                        <div class="recipients-wrap">
                            <table class="recipients-list">
                                <tbody>
                                <?php foreach ($contactList->recipients() as $recipient) { ?>
                                    <tr class="recipient-row" data-recipient-id="<?php echo $recipient->id; ?>">
                                        <td><?php echo $recipient->contactable; ?></td>
                                        <td>
                                            <button class="remove-recipient-button">Remove</button>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="keywords-header"><h4>Keywords</h4></div>
                        <div class="add-keyword-form">
                            <input type="text" class="add-keyword-input"
                                   placeholder="New keyword"/>

                            <button class="add-keyword">Add Keyword</button>
                        </div>
                        <div class="keywords-wrap">
                            <table class="keywords-list">
                                <tbody>
                                <?php for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) { ?>
                                    <?php $keyword = $contactList->getKeyword($i) ?>

                                    <?php if (!empty($keyword)) { ?>
                                        <tr class="keyword-row" data-keyword-id="keyword_<?php echo $i; ?>">
                                            <td><?php echo $keyword; ?></td>
                                            <td>
                                                <button class="remove-keyword-button">Remove</button>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="description-header"><h4>Description</h4></div>
                        <div class="contact-list-entry-description">
                            <textarea
                                    class="contact-list-entry-description-input"><?php echo $contactList->description; ?></textarea>
                        </div>
                        <div class="settings-header"><h4>Settings</h4></div>
                        <div class="contact-list-entry-include-globals">
                            <input type="checkbox" class="include-globals-chk"
                                <?php if ($contactList->include_globals) echo 'checked'; ?>/>

                            Include Global Recipients
                        </div>
                        <div class="contact-list-entry-include-edr-team">
                            <input type="checkbox" class="include-edr-team-chk"
                                <?php if ($contactList->include_edr_team) echo 'checked'; ?>/>

                            Include EDR Team
                        </div>
                        <div class="contact-list-entry-include-editorial-team">
                            <input type="checkbox" class="include-editorial-team-chk"
                                <?php if ($contactList->include_editorial_team) echo 'checked'; ?>/>

                            Include Editorial Team
                        </div>
                        <div>
                            <button class="remove-contact-list-button">Remove</button>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">
        let numKeywords = <?php echo ContactLists::$NUM_KEYWORDS; ?>;
        let contactListSearch = <?php echo json_encode($contactListSearch); ?>;
        let focusContactListId = <?php echo json_encode($focusContactListId); ?>;
    </script>

    <script type="text/javascript" src="js/manage.js?v2=2"></script>
<?php include('../includes/footer.php'); ?>