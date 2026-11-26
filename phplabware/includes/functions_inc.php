<?php
// not a page: refuse direct requests
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(403); exit; }

// functions_inc.php - Functions for all scripts
// functions_inc.php - author: Nico Stuurman <nicost@sourceforge.net>
  /***************************************************************************
  * Copyright (c) 2001 by Nico Stuurman                                      *
  * ------------------------------------------------------------------------ *
  *  Part of phplabware, a web-driven groupware suite for research labs      *
  *  This file contains classes and functions needed in all script.          *
  *                                                                          *
  *  This program is free software; you can redistribute it and/or modify it *
  *  under the terms of the GNU General Public License as published by the   *
  *  Free Software Foundation; either version 2 of the License, or (at your  *
  *  option) any later version.                                              *
  \**************************************************************************/  

/**
 * Escapes a string for use inside a single-quoted SQL literal, using the
 * database driver's own rules (addslashes() is wrong for PostgreSQL with
 * standard_conforming_strings, the default since PostgreSQL 9.1).
 */
function db_escape($db, $s) {
   return substr($db->qStr((string)$s), 1, -1);
}

/**
 * Escapes text for output in HTML (element content and quoted attributes).
 * ISO-8859-1 is the charset the pages declare; it also never rejects bytes (UTF-8 mode would
 * return an empty string for invalid sequences), while the special characters are plain ASCII.
 */
function h($s) {
   return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'ISO-8859-1');
}

/**
 * A javascript string literal (including its quotes) that is also safe inside an HTML attribute.
 * Use for values in onclick=... handlers: h() alone is not enough there, because the browser
 * decodes &#039; back into a quote before running the script.
 */
function js_str($s) {
   $s=(string)$s;
   // json_encode needs UTF-8; treat other bytes as ISO-8859-1 (the pages' charset)
   if (!mb_check_encoding($s,'UTF-8'))
      $s=mb_convert_encoding($s,'UTF-8','ISO-8859-1');
   return h(json_encode($s, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE));
}

/**
 * URLs from the database or a user: only allow ordinary schemes (no javascript: and the like)
 */
function safe_url($url) {
   $url=trim((string)$url);
   if (preg_match('/^([a-z][a-z0-9+.-]*):/i',$url,$m) && !in_array(strtolower($m[1]),array('http','https','ftp','mailto'),true))
      return '#';
   return $url;
}

/**
 * True when $name can safely be used as a table or column name in SQL
 */
function is_valid_identifier ($name) {
   return is_string($name) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/',$name);
}

/**
 * True when the request comes from this machine (the Host header can not be trusted for this)
 */
function is_local_request () {
   return in_array($_SERVER['REMOTE_ADDR'] ?? '', array('127.0.0.1','::1'), true);
}

/**
 * Settings that may not have been saved yet get an empty default.
 * (tmpdir, tmpdirpsql, homeURL and direct_login are tested with isset() and get no default)
 */
function settings_defaults ($settings) {
   if (!is_array($settings))
      $settings=array();
   $defaults=array('access'=>'','smallthumbsize'=>'','filedir'=>'','thumbnaildir'=>'','templatedir'=>'',
      'templates'=>'','baseURL'=>'','protocols_file'=>'','pdfs_file'=>'','word2html'=>'','wvHtml_version'=>'',
      'gs'=>'','convert'=>'','pdfget'=>'','dateformat'=>'','authmethod'=>'','checkpwd'=>'','secure_server'=>'');
   return $settings + $defaults;
}

/**
 * Plugin code is include()d: only allow existing files in the plugins directory
 */
function valid_plugin_path ($path) {
   return is_string($path) && preg_match('#^plugins/[A-Za-z0-9_]+\.php$#',$path) && is_file($path);
}

/**
 *  class to get and store browser/OS info
 *
 */
#[AllowDynamicProperties]
class cl_client {
   var $browser;
   var $OS;

