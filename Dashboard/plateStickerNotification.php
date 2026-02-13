<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SubsetPlateStickerNotifications.php');
require_once('../includes/class.SubsetPlateStickerAttachments.php');

$usersTable = new Users();
$projectsTable = new Projects();
$subsetsTable = new Subsets();
$sStickerNotificationsTable = new SubsetPlateStickerNotifications();
$sStickerAttachmentsTable = new SubsetPlateStickerAttachments();

if (empty($_GET['projectId'])) {
    die('Please provide a projectId.');
}

$project = $projectsTable->fetchById((int)$_GET['projectId']);

if (!$project) {
    die('Project could not be found.');
}

$subsetsWithStickers = $project->getSubsetsWithStickers();

$defaultUsersToSendTo = array();
$organizedDefaultUsersToSendTo = array();

if ($project->production_coordinator_topps) {
    $defaultUsersToSendTo[] = $usersTable->fetchById($project->production_coordinator_topps);
}

if ($project->project_manager_topps) {
    $defaultUsersToSendTo[] = $usersTable->fetchById($project->project_manager_topps);
}

if ($project->associate_project_manager) {
    $defaultUsersToSendTo[] = $usersTable->fetchById($project->associate_project_manager);
}

if ($project->production_coordinator) {
    $defaultUsersToSendTo[] = $usersTable->fetchById($project->production_coordinator);
}

if (!$project->is_test_project) {
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('rmelley');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('mbuensuceso');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('dnall');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('fcisneros');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('jtorres');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('mmcgowan');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('cmarrero');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('Zbrooks');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('agroner');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('Kford');
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('rloffredo');
    //$defaultUsersToSendTo[] = $usersTable->fetchByUserName('dfumagalli');
    //$defaultUsersToSendTo[] = $usersTable->fetchByUserName('chaworth');
} else {
    $defaultUsersToSendTo[] = $usersTable->fetchByUserName('krio');
}

foreach ($defaultUsersToSendTo as $defaultUserToSendTo) {
    if ($defaultUserToSendTo) {
        $organizedDefaultUsersToSendTo[$defaultUserToSendTo->id] = $defaultUserToSendTo->toArray();
    }
}

