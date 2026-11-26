<?php

// dumptable.php - Creates the php code needed to re-create the table structure
// dumptable.php - author: Nico Stuurman<nicost@sourceforge.net>

/***************************************************************************
* Creates the php code needed to re-create the table structure             *
* Takes 'tablename' as a get variable                                      *
*                                                                          *
* Copyright (c) 2002 by Nico Stuurman                                      *
* ------------------------------------------------------------------------ *
*  This program is free software; you can redistribute it and/or modify it *
*  under the terms of the GNU General Public License as published by the   *
*  Free Software Foundation; either version 2 of the License, or (at your  *
*  option) any later version.                                              *
\**************************************************************************/                                                                                     

require ('./include.php');

printheader($httptitle,false);
navbar ($USER['permissions']);

if (!($USER['permissions'] & $SUPER)) {
   echo "<h3 align='center'>Sorry, this page is not for you.</h3>\n";
   printfooter($db, $USER);
   exit();
}


$tablename=$_GET['tablename'] ?? '';
$tableid=get_cell($db,'tableoftables','id','tablename',$tablename);
if (!$tableid) {
   echo "<h3>This script will create a php file with code that will re-create the table you selected in phplabware.  Only the table structure, not its content will be re-created</h3>";
   $r=$db->Execute('SELECT id,tablename FROM tableoftables ORDER By tablename');
   if ($r) {
      echo "<table align='center'>\n";
      echo "<tr><td><h3>Select one of the following tables:</h3></td></tr>\n";
      while ($r && !$r->EOF) {
         echo "<tr><td><a href='dumptable.php?tablename=".$r->fields[1]."'>".$r->fields[1]."</a></td></tr>\n";
         $r->MoveNext();
      }
   }
   printfooter($db, $USER);
   exit();
}

$table_desc=get_cell($db,'tableoftables','table_desc_name','tablename',$tablename);
$table_label=get_cell($db,'tableoftables','label','tablename',$tablename);
$table_plugin=get_cell($db,'tableoftables','plugin_code','tablename',$tablename);

// internal tables (such as the linkbar) have no description table and can not be exported
if (!$table_desc) {
   echo "<h3 align='center'>Table <i>$tablename</i> can not be exported.</h3>\n";
   printfooter($db, $USER);
   exit();
}

// open file to write output to
$outfile=$system_settings['tmpdir']."/$tablename.php";
$fp=fopen($outfile,'w');
if (!$fp) {
   echo "<h3 align='center'>Failed to open <i>$outfile</i> for output</h3>\n";
   printfooter($db, $USER);
   exit();
}

$header="<?php\n\n";
fwrite($fp,$header);

// Check for associated tables:
unset($r);
$r=$db->Execute("SELECT DISTINCT associated_table FROM $table_desc WHERE associated_column !='' AND datatype='table'");
while ($r && !$r->EOF) {
   $asstable=get_cell($db,'tableoftables','tablename','id',$r->fields[0]);
   echo "Please make sure that you also export table <i>$asstable</i>, and restore table $asstable before restoring table <i>$table_label</i>, since the latter contains links to the former.<br>";
   fwrite($fp,'unset($asstableid);'."\n");
   fwrite ($fp,'$asstableid=get_cell($db,"tableoftables","tablename","tablename","'.$asstable."\");\n");
   fwrite ($fp,'if (!$asstableid) {
   echo "Table <i>'.$asstable.'</i> is needed by table '.$tablename.'.  Please restore table '.$asstable.' first.<br>";
   printfooter();
   exit();
}
'); 
   $r->MoveNext();
}

fwrite ($fp,'$newtableid=$db->GenID("tableoftables_gen_id_seq");'."\n");
// values are written as PHP literals (var_export) so that they can not inject code into the script
fwrite ($fp,'$newtablename='.var_export((string)$tablename,true).";\n");
fwrite ($fp,'$newtablelabel='.var_export((string)$table_label,true).";\n");
fwrite ($fp,'$hownew=0;'."\n");
fwrite ($fp, 'while (get_cell($db,"tableoftables","id","tablename",$newtablename)) {
   $newtablename.="n";
   $hownew++;
}
for ($i=0;$i<$hownew;$i++) 
   $newtablelabel.="new";
$newtableshortname=substr($newtablename,0,3).$newtableid;
$newtable_realname=$newtablename."_".$newtableid;
$newtable_desc_name=$newtable_realname."_desc";
$r=$db->Execute("INSERT INTO tableoftables (id,sortkey,tablename,shortname,display,permission,custom,real_tablename,table_desc_name,label,plugin_code) VALUES (\'$newtableid\',\'0\',\'$newtablename\',\'$newtableshortname\',\'Y\',\'Users\',NULL,\'$newtable_realname\',\'$newtable_desc_name\',".$db->qStr($newtablelabel).",".$db->qStr('.var_export((string)$table_plugin,true).').")");'."\n");

