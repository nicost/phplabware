<?php
// not a page: refuse direct requests
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(403); exit; }

// 0_001_inc.php - initial database definition
// 0_001_inc.php - author: Nico Stuurman <nicost@sourceforge.net>
// TABLES: settings authmethods users groups usersxgroups dateformats tableoftables files
  /***************************************************************************
  * Copyright (c) 2001 by Nico Stuurman                                      *
  * ------------------------------------------------------------------------ *
  * Creates tables settings,user,groups,userxgroups and inserts initial      *
  * values.                                                                  *
  *                                                                          *
  *  This program is free software; you can redistribute it and/or modify it *
  *  under the terms of the GNU General Public License as published by the   *
  *  Free Software Foundation; either version 2 of the License, or (at your  *
  *  option) any later version.                                              *
  \**************************************************************************/ 
  
  
   $test=true;

   // Create table settings using Adodb datadictionary
   $dict=NewDataDictionary($db);
   $fields='id I PRIMARY, version F NotNull, settings X, created T';  
   $options = array('mysl'=>' TYPE-ISAM');
   $sqlArray=$dict->CreateTableSQL('settings',$fields,$options);
   if ($dict->ExecuteSQLArray($sqlArray) != 2) {
      $test=false;
   }

   $result=$db->Execute("INSERT INTO settings VALUES (1,0.001,NULL,".$db->DBDate(time()).")");
   if (!$result) $test=false;
   $query="CREATE TABLE authmethods 
      (id int PRIMARY KEY, 
       sortkey int,
       method text)";
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO authmethods VALUES (1,10,'SQL')";
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO authmethods VALUES (2,40,'PAM')";
   if (!$db->Execute($query)) $test=false;
   $query="CREATE TABLE dateformats 
	(id int PRIMARY KEY, 
	 sortkey int,
         dateformat text)"; 
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO dateformats VALUES (1,100,'m-d-Y')";
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO dateformats VALUES (2,200,'M-D-Y')";
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO dateformats VALUES (3,300,'d-m-Y')";
   if (!$db->Execute($query)) $test=false;
   $query="INSERT INTO dateformats VALUES (4,400,'D-M-Y')";
   if (!$db->Execute($query)) $test=false;
   $result=$db->Execute("CREATE TABLE users 
	(id int PRIMARY KEY, 
	firstname text, 
	lastname text, 
	login text, 
	groupid int, 
	pwd text, 
	email text, 
	permissions int, 
	settings text,
	indir text,
	outdir text)");
   if (!$result) $test=false;
   $db->Execute("CREATE INDEX users_id_index ON users (id)"); 
   $db->Execute("CREATE INDEX users_groupid_index ON users (groupid)"); 
   $db->Execute("CREATE INDEX users_login_index ON users (login)"); 
   if (str_starts_with($db_type,'mysql')) // MySQL-only syntax
      $db->Execute("CREATE INDEX users_login_index ON users (login(10))");
   $db->Execute("CREATE INDEX users_pwd_index ON users (pwd)"); 
   if (str_starts_with($db_type,'mysql')) // MySQL-only syntax
      $db->Execute("CREATE INDEX users_pwd_index ON users (pwd(10))");
   $result=$db->Execute("CREATE TABLE groups 
	(id int PRIMARY KEY, 
	name text, 
	description text)");
   if (!$result) $test=false;
   $db->Execute("CREATE INDEX groups_id_index ON groups (id)"); 

   $result=$db->Execute("CREATE TABLE usersxgroups
	(usersid int,
	groupsid int)");
   if (!$result) $test=false;

   $result=$db->Execute("CREATE TABLE files
	(id int PRIMARY KEY,
	 filename text,
         tablesfk int,
         ftableid int,
	 mime text,
	 notes text,
         size numeric(16),
	 title text)");
   if (!$result) $test=false;
   $db->Execute("CREATE INDEX files_id_index ON files (id)"); 

   $result=$db->Execute("CREATE TABLE tableoftables
         (id int PRIMARY KEY,
          sortkey int,
          tablename text,
          shortname text)");
   if (!$result) $test=false;
   $db->Execute("CREATE INDEX tables_id_index ON tableoftables (id)"); 
   $db->Execute("CREATE INDEX tables_tablename_index ON tableoftables (tablename)"); 
   if (str_starts_with($db_type,'mysql')) // MySQL-only syntax
      $db->Execute("CREATE INDEX tables_tablename_index ON tableoftables (tablename(10))");

   // insert sysadmin and admin group
   $pass= md5($pwd);
   $id=$db->GenID("users_id_seq");
   $idg=$db->GenID("groups_id_seq");
   if (!($id && $idg)) $test=false;
   $result=$db->Execute("INSERT INTO groups VALUES
	($idg, 'admins', 'Only for real important people')");
   if (!$result) $test=false;
   // default to the new menu style for all users
   $user_settings["menustyle"]=1;
   $user_settings=serialize($user_settings);
   $result=$db->Execute("INSERT INTO users VALUES 
	($id, '','sysadmin','sysadmin', $idg, '$pass','', 127, '$user_settings', '', '')");
   if (!$result) $test=false;
   // insert guest and guest group
   $pass= md5("guest");
   $id = $db->GenID("users_id_seq");
   $idg=$db->GenID("groups_id_seq");
   if (!($id && $idg)) $test=false;
   $result=$db->Execute("INSERT INTO groups VALUES
	($idg, 'guests', 'Only for our guests')");
   if (!$result) $test=false;
   $result=$db->Execute("INSERT INTO users VALUES 
	($id, '','guest','guest', $idg, '$pass','', 3, '$user_settings','','')");
   if (!$result) $test=false;
   $idg=$db->GenID("groups_id_seq");
   $result=$db->Execute("INSERT INTO groups VALUES
	($idg, 'users', 'That is us')");
   if (!$result) $test=false;
   if (!$test) {
      echo "<h3 align='center'>Problems creating database tables!\n";
      echo "Some functions might not work.</h3>\n";
   }
   else {
      $version=0.001;
   }
   
?>
