<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\Controller;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Administrator\Helpers\ReferenceTables;
use FP4P\Component\JSports\Site\Services\LogService;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Actions on the list of a reference table.
 */
class ReftablesController extends BaseController
{
    protected $default_view = 'reftables';

    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        $this->registerTask('unpublish', 'publish');
    }

    public function publish(): void
    {
        $state = $this->getTask() === 'publish' ? 1 : 0;

        $this->process(
            'core.edit.state',
            $state ? 'COM_JSPORTS_REFTABLE_N_PUBLISHED' : 'COM_JSPORTS_REFTABLE_N_UNPUBLISHED',
            function ($model, string $key) use ($state) {
                $model->publish($key, $state);

                if ($warning = $model->getUnpublishedWarning($key)) {
                    $this->app->enqueueMessage(htmlspecialchars($warning, ENT_QUOTES, 'UTF-8'), 'warning');
                }
            }
        );
    }

    public function delete(): void
    {
        $this->process(
            'core.delete',
            'COM_JSPORTS_REFTABLE_N_DELETED',
            static fn ($model, string $key) => $model->delete($key)
        );
    }

    /**
     * Run an action on each selected record.  A record that fails does not stop the others.
     */
    private function process(string $permission, string $message, callable $action): void
    {
        $this->checkToken();

        $name       = $this->input->getCmd('table', ReferenceTables::DEFAULT_TABLE);
        $definition = ReferenceTables::get($name);

        $this->setRedirect('index.php?option=com_jsports&view=reftables&table=' . $name);

        if (!$this->app->getIdentity()->authorise($permission, 'com_jsports')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $model = $this->getModel('Reftable', 'Administrator', ['ignore_request' => true]);
        $done  = [];

        // Keys can be text codes, so they are not converted to integers
        foreach ($this->input->get('cid', [], 'array') as $key) {
            try {
                $action($model, (string) $key);
                $done[] = (string) $key;
            } catch (\RuntimeException $e) {
                $this->app->enqueueMessage(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'), 'error');
            }
        }

        if ($done) {
            $this->setMessage(Text::sprintf($message, \count($done)));
            LogService::info(
                'Reference table ' . Text::_($definition['title']) . ': ' . $this->getTask() . ' ' . implode(', ', $done)
            );
        }
    }
}
