<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('_JEXEC') or die;

?>

<h1>Registration Received</h1>

<p>
Thank you! Your registration for <strong><?php echo $this->escape($this->programname); ?></strong> has been received.
Your registration ID is <strong><?php echo (int) $this->data->id; ?></strong>.
</p>
<p>
You should receive a confirmation email at the address you provided on the registration form.
</p>
<p>
If you have any questions or do not receive the confirmation email, please contact SWIBL at info@swibl.org.
</p>
