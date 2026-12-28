<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Example cron script that refreshes the JSports standings.
 *
 * 1. Copy this file to your server, OUTSIDE the public web folder.
 * 2. Set a cron key in the JSports options (at least 20 random letters and numbers).
 * 3. Add a cron job:
 *
 *    php /path/to/updatestandings.php site=https://yourleague.org salt=YOUR_KEY
 *
 * "site" must be the exact address of your site, including www if you use it.
 * "salt" must be the same as the cron key in the JSports options.
 */

const USAGE = "Usage: php updatestandings.php site=https://yourleague.org salt=YOUR_KEY\n";

function fail(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

if (PHP_SAPI !== 'cli') {
    exit('This script can only be run from the command line.');
}

if (!function_exists('curl_init')) {
    fail('The PHP curl extension is required.');
}

// Read the name=value options.
$options = [];

foreach (array_slice($argv, 1) as $argument) {
    [$name, $value] = array_pad(explode('=', $argument, 2), 2, '');
    $options[ltrim($name, '-')] = trim($value);
}

$site = rtrim($options['site'] ?? '', '/');
$salt = $options['salt'] ?? '';

if ($site === '' || $salt === '') {
    fail(USAGE);
}

// This has to match the key built in BatchController::updatestandings().
$key = md5('JSports Key For: ' . $site . $salt);

$curl = curl_init($site . '/index.php?option=com_jsports&task=batch.updatestandings');

curl_setopt_array($curl, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query(['validationid' => $key]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT        => 120,
]);

$response = curl_exec($curl);
$status   = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

if ($response === false) {
    fail('Could not reach the site: ' . curl_error($curl));
}

if ($status >= 300 && $status < 400) {
    fail('The site redirected to ' . curl_getinfo($curl, CURLINFO_REDIRECT_URL) . '. Use that address for site=.');
}

if ($status !== 200) {
    fail("The site returned HTTP status {$status}.");
}

if (str_contains($response, 'Invalid Key')) {
    fail('Invalid Key: check that site and salt match your JSports settings.');
}

echo $response . "\n";