   function __construct() {
      $HTTP_USER_AGENT = getenv ('HTTP_USER_AGENT');
      $temp = strtolower ($HTTP_USER_AGENT);
      if (strstr($temp, "opera"))
         $this->browser = "Opera";
      elseif (strstr($temp, "msie"))
         $this->browser = "Internet Explorer";
      elseif (strstr($temp, "mozilla/4"))
         $this->browser = "Netscape 4";
      else
         $this->browser = "Netscape or the like";
      if (strstr($temp, "windows"))
         $this->OS = "Windows";
      elseif (strstr($temp, "linux"))
         $this->OS = "Linux";
      elseif (strstr($temp, "sunos"))
         $this->OS = "Sun";
      elseif (strstr($temp, "mac"))
         $this->OS = "Mac OS";
      elseif (strstr($temp, "irix"))
         $this->OS = "IRIX";
   }
}      

/**
 *  returns a string with a 'nice' representation of the input number of bytes
 *
 */
function nice_bytes ($bytes) {
   $last = $bytes[strlen($bytes)-1];
   $bytes = (float) $bytes;
   if (!is_float($bytes) ) return false;
   if ($last == "M") $bytes = $bytes*1048576;
   if ($bytes==0) return "0 bytes";
   elseif ($bytes==1) return "1 byte";
   elseif ($bytes < 1024) return "$bytes byte";
   elseif ($bytes < 16384) {
      $bytes = $bytes/1024;
      $bytes = number_format($bytes,1);
      return "$bytes kb";
   }
   elseif ($bytes < 1048576) {
      $bytes = $bytes/1024;
      $bytes = number_format($bytes,0);
      return "$bytes kb";
   }
   elseif ($bytes < 16777216) {
      $bytes = $bytes/1048576;
      $bytes = number_format($bytes,1);
      return "$bytes Mb";
   }   
   elseif ($bytes < 1073741824){
      $bytes = $bytes/1048576; 
      $bytes = number_format($bytes,0);
      return "$bytes Mb";      
   }
   elseif ($bytes >= 1073741824) {
      $bytes = $bytes/1073741824;
      $bytes = number_format($bytes,1);
      return "$bytes Gb";
   }        
   else return "$bytes byte";
}

/**
 * file_get_contents
 * Utility function for php < 4.3
 */
if(!function_exists('file_get_contents'))
{
   function file_get_contents($filename)
   {
      if(($contents = file($filename))) {
         $contents = implode('', $contents);
         return $contents;
      } else {
            return false;
      }
   }
}

/**
 *  function that checks if user is allowed to view page
 *
 * This function should be called before a printheader() call
 */
function allowonly($required, $current) {
   if (! ($required & $current)) {
      printheader('Not Allowed');
      navbar(1);
      echo "&nbsp;<br><h3 align='center'>Sorry, but this page is not for you!";
      echo "</hr><br>&nbsp;\n";
      printfooter();
      exit;
   }
}


/**
 * returns a link to a randomly selected image from the designated directory
 * imagedir should be relative to the running script and be web-accessible
 */
function randomImage($imagedir) {
   // determine contents of imagedir and store imagefilenames in imagearray
   $dirhandle = opendir ($imagedir);
   if (!$dirhandle)
      return false;
   $j = 0;
   while ($file = readdir ($dirhandle)) {
      if (strstr ($file, ".png") || strstr($file, ".jpg") || 
                                    strstr($file,".gif") ) {
         $imagearray[$j]=$file;
         $j++;
      }
   }
   $filecount=sizeof($imagearray ?? []);
   // no files
   if (!$filecount)
      return false;
   // 'select' a random file
   if ($filecount>1)
      $filenr=rand (0,$filecount-1);
   else
      $filenr=0;
   // construct link to randomly selected file
   $filename=$imagearray[$filenr];
   return "<img src='$imagedir/$filename' alt='Pretty BioPicture here'>\n";   
}

/**
 *  returns get vars plus SID when needed
 *
 */
