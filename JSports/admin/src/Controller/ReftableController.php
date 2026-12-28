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
 * Add, edit and save one record of a reference table.
 */
class ReftableController extends BaseController
{
    protected $default_view = 'reftable';

    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        $this->registerTask('apply', 'save');
        $this->registerTask('save2new', 'save');
    }

    public function add(): void
    {
        $this->open('');
    }

    public function edit(): void
    {
        $this->open($this->input->getString('key', ''));
    }

    public function cancel(): void
    {
        $this->checkToken();
        $this->app->setUserState($this->getModel('Reftable')->getDataContext(), null);
        $this->setRedirect($this->listUrl());
    }

    public function save(): void
    {
        $this->checkToken();

        $key  = $this->input->getString('key', '');
        $user = $this->app->getIdentity();

        if (!$user->authorise($key === '' ? 'core.create' : 'core.edit', 'com_jsports')) {
            $this->setRedirect($this->listUrl());
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $model = $this->getModel('Reftable');
        $data  = $this->input->post->get('jform', [], 'array');

        try {
            $form  = $model->getForm($data, false);
            $valid = $model->validate($form, $data);

            if ($valid === false) {
                $errors = array_map(
                    static fn ($error) => $error instanceof \Exception ? $error->getMessage() : (string) $error,
                    $model->getErrors()
                );

                throw new \RuntimeException(implode("\n", $errors));
            }

            $saved = $model->save($valid, $key);
        } catch (\RuntimeException $e) {
            // Keep what was entered and return to the form
            $this->app->setUserState($model->getDataContext(), $data);
            $this->setRedirect($this->editUrl($key));
            $this->setMessage(nl2br(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')), 'error');

            return;
        }

        $this->app->setUserState($model->getDataContext(), null);
        $this->setMessage(Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));

        if ($warning = $model->getUnpublishedWarning($saved)) {
            $this->app->enqueueMessage(htmlspecialchars($warning, ENT_QUOTES, 'UTF-8'), 'warning');
        }

        LogService::info(
            'Reference table ' . Text::_($model->getDefinition()['title']) . ': '
            . ($key === '' ? 'added ' : 'updated ') . $saved
        );

        $this->setRedirect(
            match ($this->getTask()) {
                'apply'    => $this->editUrl($saved),
                'save2new' => $this->editUrl(''),
                default    => $this->listUrl(),
            }
        );
    }

    /**
     * Open the form with values from the database, not values left over from a failed save.
     */
    private function open(string $key): void
    {
        $this->app->setUserState($this->getModel('Reftable')->getDataContext(), null);
        $this->setRedirect($this->editUrl($key));
    }

    private function tableName(): string
    {
        return ReferenceTables::get($this->input->getCmd('table', ReferenceTables::DEFAULT_TABLE))['name'];
    }

    private function listUrl(): string
    {
        return 'index.php?option=com_jsports&view=reftables&table=' . $this->tableName();
    }

    private function editUrl(string $key): string
    {
        return 'index.php?option=com_jsports&view=reftable&layout=edit&table=' . $this->tableName()
            . ($key === '' ? '' : '&key=' . rawurlencode($key));
    }
}
