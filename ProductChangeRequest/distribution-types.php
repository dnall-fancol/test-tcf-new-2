<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrDistTypesT = new PCRDistributionTypes();
$pcrContactsT = new PCRDistributionContacts();
$pcrChangeTypesT = new PCRChangeTypes();
$pcrEmailsT = new PCREmails();

/**
 * @var PCRDistributionType[] $allDistTypes
 */
$allDistTypes = $pcrDistTypesT->fetchAll($pcrDistTypesT->select()->order('name'));

/**
 * @var PCREmail[] $allEmails
 */
$allEmails = $pcrEmailsT->fetchAll($pcrEmailsT->select()->order('name'));

/**
 * @var PCRChangeType[] $allChangeTypes
 */
$allChangeTypes = $pcrChangeTypesT->fetchAll();
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR: Distribution Contacts</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>
        <style>
            .dist-entry {
                margin-top: 50px;
                margin-bottom: 50px;
            }

            .dist-add-contact-entry {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
            }

            .dist-add-contact-entry label, .dist-add-contact-entry input, .dist-add-contact-entry button {
                margin-right: 12px;
            }

            .dist-add-contact-entry input {
                width: 200px;
            }

            #bottom_buttons {
                margin-top: 20px;
            }

            .top-info p {
                font-size: 13px;
            }

            .top-info ul {
                margin-top: 10px;
                list-style-type: circle;
            }

            .top-info ul li {
                margin-left: 25px;
            }

            .add-new-contact-change-type-select {
                width: 200px;
                margin-right: 12px;
            }

            .contacts-list {
                display: block;
                height: 300px;
                overflow: auto;
                background-color: white;
                margin-top: 10px;
            }

            .contacts-list thead tr th {
                position: sticky;
                top: 0;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div>
                <h5>PCR Distribution Contacts</h5>
            </div>
            <div class="top-info">
                <p>
                    Add contacts to each distribution email.
                </p>
                <p>
                    For contacts, enter either an email address or a project user identifier. Valid identifiers are:
                </p>
                <ul>
                    <?php foreach ($pcrContactsT->acceptableProjectContacts() as $acceptableProjectContact) { ?>
                        <li><?php echo $acceptableProjectContact; ?></li>
                    <?php } ?>
                </ul>
            </div>
            <div>
                <?php foreach ($allDistTypes as $distType) { ?>
                    <?php foreach ($allEmails as $allEmail) { ?>
                        <div class="dist-entry"
                             data-distribution-id="<?php echo $distType->id; ?>"
                             data-email-id="<?php echo $allEmail->id; ?>">
                            <div>
                                <h3><?php echo $distType->name; ?> - <?php echo $allEmail->name; ?> Email</h3>
                            </div>
                            <div class="dist-add-contact-entry">
                                <input type="text" class="add-new-contact-input"
                                       placeholder="Add email or project identifier"/>

                                <select class="add-new-contact-change-type-select">
                                    <option value="">All Change Types</option>

                                    <?php foreach ($allChangeTypes as $changeType) { ?>
                                        <option value="<?php echo $changeType->id; ?>"><?php echo $changeType->name; ?></option>
                                    <?php } ?>
                                </select>

                                <button class="add-new-contact">Add Contact</button>
                            </div>
                            <div>
                                <table class="contacts-list">
                                    <thead>
                                    <tr>
                                        <th></th>
                                        <th>Contact</th>
                                        <th>Change Type</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $deContacts = $pcrContactsT->fetchAllByDistributionTypeIdAndEmail($distType->id, $allEmail->id);
                                    ?>
                                    <?php foreach ($deContacts as $contact) { ?>
                                        <tr class="contact-row" data-contact-id="<?php echo $contact->id; ?>">
                                            <td><input type="checkbox" class="contact-chk"/></td>
                                            <td><?php echo $contact->contact; ?></td>
                                            <td>
                                                <?php
                                                if ($contactChangeType = $contact->changeType()) {
                                                    echo $contactChangeType->name;
                                                } else {
                                                    echo 'All';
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
                <?php } ?>
            </div>
            <div id="bottom_buttons">
                <button id="remove_selected_contacts">Remove Selected Contacts</button>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#remove_selected_contacts').click(function () {
                let contactIds = []

                $('.contact-chk:checked').each(function () {
                    let chk = $(this)
                    let rw = chk.closest('.contact-row')
                    let id = rw.data('contact-id')
                    if (id) {
                        contactIds.push(id)
                    }
                })

                if (contactIds.length) {
                    $.post(
                        'distribution-contact-delete.php',
                        {
                            'contactIds': contactIds,
                        },
                        function () {
                            window.location.reload()
                        }
                    )
                } else {
                    alert('No contact rows selected.')
                }
            })

            $('.add-new-contact').click(function () {
                let $btn = $(this)
                let $entry = $btn.closest('.dist-add-contact-entry')
                let $distEntry = $btn.closest('.dist-entry')
                let distId = $distEntry.data('distribution-id')
                let emailId = $distEntry.data('email-id')
                let $input = $entry.find('.add-new-contact-input')
                let $changeTypeInput = $entry.find('.add-new-contact-change-type-select')
                let contactInfo = $input.val().trim()
                let changeTypeId = +$changeTypeInput.val()

                if (contactInfo) {
                    $.post(
                        'distribution-contact-add.php',
                        {
                            'distId': distId,
                            'emailId': emailId,
                            'contactInfo': contactInfo,
                            'changeTypeId': changeTypeId,
                        },
                        function (res) {
                            if (!res) {
                                alert("Error adding contact.")
                            } else if (res.hasOwnProperty('error') && res.error) {
                                alert(res.message)
                            }

                            window.location.reload()
                        },
                        'json'
                    )
                } else {
                    alert("No contact info provided.")
                }
            })
        });
    </script>
<?php include('../includes/footer.php'); ?>