function url_get_string ($url) {
   $get_string=getenv("QUERY_STRING");
   $sid='';
   if ($get_string) {
      $url=$url."?$get_string";
      if ($sid)
         $url=$url."&amp;$sid";
      return $url;
   }
   if ($sid)
      $url=$url."?$sid";
   return $url;
}

/**
 * takes an input string and removes things that would create cross-site-
 * scripting possiblities when echoing back to the user
 */
function strip_xss_stuff($input) {
   $input = str_replace('<', ' ', $input);
   $input = str_replace('>', ' ', $input);
   $input = str_replace('\'', ' ', $input);
   $input = str_replace('\"', ' ', $input);
   $input = str_replace('%27', ' ', $input);
   $input = str_replace('%22', ' ', $input);
   $input = str_replace('-->', ' ', $input);
   $input = str_replace('--%3E', ' ', $input);
   $input = str_replace('</', ' ', $input);
   $input = str_replace('%3C/', ' ', $input);
   return $input;
}
/**
 *  presents the login screen when authenticating witth sessions
 *
 */
function loginscreen ($message="<h3>Login to PhpLabWare</h3>") {
   global $_SERVER, $system_settings;

   $PHP_SELF=$_SERVER['PHP_SELF'];
   if ($system_settings['secure_server']) {
      $server= getenv ('HTTP_HOST');
      if (!$server)
         $server=$_SERVER['HTTP_HOST'];
      $addres="https://$server$PHP_SELF";
   }
   else
      $addres=$PHP_SELF;
   $addres=url_get_string($addres);
   // prevent cross-site scripting:
   $addres = strip_xss_stuff($addres);

   printheader ("Login to PhpLabWare");
   echo "<noscript><br><align='center'><b><div id='nojs'>Javascript is not used.  Although navigation of phplabware is possible without javascript, it is not actively supported and will limit functionality drastically.  Please enable JavaScript to view this page properly.</div></b></align></br></noscript>\n";
   echo "<form name='loginform' method='post' action='$addres' onSubmit='this.javascript_enabled.value=\"true\"'>\n";
   echo "<input type='hidden' name='logon' value='true'>\n";
   echo "<input type='hidden' name='javascript_enabled' value='0'>\n";
   echo "<table align=center>\n";
   echo "<tr><td colspan=2 align='center'>$message</td>\n";
   $imstring = randomimage("frontims");
   if ($imstring);
      echo "<td rowspan=6>&nbsp;&nbsp&nbsp;$imstring</td>";
   echo "</tr>\n";
   echo "<tr><td>Your login name:</td>\n";
   echo "<td><input name='user' size=10 value=''></td></tr>\n";
   echo "<tr><td>Password:</td>\n";
   echo "<td><input type='password' name='pwd' size=10 value=''></td></tr>\n";
   echo "<tr><td colspan=2 align='center'>";
   if ($system_settings["secure_server"]) {
      echo "<input type='checkbox' name='ssl' checked>Keep a secure connection";
   }
   echo "</td></tr>\n";
   echo "<tr><td colspan=2 align='center'>";
   echo "<input type='submit' name='submit' value='Login'></td></tr>\n";
   echo "<tr><td colspan=2 align='center'>";
   //echo "Note:  Cookies must be enabled beyond this point</td></tr>\n";
   echo "</table>\n</form>\n";
   printfooter();
}


/**
 *  checks wether variables are present in ${type} and makes them available
 *
 * variables are only set when they are not null in ${type}
 * $var_string is a comma delimited list
 */
function globalize_vars ($var_string, $type) {
   // every listed variable is defined afterwards (null when not in $type),
   // a variable that already has a value is left alone
   if (!is_array($type))
      $type=array();
   foreach (explode(',', (string)$var_string) as $var_name) {
      $var_name=trim($var_name);
      if ($var_name==='')
         continue;
      global ${$var_name};
      if (!isset(${$var_name}))
         ${$var_name}=null;
      if (empty(${$var_name}) && array_key_exists($var_name, $type))
         ${$var_name} = $type[$var_name];
   }
}


