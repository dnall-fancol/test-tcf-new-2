<?php
//echo htmlentities(print_r($dup->csv2array($value))); 
$rows = $dup->csv2array($value);
echo '<table class="csvTable">';
//echo '<caption class="csvCaption">';
//echo $cardId;
//echo '</caption>';
echo '<tr class="csvTrHead">';
foreach (array_keys($rows[0]) as $fieldName)
{
    echo '<th class="csvTh">';
    // echo htmlentities($fieldName, ENT_COMPAT | ENT_HTML401, "UTF-8");
    echo htmlspecialchars($fieldName);
    echo '</th>';
}
echo '</tr>';
foreach ($rows as $rowKey => $row)
{
    echo '<tr class="csvTrData">';
    foreach ($row as $fieldValue)
    {
        echo '<td class="csvTd">';
        // echo htmlentities($fieldValue, ENT_COMPAT | ENT_HTML401, "UTF-8");
        echo htmlspecialchars($fieldValue);
       echo '</td>';
    }
    echo '</tr>';
}
echo '</table>';
?>