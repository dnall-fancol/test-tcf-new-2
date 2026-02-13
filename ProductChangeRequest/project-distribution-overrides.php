<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrDistTypesT = new PCRDistributionTypes();
$projectsT = new Projects();

/**
 * @var PCRDistributionType[] $allDistTypes
 */
$allDistTypes = $pcrDistTypesT->fetchAll($pcrDistTypesT->select()->order('name'));

$allProjects = $projectsT->fetchAll(
    $projectsT->select()
        ->setIntegrityCheck(false)
        ->from(array('pr' => 'projects'))
        ->joinLeft(array('ov' => 'pcr_project_distribution_overrides'), 'pr.id = ov.project_id', array())
        ->where('pr.active = 1')
        ->where('pr.shipped_product = 0')
        ->where('ov.id IS NULL')
        ->order(array('pr.code'))
);
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>PCR: Assign Project To Distribution Type</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="../css/product_change_request.css"/>
        <style>
            .dist-entry {
                margin-top: 50px;
                margin-bottom: 50px;
            }

            .contacts-list {
                width: auto;
                margin-top: 10px;
                margin-bottom: 10px;
            }

            .dist-add-contact-entry {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
            }

            .dist-add-contact-entry label, .dist-add-contact-entry select, .dist-add-contact-entry button {
                margin-right: 12px;
            }

            #bottom_buttons {
                margin-top: 80px;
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
                <h5>PCR Assign Project To Distribution Type</h5>
                <p>
                    By default projects in the NASE division always use the NASE distribution.
                </p>
                <p>
                    TEL division projects use the TEL distribution EXCEPT when the project code begins with a T, and
                    then it will use the TEL Unstaged distribution.
                </p>
                <p>
                    Use this page to override a projects default distribution type to another if the above rules are not
                    enough.
                </p>
            </div>
            <div>
                <?php foreach ($allDistTypes as $distType) { ?>
                    <div class="dist-entry" data-distribution-id="<?php echo $distType->id; ?>">
                        <div>
                            <h3><?php echo $distType->name; ?></h3>
                        </div>
                        <div class="dist-add-contact-entry">
                            <label>Select a project to move to <?php echo $distType->name; ?>.</label>
                            <select name="add-new-contact-input" class="add-new-contact-input">
                                <option value=""></option>

                                <?php foreach ($allProjects as $allProject) { ?>
                                    <?php
                                    $allProjDistType = detectProjectDistributionType($allProject);
                                    if ($allProjDistType && $allProjDistType->id === $distType->id) {
                                        continue;
                                    }
                                    ?>
                                    <option value="<?php echo $allProject->id; ?>">
                                        <?php echo $allProject->code; ?>
                                        (<?php
                                        if ($allProjDistType) {
                                            echo $allProjDistType->name;
                                        }
                                        ?>)
                                    </option>
                                <?php } ?>
                            </select>
                            <button class="add-new-contact">Add Override</button>
                        </div>
                        <div>
                            <table class="contacts-list">
                                <thead>
                                <tr>
                                    <th></th>
                                    <th>Project</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($distType->overrides() as $override) { ?>
                                    <tr class="contact-row" data-override-id="<?php echo $override->id; ?>">
                                        <td><input type="checkbox" class="contact-chk"/></td>
                                        <td><?php echo $override->project()->code; ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div id="bottom_buttons">
                <button id="remove_selected_contacts">Remove Selected Overrides</button>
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
                    let id = rw.data('override-id')
                    if (id) {
                        contactIds.push(id)
                    }
                })

                if (contactIds.length) {
                    $.post(
                        'distribution-override-delete.php',
                        {
                            'overrideIds': contactIds,
                        },
                        function () {
                            window.location.reload()
                        }
                    )
                } else {
                    alert('No override rows selected.')
                }
            })

            $('.add-new-contact').click(function () {
                let $btn = $(this)
                let $entry = $btn.closest('.dist-add-contact-entry')
                let $distEntry = $btn.closest('.dist-entry')
                let distId = $distEntry.data('distribution-id')
                let $input = $entry.find('.add-new-contact-input')
                let contactInfo = +$input.val()

                if (contactInfo) {
                    $.post(
                        'distribution-override-add.php',
                        {
                            'distId': distId,
                            'projectId': contactInfo,
                        },
                        function (res) {
                            if (!res) {
                                alert("Error adding override.")
                            } else if (res.hasOwnProperty('error') && res.error) {
                                alert(res.message)
                            }

                            window.location.reload()
                        },
                        'json'
                    )
                } else {
                    alert("No project selected.")
                }
            })
        });
    </script>
<?php include('../includes/footer.php'); ?>