/**
 *  Return the value of specified cell in the database
 *
 * Returns false if no or multiple rows have requested value 
 */
function get_cell ($db, $table, $column, $column2, $value) {
   // nothing to look up (avoids queries like 'WHERE id=''')
   if ($value===null || $value==='' || $value===false || !$table)
      return false;
   // $value often comes straight from the request: always escape it
   $query="SELECT $column FROM $table WHERE $column2=".$db->qStr((string)$value);
   $result=$db->Execute($query);
   if ($result && !$result->EOF) {
      $out=$result->fields[0];
   }
   else {
      return false;
   }
   $result->MoveNext();
   if ($result->EOF) {
      return $out;
   }
   else {
      return false;
   }
}

/**
 *   Returns a formatted link with name of the person identified by id
 *
 */
function get_person_link ($db,$id) {
   $query="SELECT firstname,lastname,email FROM users WHERE id=".(int)$id;
   $r=$db->Execute($query);
   if (!$r || $r->EOF)
      return '';
   if ($r->fields["email"]) {
      $submitter="<a href='mailto:".h($r->fields["email"])."'>";
      $submitter.= h($r->fields["firstname"]." ".$r->fields["lastname"])."</a> ";
   }
   else {
      $submitter=h($r->fields["firstname"])." ";
      $submitter.=h($r->fields["lastname"]) ." ";
   }
   return $submitter;
}

/**
 *  Prints a table with usefull links 
 *
 */
