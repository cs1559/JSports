<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * JSports - updatestandings.php
 * This script is designed to be used in a cron job to refresh the standings page and 
 * runs OUTSIDE of Joomla.
 *
 * NOTE:  This script is based on the code originally written by Christopher Mavros
 * ( Mavrosxristoforos.com ) and used in his NSPro Joomla extension.
 * 
 */

function isCli(): bool
{
    return PHP_SAPI === 'cli';
}

function usage(): string
{
    return "Usage:\n"
        . "  php updatestandings.php site=https://yourleague.org salt=YOUR_SALT\n";
}

parse_str(implode('&', array_slice($argv, 1)), $_GET);

$salt = $_GET['salt'];
$resultstring='';

$site = rtrim($_GET['site'] ?? '', '/');

// $site = 'https://swibl.org';
$bkey = md5('JSports Key For: ' . $site . $salt); 

$url = $site.'/index.php?option=com_jsports&task=batch.updatestandings&validationid=' . $bkey;

    if (function_exists('curl_init')) {
        // https://swibl.org/index.php?option=com_jsports&task=refreshStandings
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "&validationid=".$bkey);
        curl_setopt($ch, CURLOPT_FAILONERROR, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
//         curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
//         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    	curl_setopt($ch, CURLOPT_VERBOSE, false);
        $curl_response = curl_exec($ch);
        curl_close($ch);
        $resultstring = 'Rereshing standings ' . "\n" . $curl_response;
    }
    else {
        require_once('HTTP/Request3.php');
        $r = new HTTP_Request2($url, HTTP_Request2::METHOD_POST);
        $page = $r->send();
        $resultstring .= 'Refreshing standings ' . "\n". 'Result: ' . $page->getBody() . "\n\n";
    }

if (!file_exists('cronresults')) { mkdir('cronresults'); }
$file = fopen('cronresults/updatestandings' . date('Y-m-d') . '.txt', "a");
fwrite($file, $resultstring);
fclose($file);

?><!DOCTYPE html>
<head>
<meta charset="utf-8"/>
<title>JSports - Update Standings CRON Results</title>
<style type="text/css">
  .pre { background-color: #F9F9F9; border: 1px solid #D5D5D5; }
</style>
</head>
<body>
<h1>JSports Cron Job Results</h1>
<p>Results: </p>
<pre><?php print $resultstring; ?></pre>
</body>
</html>

