<?php

require_once('../login/loginChecker.php');

Zend_Registry::get('dbCardFactory')->query("FLUSH HOSTS");

echo "Done! (Use your browser's back button to return to the previous page.)";