function navbar($permissions) {
   include ('./includes/defines_inc.php');
   global $db, $USER, $PHP_SELF, $_SESSION; 
   $mode="";
   $linkmenu=$tablemenu=$systemmenu='';
   if (!empty($_SESSION['javascript_enabled']) && 
         !empty($USER['settings']['menustyle'])) 
      $mode='menu';
   if ($mode=='menu') { 
      // construct link menu
      if ($permissions) {
         $r=$db->Execute("select display from tableoftables where tablename ='linkbar'");
         if ($r && $r->fields[0]=='1') {
            $linkr=$db->Execute("select label,linkurl,target from linkbar where display ='Y' ORDER by sortkey");
            if ($linkr) {
               $linkmenu="<select name='themenu' onchange='linkmenu(this)'>\n";
               $linkmenu.="<option value=''>--Links--</option>\n";
               while (!$linkr->EOF) {
                  $Tlinkname=h($linkr->fields[0]);
                  $urlname=safe_url($linkr->fields[1]);
                  // we use 'target ' as a code for js linkmenu to open a new win
                  if ($linkr->fields[2]=='N')
                     $urlname='target '.$urlname;
                  $linkmenu.="<option value='".h($urlname)."'>$Tlinkname</option>\n";    
                  $linkr->MoveNext(); 
               }
               $linkmenu.="</select>\n";
            }  
         }
         else
            $linkmenu="&nbsp;";
      }

      // construct Table menu
      $records=$db->Execute("select tablename,custom,id,label from tableoftables where display='Y' and permission='Users' ORDER by sortkey");
      $count=0;
      if ($records && $USER) {
         $query="SELECT tableid FROM groupxtable_display WHERE (groupid='".$USER["group_array"][0]."' ";
         for ($i=1;$i<sizeof($USER['group_array']);$i++)
            $query.="OR groupid='".$USER['group_array'][$i]."' ";
         $query.=')';
         $rb=$db->Execute($query);
         while ($rb && !$rb->EOF) {
            $showtables[]=$rb->fields['tableid'];
            $rb->MoveNext();
         }
         $tablemenu="<select name='tablemenu' onchange='linkmenu(this)'>\n";
         $tablemenu.="<option value=''>--Databases--</option>\n";
         while (!$records->EOF) {
            if (in_array($records->fields['id'],$showtables)) {
               $tabname=$records->fields[0];
               $scriptname=$records->fields[1];
               $label=h($records->fields['label']);
               $linkname='';
               if ($scriptname=='')
                  $linkname="general.php?tablename=$tabname";
               else 
                  $linkname=$scriptname.'?';
               // Allow use of separators, everything that starts with three dashes will not result in a link
               if (substr($label,0,3)=='---')
                  $tablemenu.="   <option value=''>$label</option>\n";    
               else
                  $tablemenu.="   <option value='$linkname'>$label</option>\n";    
            }
            $records->MoveNext(); 
         }
         $tablemenu .="</select>\n";
      }	

      // construct system menu
      $systemmenu="<select name='systemmenu' onchange='linkmenu(this)'>\n";
      $systemmenu.="<option value=''>--System--</option>\n";
      $SID="";
      if ($permissions) {
         $systemmenu.="   <option value=\"users.php?type=me&amp;dummy=true\">my settings</option>\n";
         if ($permissions & $WRITE)
            $systemmenu.="   <option value='views.php'>table views</option>\n";
      }
      if ($permissions & $ADMIN)
         $systemmenu.="   <option value='users.php$SID'>users</option>\n";
      if ($permissions & $SUPER) {
         $systemmenu.="   <option value='groups.php$SID'>groups</option>\n";
      }
      if ($permissions & $SUPER || ($permissions & $TABLECREATOR) ) {
         $systemmenu.="   <option value=''>-------</option>\n";
         $systemmenu.="   <option value='tablemanage.php$SID'>table design</option>\n";
         // restoring runs uploaded php code and exporting ignores record permissions: superusers only
         if ($permissions & $SUPER) {
            $systemmenu.="   <option value='restoretable.php$SID'>import table</option>\n";
            $systemmenu.="   <option value='dumptable.php$SID'>export table</option>\n";
         }
         $systemmenu.="   <option value='import.php$SID'>import data</option>\n";
         if ($permissions & $SUPER)
            $systemmenu.="   <option value='dumpcontent.php$SID'>export data</option>\n";
         $systemmenu.="   <option value=''>-------</option>\n";
      }
      if ($permissions & $SUPER) {
         $systemmenu.="   <option value='linkbar.php$SID'>linkbar</option>\n";
      }
      if ($permissions & $SUPER) {
         $systemmenu.="   <option value='setup.php$SID'>setup</option>\n";
      }
      if ($permissions) {
         $systemmenu.="   <option value='logout.php$SID'>logout</option>\n";
         $systemmenu .="</select>\n";
      }
      else
         $systemmenu="<a href='login.php'>login</a>\n";

      // display the menus
      echo "<form name='menubar' action='$PHP_SELF'>\n";
      echo "<table border=0 width='100%' cellspacing='0' cellpadding='0' bgcolor='eeeeff'>\n";
      echo "<tr>\n";
      echo "<td width='7%'>&nbsp;</td>\n";
      echo "<td width='1%'>$linkmenu</td>\n";
      echo "<td width='1%'>$tablemenu</td>\n";
      echo "<td width='1%'>$systemmenu</td>\n";
      echo "<td width='90%'>&nbsp;</td>\n";
      echo "</tr>\n</table>\n</form>\n";
   }
   
   // No javascript or the user preferes the old style menus:
   else {
      $links_per_row=6;
   
      if ($permissions & $ACTIVE) {
				
         echo "<table border=0 width='100%' cellspacing='0' cellpadding='0' bgcolor='eeeeff'>\n";
         $records=$db->Execute("select tablename,custom,id,label from tableoftables where display='Y' and permission='Users' ORDER by sortkey");
         $count=0;
         if ($records) {
            $query="SELECT tableid FROM groupxtable_display WHERE (groupid='".$USER["group_array"][0]."' ";
            for ($i=1;$i<sizeof($USER['group_array']);$i++)
               $query.="OR groupid='".$USER['group_array'][$i]."' ";
	    $query.=')';
            $rb=$db->Execute($query);
            while ($rb && !$rb->EOF) {
               $showtables[]=$rb->fields['tableid'];
               $rb->MoveNext();
            }
            while (!$records->EOF) {
               if (in_array($records->fields['id'],$showtables)) {
                  if (($count % $links_per_row)==0)
                     echo "</tr>\n<tr bgcolor='eeeeff' align='center'>\n";
                  $tabname=$records->fields[0];
                  $scriptname=$records->fields[1];
                  $label=h($records->fields['label']);
                  $linkname="";
                  if ($scriptname=='')
                     $linkname="general.php?tablename=$tabname";
                  else 
                     $linkname=$scriptname.'?';
                  echo "      <td style='width: 20%' align='center'><a href=\"$linkname\">$label</a></td>\n";
                  $count++;
	       }
               $records->MoveNext(); 
            }	
            // the following is needed to make table look decent in Netscape 4
            $range=$count % $links_per_row;
            if ($range) {
               $range=$links_per_row-$range;
               for ($i=0;$i<$range;$i++)
                  echo "<td style='width: 20% align='center'>&nbsp;</td>\n";
            }
         } 
      }
      echo "</tr>\n</table>\n\n";

      echo "<table border=0 width='100%' cellspacing='0' cellpadding='0'>\n";
      echo "<tr bgcolor='eeeeff' align='center'>";
      if ($permissions) {
         ?>
      <td align='center'><a href="users.php?type=me&amp;">settings</a></td>
<?php 
      }
      if ($permissions & $ADMIN) {
         ?>      
      <td align='center'><a href="users.php?">users</a></td>
<?php
      }
      if ($permissions & $SUPER) {
         ?>
      <td align='center'><a href="groups.php?">groups</a></td>
      <td align='center'><a href="tablemanage.php?">tables</a></td>
      <td align='center'><a href="linkbar.php?">linkbar</a></td>
      <td align='center'><a href="setup.php?">system</a></td>
<?php
      }
      if ($permissions) {
         ?>
      <td  align='right'><a href="logout.php?">logout</a>&nbsp;</td>
<?php
      }
      else
         echo "<td align='right'><a href='login.php'>login</a></td>";
      echo "</tr>\n</table>\n<hr>\n";
   }
   echo "<!--************************END OF NAVBAR**********************-->\n";
}

