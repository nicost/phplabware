<?php
// not a page: refuse direct requests
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(403); exit; }

unset ($ra);
$ra=$db->Execute("SELECT table_desc_name FROM tableoftables");

while (!($ra->EOF)) {
   if($ra->fields['table_desc_name']) {
      $db->Execute("ALTER TABLE {$ra->fields['table_desc_name']} ADD COLUMN key_table text");
   }
   $ra->MoveNext();
}
?>
