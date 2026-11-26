<?php

/**
 * Modifies a single field in a record in a given table 
 *
 * Part of Phplabware
 * 
 * @License: GPL
 * @author: Nico Stuurman
 * @date: Nov. 2004
 */

/**
 * The following POST variables are required:
 * tableid,recordid,field,newvalue
 * The following are optional:
 * datatype
 */

// main includes
require ('./include.php');
require('./includes/db_inc.php');


$tableinfo=new tableinfo($db,false,(int)($_POST['tableid'] ?? 0));
$recordid=(int)($_POST['recordid'] ?? 0);
$field=(string)($_POST['field'] ?? '');
$datatype=$_POST['datatype'] ?? '';
$_POST['newvalue']=(string)($_POST['newvalue'] ?? '');

// don't have these fields changed:
$forbidden_fields=array ('id','ownerid');
if (in_array($field,$forbidden_fields)) {
   return false;
}
// only modifiable columns of this table may be changed (the column name ends up in the SQL)
$modifiable=explode(',',(string)comma_array_SQL_where($db,$tableinfo->desname,'columnname','modifiable','Y'));
if (!$tableinfo->id || !in_array($field,$modifiable,true)) {
   echo "FAILED!";
   return false;
}
if ($datatype=='date') {
   $_POST['newvalue']=strtotime($_POST['newvalue']);
}

//$db->debug=true;
if (may_see_table($db,$USER,$tableinfo->id) && $recordid && may_write($db,$tableinfo->id,$recordid,$USER)) {
   if ($datatype=='mpulldown') {
      // $newvalue is a comma separated list with ids of the selected items
      // remove the last (extra) comma)
      $_POST['newvalue']=substr($_POST['newvalue'],0,-1);
      $valueArray=explode(',',$_POST['newvalue']);
      // figure out name of keytable
      $keytable=get_cell($db,$tableinfo->desname,'key_table','columnname',$field);
      if ($keytable) {
         update_mpulldown($db,$keytable,$recordid,$valueArray);
      } 
   } else {
      // if the value is really empty, set to NULL, this is essential for numeric fields
      if ($_POST['newvalue'] =='') {
         $result = $db->Execute("UPDATE {$tableinfo->realname} SET $field=NULL WHERE id=$recordid");
      } else { 
	 // escape nasty stuff before sending it the database 
         $result= $db->Execute("UPDATE {$tableinfo->realname} SET $field=".$db->qStr($_POST['newvalue'])." WHERE id=$recordid");
      }
      if ($result) {
         // The javascript code likes this answer, otherwise it will reload
         echo "SUCCESS!";
      } else {
         echo "FAILED!";
      }
   }
}

?>