/**
 *  adds javascript headers to argument
 *
 */
function add_js ($script) {
   $out="\n<script language='Javascript'>\n<!--\n";
   $out.=$script;
   $out.="\n//End Javascript -->\n</script>\n\n";
   return $out;
}

/**
 *  Prints initial part of webpage
 *
 * jsfiles can be a single file or an array containing a list of files
 */
function printheader($title,$head=false, $jsfiles=false) {
   global $client,$db,$version,$active,$USER,$_SESSION;
   $mode = "";

   // let Netscape 4 users use their back button
   // all others should not cache
   //if (!empty($client) || $client->browser != 'Netscape 4') {
      header('Cache-Control: private, no-cache, must-revalidate');
      header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
      header('Pragma: no-cache');
   //}
   header ('Content-Type: text/html; charset=ISO-8859-1');

?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<HTML>
<HEAD>
<?php 
echo $head;
if (!empty($_SESSION['javascript_enabled']) && 
      $USER['settings']['menustyle']) {
   echo "\n<script type='text/javascript' language='Javascript'>\n<!--\n";

   // include single or multiple javascript files
   if (is_array($jsfiles)) {
      foreach ($jsfiles as $jsfile) {
         if ($jsfile && is_readable($jsfile)) {
            readfile($jsfile);
         }
      }
   } elseif ($jsfiles && is_readable($jsfiles)) {
      readfile($jsfiles);
   }
   // always include the javascript code to build the drop down menu
   readfile('./includes/js/linkmenu.js');
   echo "\n// End Javascript -->\n</script>\n\n";
   $mode='menu';
} 
if ($mode<>'menu') {
      $links_per_row=5;
      $r=$db->Execute("select display from tableoftables where tablename ='linkbar'");
      if ($r && $r->fields[0]=='1') {
         $linkr=$db->Execute("select label,linkurl,target from linkbar where display ='Y' ORDER by sortkey");
         if ($linkr) {
	    $count=0;
            $linkbar="";
            while (!$linkr->EOF) {
               if ($count && (($count%$links_per_row)==0) )
                 $linkbar.="</tr><tr bgcolor='333388' align='center'>";
               $Tlinkname=h($linkr->fields[0]);
               $urlname=safe_url($linkr->fields[1]);
               if ($linkr->fields[2]=='S')
                  $targetstr="target='_TOP'";
               else 
                  $targetstr="target='_BLANK'";
               $linkbar.="<td style='width: 20%' align='center'><a href=\"".h($urlname)."\" $targetstr><font color='#ffffff'>$Tlinkname</font></a></td>\n";
               $count++;
               $linkr->MoveNext(); 
            }
         } 
      }
   }

// set the desired stylesheet.  Make sure it exists
if (!isset($USER['settings']['style'])) {
   $USER['settings']['style']='phplabware.css';
}
$stylesheet='stylesheets/'.basename((string)$USER['settings']['style']);
if (!@is_readable($stylesheet)) {
   $stylesheet='stylesheets/phplabware.css';
}
?> 
<TITLE><?php echo "$title" ?></TITLE>
<LINK rel="STYLESHEET" type="text/css" href="<?php echo h($stylesheet)?>">
</HEAD>
<BODY BGCOLOR="#ffffff">
<table width="100%" rules="none" border="0" cellspacing="0" cellpadding="0">
<tr><td>
<table width="100%" rules="none" border="0" cellspacing="0" cellpadding="0" bgcolor="333388">
<tr class='header' bgcolor="333388">
<?php
   // get the time
   $today = date('F j, Y, g:i a');
   // first display the linkbar if activated
   // only show linkbar when we have been authenticated
   if ($active) {
      echo '<td>';
      if ($mode<>'menu')
         echo "$linkbar";
      echo '</td>';
   }

   ?>
      <td align=left>
         <font color="#ffffff"><b><i>
         <?php echo "$today"; ?>
         </i></b></font>
      </td>
      <td align=right>
         <a href="http://phplabware.sourceforge.net">
         <font color="#ffffff"><i>PhpLabWare  
             <?php if ($version) echo "version $version"; ?>&nbsp;</i></font>
         </a>
      </td>
   </tr>
</table>
</td></tr>
<tr><td>
<a name="top"></a>
<!--************************END OF PRINTHEADER**************************-->

<?php
}

