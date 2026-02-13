<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ImpositionShipContacts.php');

$impositionShippedContactsT = new ImpositionShipContacts();

if(isset($_POST['create']) || isset($_POST['delete']))
{
    if(isset($_POST['create']))
    {
        if(!$impositionShippedContactsT->fetchByEmail($_POST['email']))
        {
            if(filter_var($_POST['email'], FILTER_VALIDATE_EMAIL))
            {
                $newId = $impositionShippedContactsT->insert(
                    array(
                        'email' => $_POST['email']
                    )
                );
                $newSub = $impositionShippedContactsT->fetchById($newId);
                echo json_encode($newSub->toArray());
            }
            else
            {
                echo json_encode(array('error' => 1, 'message' => "Email {$_POST['email']} is not a valid email address."));
            }
        }
        else
        {
            echo json_encode(array('error' => 1, 'message' => "Email {$_POST['email']} already exists"));
        }
        exit();
    }
    else if(isset($_POST['delete']))
    {
        $delSub = $impositionShippedContactsT->fetchById($_POST['delete']);
        if($delSub) $delSub->delete();
        exit();
    }
}
else if(isset($_GET['find']))
{
    $results = $impositionShippedContactsT->find($_GET['email']);
    echo json_encode($results->toArray());
    exit();
}
else if(isset($_GET['fetchAll']))
{
    $results = $impositionShippedContactsT->fetchAll();
    echo json_encode($results->toArray());
    exit();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF :: Imposition Shipped Contacts</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <style type="text/css">
        #subjects { float: left; width: 400px; }
        li.shipping-email { padding: 7px 10px; border: 1px solid #ccc; }
        li.shipping-email a { margin-right: 7px; }
        li.shipping-email img { width: 12px; }
        form label { display: inline; margin-right: 5px; }
        form input[type="text"] { margin-right: 12px; }
        form h5 { text-align: center; }
        #main_content { width: 98%; }
        #forms_wrap { width: 250px; float: right; }
        #create_subject_wrap { margin-top: 50px; }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div id="forms_wrap">
                <div id="search_subject_wrap">
                    <form>
                        <h5>Search Emails</h5>
                        <label>Email</label>
                        <input type="text" id="search_email"/>
                        <input type="submit" value="Search"/>
                    </form>
                </div>
                <div id="create_subject_wrap">
                    <form>
                        <h5>Add Email</h5>
                        <label>Email</label>
                        <input type="text" id="email"/>
                        <input type="submit" value="Add"/>
                    </form>
                </div>
            </div>
            <div id="subjects">
                <h5>Shipping Emails</h5>
                <ul id="subjects_wrap"></div>
        </div>
    </div>
</div>
</div>
<script src="//ajax.googleapis.com/ajax/libs/jquery/2.0.3/jquery.min.js"></script>
<script src="../script/underscore-min.js"></script>
<script type="text/javascript">
    var subjects_wrap = $('#subjects_wrap');
    var list_item_template = "<li id='blsub_<%= v.id %>' class='shipping-email'><a class='remove-subject' href='#'><img src='../images/red_x.png'/></a><% print(v.email) %></li>";

    $(document).ready(function() {
        findSubjects(null, null);

        $('#search_subject_wrap').on('submit', 'form', function(e) {
            e.preventDefault();
            findSubjects($.trim($('#search_email').val()));
        });
    });

    function setupHandlers() {
        $('li.shipping-email').off('click', 'a.remove-subject', removeSubject);
        $('#create_subject_wrap').off('submit', 'form', addSubject);

        $('li.shipping-email').on('click', 'a.remove-subject', removeSubject);
        $('#create_subject_wrap').on('submit', 'form', addSubject);
    }

    function findSubjects(email) {
        $.getJSON('impositionShippedContacts.php', { find: 1, email: email }, function(results) {
            var list = "<% _.each(results, function(v) { %> "+list_item_template+" <% }); %>";
            subjects_wrap.empty();
            subjects_wrap.append(_.template(list, {results : results}));
            setupHandlers();
        });
    }

    function removeSubject(e) {
        e.preventDefault();
        var subjectEle = $(this).closest('li');
        var subjectId = subjectEle.attr('id').split('_').pop();

        $.post('impositionShippedContacts.php', { delete: subjectId });

        subjectEle.animate({ opacity: 0, 'padding-left': '90px' }, 350, 'swing', function() {
            subjectEle.remove();
        });
    }

    function addSubject(e) {
        e.preventDefault();
        var email = $.trim($('#email').val());
        if(!email) {
            alert('Provide an email.');
            return false;
        }
        $.post('impositionShippedContacts.php', { create: 1, email: email }, function(subject) {
            if(subject.hasOwnProperty('error') && subject.error === 1) {
                alert(subject.message);
                return false;
            } else {
                var newEle = $(_.template(list_item_template, { v: subject })).css({ opacity: 0, 'padding-left': '90px' });
                subjects_wrap.prepend(newEle);
                newEle.animate({ opacity: 1, 'padding-left': '7px' })
                setupHandlers();
            }
        }, 'json');
    }
</script>
</body>
</html>