fwrite ($fp, '$rg=$db->Execute ("SELECT id FROM groups");
while (!$rg->EOF) {
   $groupid=$rg->fields[0];
   $db->Execute ("INSERT INTO groupxtable_display VALUES ($groupid,$newtableid)");
   $rg->MoveNext();
}

');

fwrite ($fp, 'if ($r) {
   $rb=$db->Execute("CREATE TABLE $newtable_desc_name (
      id int NOT NULL,
      sortkey int,
      label text,
      columnname text,
      display_table char(1),
      display_record char(1),
      required char(1),
      type text,
      datatype text,
      associated_table text,
      associated_column text,
      associated_local_key text,
      key_table text,
      thumb_x_size int,
      thumb_y_size int,
      link_first text,
      link_last text,
      modifiable char(1) )");
   if ($rb) {
      ');
$desc_fields="sortkey,label,columnname,display_table,display_record,required,type,datatype,associated_table,associated_column,associated_local_key,key_table,thumb_x_size,thumb_y_size,link_first,link_last,modifiable";
$ADODB_FETCH_MODE=ADODB_FETCH_NUM;
$s=$db->Execute("SELECT $desc_fields FROM $table_desc");
while ($s && !$s->EOF) {
   fwrite ($fp,'$newid=$db->GenID("$newtable_desc_name"."_id");');
   fwrite ($fp,'
      $db->Execute("INSERT INTO $newtable_desc_name VALUES($newid');
   // rewrite types to standard SQL
   $value=$s->fields[6];
   if (substr ($value,0,3)=='int')
      $s->fields[6]='int';
   //elseif (substr ($value,0,7)=="varchar")
   for ($i=0; $i<sizeof($s->fields);$i++) {
      $value=$s->fields[$i];
      if (!$value)
         fwrite ($fp,",NULL");
      else
         fwrite ($fp,',".$db->qStr('.var_export((string)$value,true).')."');
   }
   fwrite ($fp,')");
      ');
   // recreate pull down tables
   if ($s->fields[7]=='pulldown' || $s->fields[7]=='mpulldown') {
      fwrite($fp,'$ass_table=$newtable_realname."ass";
      $id_ass=$db->GenId($ass_table,20);
      $ass_table.="_$id_ass";
      $db->Execute("CREATE TABLE $ass_table (
         id int PRIMARY KEY,
         sortkey int,
         type text,
         typeshort text)");
      $db->Execute("UPDATE $newtable_desc_name SET associated_table=\'$ass_table\' WHERE id=$newid");
      ');
      if ($s->fields[7]=='mpulldown') {
         fwrite ($fp,'$ask_table=$newtable_realname."ask_".$id_ass;
            $db->Execute("CREATE TABLE $ask_table (
               recordid int,
               typeid int)");
         $db->Execute("UPDATE $newtable_desc_name SET key_table=\'$ask_table\' WHERE id=$newid");
         ');
      }
   }
   // destroy links to tables, since those will fail
   elseif ($s->fields[7]=='table') {
      $asstable_name=get_cell($db,'tableoftables','tablename','id',$s->fields[8]);
      $asstable_descname=get_cell($db,'tableoftables','table_desc_name','id',$s->fields[8]);
      $asscolumnname=get_cell($db,$asstable_descname,'columnname','id',$s->fields[9]);
      // also do associated local column
      $asslocalcolumnname=get_cell($db,$table_desc,'columnname','id',$s->fields[10]);
      // we need to write the whole description table and only then make the association to local columns:
      if ($asslocalcolumnname) {
         fwrite($fp,'$lid[]=$newid;
');
         fwrite($fp,'$lasscolumnname[]="'.$asslocalcolumnname."\";\n");
      }

      fwrite($fp,'$asstable_id=get_cell($db,"tableoftables","id","tablename","'.$asstable_name."\");\n");
      fwrite($fp,'$asstable_desc=get_cell($db,"tableoftables","table_desc_name","tablename","'.$asstable_name."\");\n");
      fwrite($fp,'$asscolumn_id=get_cell($db,"$asstable_desc","id","columnname","'.$asscolumnname."\");\n");
      fwrite ($fp,'$db->Execute("UPDATE $newtable_desc_name SET associated_table=$asstable_id,associated_column=$asscolumn_id,key_table=NULL WHERE id=$newid");
      ');
   }
   $s->MoveNext();
}
// if there were associated local columns in the description table, create those link now
fwrite ($fp,"\n".'for ($i=0;$i<sizeof($lid ?? []);$i++) {'."\n");
fwrite ($fp,'   // find local associated column'."\n");
fwrite ($fp,'   $r=$db->Execute("SELECT id FROM $newtable_desc_name WHERE columnname=\'{$lasscolumnname[$i]}\'");'."\n");
fwrite ($fp,'   $db->Execute("UPDATE $newtable_desc_name SET associated_local_key='.'\'{$r->fields[0]}\' WHERE id=\'{$lid[$i]}\'");'."\n");
fwrite ($fp,"}\n");

fwrite ($fp,'// and finally create the table
      $rc=$db->Execute(" CREATE TABLE $newtable_realname (id int NOT NULL
');
$s->MoveFirst();
/*
$fieldname=$s->fields[2];
$fieldtype=$s->fields[6];
if (substr ($fieldtype,0,3)=='int')
   $fieldtype='int';
if ($fieldname=='id')
   $extra=' NOT NULL';
fwrite ($fp,"         $fieldname $fieldtype $extra");
$s->MoveNext();
*/
while ($s && !$s->EOF) {
   $extra='';
   $fieldname=$s->fields[2];
   $fieldtype=$s->fields[6];
   if (substr ($fieldtype,0,3)=='int')
      $fieldtype='int';
   if ($fieldname!='id')
      fwrite ($fp,",\n         $fieldname $fieldtype $extra");
   $s->MoveNext();
}
fwrite ($fp,' ) ");
');   

$ADODB_FETCH_MODE=ADODB_FETCH_BOTH;
fwrite($fp,"
   }
}
");


fwrite ($fp,"?>");
fclose($fp);

echo "<h3>Wrote script to $outfile.</h3>";

printfooter($db, $USER);

?>
