<?php
if (!session_id()) {
    session_start();
}

require_once('../includes/config.inc.php');
require_once('../includes/class.Login.php');

$login = new Login();
$message = "";

if (isset($_GET['r']) && isset($_GET['c'])) {
    $login->cumulus['r'] = $_GET['r'];
    $login->cumulus['c'] = $_GET['c'];
}

if (isset($_GET['refURL'])) {
    $login->refURL = $_GET['refURL'];
}

if (isset($_GET['sendToImageUpload'])) {
    $login->sendToImageUpload = true;
}

if (isset($_POST) && !empty($_POST) && isset($_POST['btnSubmit']) && $_POST["btnSubmit"] == "Login") {
    $message = $login->doLogin($_POST);
} else if (isset($_GET["logout"])) {
    Login::deleteUserSessionEntry();
    unset($_SESSION);
    session_destroy();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Topps Card Factory Login</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
    <script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
    <script type="text/javascript" src="../script/script.js"></script>
    <script type="text/javascript" src="../script/alertBox.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
    <link rel='stylesheet' href='../css/login.css' type='text/css' media='all'/>
    <link rel='stylesheet' href='../css/form.css' type='text/css' media='all'/>
</head>
<body>
<div id="login">
    <h1>
        <a href="#">
            <img src="../images/logo.png" alt="Topps Card Factory"/>
        </a>
    </h1>

    <form action="" method="post" class="round" name="frmLogin" id="frmLogin">
        <?php if (isset($_GET['logout'])) { ?>
            <div class="message round">You have been logged out.</div><?php } ?>
        <?php if (isset($_GET['passChanged']) && empty($message)) { ?>
            <div class="success round">Password set successfully.<br/>Please login below.</div><?php } ?>
        <?php if (!empty($message)) { ?>
            <div class="error_message round"><strong>ERROR:</strong> <?php print_r($message); ?></div><?php } ?>
        <ul>
            <li>
                <label>Username</label>
                <div><input type="text" id="username" name="username" class="text max" value=""/></div>
            </li>
            <li>
                <label>Password</label>
                <div><input type="password" name="password" id="password" class="text max" value=""/></div>
            </li>
            <li>
                <input type="hidden" name="btnSubmit" value="Login">
                <input type="submit" name="buttonSubmit" class="button" value="Login"/>
                <input type="button" name="btnForgot" class="button" value="Forgot Password"
                       onclick="loadForgotPassword()"/>
            </li>
        </ul>
    </form>
</div>
<script type="text/javascript">
    var loginForm = document.getElementById('frmLogin');
</script>

<?php if(defined('ENABLE_2020_CARD_FACTORY_DUAL_LOGIN') && ENABLE_2020_CARD_FACTORY_DUAL_LOGIN) { ?>
    <script type="text/javascript">
        loginForm.onsubmit = function(event) {
            event.preventDefault();

            var usernameEle = document.getElementById('username')
            var passwordEle = document.getElementById('password')

            var username = usernameEle.value;
            var password = passwordEle.value;

            if(username === '') {
                newBox.error('Please enter a username.');
                usernameEle.focus();
                return false;
            }

            if(password === '') {
                newBox.error('Please enter a password.');
                passwordEle.focus();
                return false;
            }

            quickPostAjax(
                "<?php echo TOPPS_CARD_FACTORY_2020_LOGIN_URL; ?>",
                {
                    username: username,
                    password: password
                },
                function(response) {
                    loginForm.submit();
                },
                function(event) {
                    loginForm.submit();
                }
            );
        }

        function quickPostAjax(url, data, success, error) {
            var XHR = new XMLHttpRequest();
            var urlEncodedDataPairs = [];
            var name;

            for(name in data) {
                urlEncodedDataPairs.push(encodeURIComponent(name) + '=' + encodeURIComponent(data[name]));
            }

            var urlEncodedData = urlEncodedDataPairs.join('&').replace(/%20/g, '+');

            XHR.onreadystatechange = function() {
                if (XHR.readyState === 4) {
                    success(XHR.response);
                }
            }

            XHR.addEventListener('error', error);
            XHR.open('POST', url);
            XHR.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            XHR.send(urlEncodedData);
        }
    </script>
<?php } else { ?>
    <script type="text/javascript">
        loginForm.onsubmit = function() {
            return validateFrmLogin("login")
        }
    </script>
<?php } ?>
</body>
</html>