$defaultUsersToSendTo = array_merge($organizedDefaultUsersToSendTo); // re-index
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
        <title>TCF :: Plate Stickers</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../script/json2.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>

        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>

        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <style type="text/css">
            #main_content, #content {
                width: 99% !important;
            }

            #top_nav {
                width: 99.8%;
            }

            div#project_info h5 {
                display: inline;
                text-decoration: underline;
            }

            div#project_info span#project_code {
                font-size: 14px;
                font-weight: 900;
                margin-left: 10px;
            }

            span.item-created-display, span.item-user {
                font-weight: 900;
                font-size: 10px;
            }

            span.item-title, span.item-user {
                margin-left: 12px;
            }

            a.more-items {
                float: right;
                font-size: 10px;
            }

            tr.not-ready-sticker-production {
                opacity: .75;
            }

            #fancybox-inner label {
                font-size: 12px;
                margin-bottom: 5px;
                font-family: Arial, Helvetica;
                margin-top: 10px !important;
            }

            #fancybox-inner div {
                margin-top: 8px;
                margin-bottom: 8px;
            }

            #fancybox-inner #popup-attachments-wrap div, #fancybox-inner #popup-users-wrap div {
                margin-top: 3px;
                margin-bottom: 3px;
            }

            #fancybox-inner #popup-attachments-wrap, #fancybox-inner #popup-users-wrap {
                margin-top: 15px;
                margin-bottom: 5px;
            }

            #notify_send {
                margin-top: 15px;
            }

            input, textarea {
                font-size: 11px !important;
                font-weight: 300 !important;
                padding: 3px !important;
            }

            #sticker_main_subset a {
                color: #067EBD;
                text-decoration: underline;
            }

            #sticker_main_subset a:hover {
                text-decoration: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="project_info">
                <h5>Printing Plate Stickers</h5>
                <span id="project_code"><?php echo $project['code']; ?></span>
            </div>
            <table id="sticker_main_subset">
                <thead>
                <tr>
                    <th>Subset</th>
                    <?php if ($User->is_rex_user()) { ?>
                        <th>Upload</th><?php } ?>
                    <th>Attachments</th>
                    <?php if ($User->is_rex_user()) { ?>
                        <th>Notify</th>
                        <th>Notifications</th>
                        <th>Total Hours</th>
                    <?php } ?>
                </tr>
                </thead>
                <tbody>
                <?php
                foreach ($subsetsWithStickers as $subsetsWithSticker) {
                    $totalHours = 0;
                    $rowClasses = array('subsetWithStickerRow');
                    if (!$subsetsWithSticker->isReadyForStickerProduction()) {
                        $rowClasses[] = 'not-ready-sticker-production';
                    }
                    echo "<tr id='subsetrowstickersid_{$subsetsWithSticker['id']}' class='" . implode(', ', $rowClasses) . "'>";
                    echo "<td>{$subsetsWithSticker['name']}</td>";
                    if ($User->is_rex_user()) {
                        ?>
                        <td>
                            <form action="_plateStickerUploader.php" method="post" enctype="multipart/form-data">
                                <input type="file"
                                       name="Filedata"
                                       id="file_upload_<?php echo $subsetsWithSticker['id']; ?>"/>

                                <input type="hidden" name="subset_id" value="<?php echo $subsetsWithSticker['id']; ?>">
                                <input type="hidden" name="created_by_user_id" value="<?php echo $User->id; ?>">

                                <input type="submit" name="submit" value="Upload">
                            </form>
                        </td>
                        <?php
                    }
                    echo "<td class='attachments item-wrap-wrap'>";
                    $attachments = $subsetsWithSticker->getAllPlateStickerAttachments();
                    $attachmentI = 0;

                    foreach ($attachments as $attachment) {
                        echo "<div id='attachmentid_{$attachment['id']}' class='subset-item-wrap'>";
                        echo "<span class='item-created-display'>{$attachment->getCreatedDisplay()}</span>";
                        echo "<span class='item-user'>{$attachment->findParentRow('Users')->getFirstInitialLastName()}</span>";
                        echo "<span class='item-title'><a target='_blank' href='{$attachment->getFileDownloadHREF()}'>{$attachment->name_uploaded}</a></span>";
                        if ($attachmentI === 0 && count($attachments) > 1) {
                            echo "<a class='more-items' href='#'>More</a>";
                        }
                        echo "</div>";
                        $attachmentI++;
                    }

                    echo "</td>";

                    if ($User->is_rex_user()) {
                        echo "<td><a class='notify-sickers' href='#'>Notify</a></td>";

                        echo "<td class='notifications item-wrap-wrap'>";
                        $notifications = $subsetsWithSticker->getAllPlateStickerNotifications();
                        $notificationI = 0;

                        foreach ($notifications as $notification) {
                            echo "<div class='subset-item-wrap'>";
                            echo "<span class='item-created-display'>{$notification->getCreatedDisplay()}</span>";
                            echo "<span class='item-user'>{$notification->findParentRow('Users')->getFirstInitialLastName()}</span>";
                            echo "<span class='item-title'>";
                            echo "<b>Hours:</b> {$notification->hours}";
                            if ($notification->note) {
                                echo "<b style='margin-left: 12px;'>Note:</b> {$notification->note}";
                            }
                            echo "</span>";
                            if ($notificationI === 0 && count($notifications) > 1) {
                                echo "<a class='more-items' href='#'>More</a>";
                            }
                            echo "</div>";
                            $notificationI++;
                            $totalHours += $notification->hours;
                        }

                        echo "</td>";
                        echo "<td>{$totalHours}</td>";
                    }
                    echo "</tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
    <script type="text/javascript">
        var defaultUsersToSendTo = <?php echo json_encode($defaultUsersToSendTo); ?>;

        $(document).ready(function () {
            $('.more-items').click(function () {
                var thatMoreItems = $(this);
                var itemWrapWrap = thatMoreItems.closest('.item-wrap-wrap');
                var subsetItemWraps = itemWrapWrap.find('.subset-item-wrap');
                if (thatMoreItems.text() === 'More') {
                    subsetItemWraps.show();
                    thatMoreItems.text('Less');
                } else {
                    subsetItemWraps.not(':first-child').hide();
                    thatMoreItems.text('More');
                }
            });

            $('.notify-sickers').click(function () {
                var thatButton = $(this);
                var thatRow = thatButton.closest('tr');
                var subsetId = thatRow.attr('id').split('_').pop();

                var popup_html = $('<div></div>');

                popup_html.append('<div><label>Hours</label><input type="text" id="hours_notify" /></div>');
                popup_html.append('<div><label>Note</label><textarea id="note_notify" /></div>');

                var attachmentsWrap = thatRow.find('td.attachments');
                var attachmentItems = attachmentsWrap.find('div.subset-item-wrap');

                if (attachmentItems.length < 1) {
                    alert('Notifications cannot be sent until attachments are made.');
                    return;
                }

                var attachmentsPopupWrap = $('<div id="popup-attachments-wrap"/>');
                if (attachmentItems.length > 0) {
                    var attachI = 0;
                    attachmentsPopupWrap.append('<span style="font-weight: 900; margin-bottom: 5px;">Select Attachments</span>');
                    attachmentItems.each(function () {
                        var attachmentItem = $(this);
                        var itemDiv = $('<div/>');
                        var checked = (attachI === 0) ? 'checked="checked"' : '';

                        itemDiv.append('<input ' + checked + ' type="checkbox" class="attachmentChk" id="attachmentchkid_' + attachmentItem.attr('id').split('_').pop() + '" />');
                        var clonedItem = $(attachmentItem.html());
                        itemDiv.append(clonedItem);
                        itemDiv.find('.more-items').remove();

                        attachmentsPopupWrap.append(itemDiv);
                        attachI++;
                    });
                }
                popup_html.append(attachmentsPopupWrap);

                var usersPopupWrap = $('<div id="popup-users-wrap"/>');
                usersPopupWrap.append('<span style="font-weight: 900; margin-bottom: 5px;">Select Recipients <input type="text" style="margin-left: 10px;" id="notify_add_email" /></span>');
                $.each(defaultUsersToSendTo, function () {
                    var itemDiv = $('<div/>');
                    itemDiv.append('<input checked="checked" type="checkbox" class="userChk" id="userchkid_' + this.id + '" />');
                    itemDiv.append('<span>' + this.first_name + ' ' + this.last_name + '</span>');
                    usersPopupWrap.append(itemDiv);
                });
                popup_html.append(usersPopupWrap);

                popup_html.append('<input type="hidden" id="subset_id_notify" value="' + subsetId + '" />');
                popup_html.append('<button id="notify_send">Notify</button>');

                $.fancybox(popup_html.html(), {
                    'autoDimensions': false,
                    'width': 500,
                    'height': 550
                });
            });

            $('#notify_add_email').live('keypress', function (e) {
                if (e.which == 13) {
                    var email = $.trim($(this).val());
                    if (email && email.indexOf('@') !== -1 && email.length > 4) {
                        var usersPopupWrap = $('#popup-users-wrap');
                        var itemDiv = $('<div/>');
                        itemDiv.append('<input checked="checked" type="checkbox" class="userChk" />');
                        itemDiv.append('<span>' + email + '</span>');
                        usersPopupWrap.append(itemDiv);
                    }
                }
            });

            $('#notify_send').live('click', function () {
                var sendButton = $(this);
                sendButton.attr('disabled', 'disabled');

                var notify = {};
                notify.subset_id = $('#subset_id_notify').val();
                notify.hours = $.trim($('#hours_notify').val());
                notify.note = $.trim($('#note_notify').val());
                notify.created_by_user_id = <?php echo $User->id; ?>;
                notify.attachments = [];
                notify.users = [];

                $('#popup-attachments-wrap').find('.attachmentChk:checked').each(function () {
                    notify.attachments.push($(this).attr('id').split('_').pop());
                });

                $('#popup-users-wrap').find('.userChk:checked').each(function () {
                    var that = $(this);
                    var id = that.attr('id');
                    if (id) {
                        id = id.split('_').pop();
                    } else {
                        id = that.parent().find('span').first().text();
                    }
                    notify.users.push(id);
                });

                var errors = [];

                if (notify.hours === '' || isNaN(parseFloat(notify.hours)) || parseFloat(notify.hours) < 0) {
                    errors.push('Please enter a number in the hours field.');
                } else {
                    notify.hours = parseFloat(notify.hours);
                }

                if (notify.attachments.length < 1) {
                    errors.push('Please select attachments before sending.');
                }

                if (notify.users.length < 1) {
                    errors.push('Please select recipients before sending.');
                }

                if (errors.length > 0) {
                    alert(errors.join('\n'));
                    sendButton.attr('disabled', false);
                    return;
                }

                $.ajax({
                    type: "POST",
                    url: "_plateStickerHandler.php",
                    data: "addNotification=" + encodeURI(JSON.stringify(notify)),
                    dataType: "text",
                    success: function (data) {
                        location.reload();
                    }
                });
            });

            $('.item-wrap-wrap').each(function () {
                var thatItemWrapWrap = $(this);
                thatItemWrapWrap.find('.subset-item-wrap:not(:first)').hide();
            });
        });
    </script>
<?php include('../includes/footer.php'); ?>