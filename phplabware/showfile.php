<?php
  
// showfile.php -  Streams a file to the user
// showfile.php - author: Nico Stuurman <nicost@soureforge.net>
  /***************************************************************************
  * Afterchecking whether the user is allowed to see the file, it is send to *
  * the user's browser                                                       *
  *                                                                          *
  * Copyright (c) 2001 by Nico Stuurman                                      *
  * ------------------------------------------------------------------------ *
  *  This program is free software; you can redistribute it and/or modify it *
  *  under the terms of the GNU General Public License as published by the   *
  *  Free Software Foundation; either version 2 of the License, or (at your  *
  *  option) any later version.                                              *
  \**************************************************************************/


// main include thingies
require('./include.php');
require('./includes/db_inc.php');

$id=(int)($_GET['id'] ?? 0);
$type=$_GET['type'] ?? '';

if (!$id) {
   echo "<html><h3>404. File not found.</h3></html>";
   exit;
}
$r=$db->query("SELECT filename,tablesfk,ftableid,mime,size FROM files
               WHERE id=$id");
if ((!$r) || $r->EOF) {
   echo "<html><h3>404. File not found.</h3></html>";
   exit;
}
$tableid=$r->fields('tablesfk');
$tableitemid=$r->fields('ftableid');
$mime=$r->fields('mime');
// we keep a list with fileids that can be seen in the USER settings
if (! (is_array($USER['settings']['fileids'] ?? null) && in_array($id,$USER['settings']['fileids'])))  {
   $tablename=get_cell($db,'tableoftables','tablename','id',$tableid);
   $_GET['tablename']=$tablename;
   $tableinfo=new tableinfo($db);
   if (!may_read($db,$tableinfo,$tableitemid,$USER)) {
      http_response_code(403);
      echo "<html><h3>403. Forbidden.</h3></html>";
      exit;
   }
}
if ($type=='small' || $type=='big') {   // this is an image
   if ($type=='small')
      $thumb=$system_settings['thumbnaildir']."/small/$id.jpg";
   if ($type=="big")
      $thumb=$system_settings['thumbnaildir']."/big/$id.jpg";
   if (@is_readable($thumb)) {
      header('Accept-Ranges: bytes');
      header('Connection: close');
      header('Content-Type: image/jpeg');
      readfile($thumb);   
   }
   else
      echo "<html><h3>404. File not found.</h3></html>";
}
else {  // and this is a file
   $filedir=$system_settings['filedir'];
   $filename=$r->fields('filename');
   $filesize=$r->fields('size');
   $path="$filedir/$id"."_".$filename;
   // the mime type was supplied by the uploading browser: only accept a well-formed one
   $mime=strtolower(trim((string)$mime));
   if (!preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#',$mime))
      $mime='application/octet-stream';
   // send headers
   header('Accept-Ranges: bytes');
   header('Connection: close');
   header("Content-Type: $mime");
   // never let the browser guess a different (scriptable) type
   header('X-Content-Type-Options: nosniff');
   // html, xml and svg files can contain scripts: show them, but in a sandbox (no scripts, own origin)
   if (preg_match('#html|xml|svg#',$mime))
      header('Content-Security-Policy: sandbox');
   $filesize=is_readable($path) ? filesize($path) : (int)$filesize;
   header("Content-Length: $filesize");
   header("Content-Description: File Transfer");
   //header("Content-Disposition-type: attachment");
   header("Content-Disposition: inline; filename=\"".str_replace(array('"',"\r","\n"),'',$filename)."\"");
   readfile($path);
}
?>
