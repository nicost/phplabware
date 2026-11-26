<?php
// not a page: refuse direct requests
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(403); exit; }
// one-off maintenance script: it changes data without any authentication, so never run it over the web
if (PHP_SAPI!=='cli')
   exit("Run this script from the command line.\n");
//include ('./include.php');
include('includes/defines_inc.php');
include('includes/functions_inc.php');
include('includes/init_inc.php');
include('includes/db_inc.php');

// This might take a while:
ini_set('max_execution_time','0');

// For the sake of full text searches, from now on only store the first page on which a word occurred.  Here, we delete all entries with later occurrences:

function clean_text_column($db, $table)
{
   $result=array('totalcounter'=>0,'delcounter'=>0);
   $r=$db->Execute("SELECT wordid,fileid,pagenr,recordid FROM $table ORDER BY pagenr");
   while ($r && !$r->EOF) {
      $result['totalcounter']+=1;
      if ($result['totalcounter'] % 100 == 0 ) {
         echo $result['totalcounter']; 
      } else {
         echo '.';
      }
      $rdouble=$db->Execute("SELECT wordid,fileid,pagenr,recordid FROM $table WHERE wordid={$r->fields[0]} AND fileid={$r->fields[1]} AND recordid={$r->fields[3]} ORDER BY pagenr");
       $rdouble->MoveNext();
       if ($rdouble->RecordCount() > 1) {
          while (!$rdouble->EOF) {
             $db->Execute("DELETE FROM $table WHERE wordid={$rdouble->fields[0]} AND fileid={$rdouble->fields[1]} AND pagenr={$rdouble->fields[2]} AND recordid={$rdouble->fields[3]}");
             $result['delcounter']+=1;
             $rdouble->MoveNext();
          }
       }
      $r->MoveNext();
   }
   return ($result);
}

$table='files_10003_wi_9';
$result=clean_text_column($db, $table);
if (!isset($result['delcounter'])) $result['delcounter']=0;
echo "Deleted {$result['delcounter']} records outof a total of {$result['totalcounter']} from table: $table.<br>\n";
?>