/**
 *  Prints footer
 *
 */
function printfooter($db=false,$USER=false) {
?>

<!--********************START OF PRINTFOOTER****************************-->
&nbsp;<br>
<hr>
</td></tr>
</table>
</BODY>
</HTML>

<?php
   include ('./includes/defines_inc.php');
   if ($db && $USER['settings']) {
      if ($USER['permissions2'] & $IP_SETTINGS) {
         $ip=array_map('intval', array_pad(explode('.',$_SERVER['REMOTE_ADDR'] ?? ''),4,0));
         $userid=(int)$USER['id'];
         $settings=$db->qStr(serialize($USER['settings']));
         //$db->debug=true;
         $r=$db->Execute("SELECT id FROM usersettings WHERE userid=$userid AND ip0={$ip[0]} AND ip1={$ip[1]} AND ip2={$ip[2]} AND ip3={$ip[3]}");
         if (!$r || !$r->fields[0]) {
            $id=$db->GenID('usersettings_gen_id_seq');
            $db->Execute("INSERT INTO usersettings (id,userid,ip0,ip1,ip2,ip3,settings) VALUES ($id,$userid,{$ip[0]},{$ip[1]},{$ip[2]},{$ip[3]}, $settings) ");
         } else {
            $db->Execute("UPDATE usersettings SET settings = $settings WHERE id=".(int)$r->fields[0]);
         }
      } else {
         $db->Execute("UPDATE users SET settings=".$db->qStr(serialize($USER["settings"]))."
          WHERE id=".(int)$USER['id']);
      }
   }
}
?>
