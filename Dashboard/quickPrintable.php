<?php

require_once('../login/loginChecker.php');
$table_html = $_REQUEST['table'];

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF Printable</title>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <style type="text/css">
        html, body {
            background: white none;
            table-layout: auto;
        }
        table { border-collapse:collapse !important; font-size: 12px !important; }
        table thead tr th { font-size: 10px; padding-top: 4px; padding-bottom: 4px; }
        table tbody tr td, table thead tr td { padding: 2px 6px; }
        h2 { font-size: 12px; margin-top: 5px; margin-bottom: 5px; }
        </style>
	</head>
<body>
<?php echo $table_html; ?>
</body>
</html>