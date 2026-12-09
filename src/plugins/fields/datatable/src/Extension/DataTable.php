<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Fields\DataTable\Extension;

use Joomla\CMS\Event\CustomFields\BeforePrepareFieldEvent;
use Joomla\CMS\Form\Form;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;
use Yepr\Plugin\Fields\DataTable\Table\TableValue;

\defined('_JEXEC') or die;

/**
 * Fields plugin "Data Table": a small table with a caption and real header cells as a custom field.
 *
 * Most of the work is done by FieldsPlugin, by convention:
 * - tmpl/datatable.php makes "datatable" a field type, and renders its value on the site;
 * - params/datatable.xml holds the options of one field; the plugin's own options are the defaults;
 * - every option becomes an attribute of the `<field>` element in the item's edit form.
 *
 * What this class adds:
 * - the form field is our own, namespaced one, so the `<field>` element says where to find it;
 * - the web services (API) get the table as a structure, not as a JSON string.
 *
 * @since  0.1.0
 */
final class DataTable extends FieldsPlugin implements SubscriberInterface
{
	/**
	 * Where the form field DatatableField is.
	 *
	 * @since  0.1.0
	 */
	private const FIELD_PREFIX = 'Yepr\\Plugin\\Fields\\DataTable\\Field';

	/**
	 * Returns an array of events this subscriber will listen to.
	 *
	 * @return  array<string, string>
	 *
	 * @since   0.1.0
	 */
	public static function getSubscribedEvents(): array
	{
		return array_merge(parent::getSubscribedEvents(), [
			'onCustomFieldsBeforePrepareField' => 'beforePrepareField',
		]);
	}

	/**
	 * Build the `<field>` element of the item's edit form.
	 *
	 * FieldsPlugin builds it with type="datatable" and all options as attributes. Joomla's form only
	 * knows its own form fields and those of registered namespaces, so we add `addfieldprefix`:
	 * the Form registers it before it creates the field.
	 *
	 * @param   \stdClass    $field   The field.
	 * @param   \DOMElement  $parent  The field node parent.
	 * @param   Form         $form    The form.
	 *
	 * @return  ?\DOMElement
	 *
	 * @since   0.1.0
	 */
	public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form)
	{
		$fieldNode = parent::onCustomFieldsPrepareDom($field, $parent, $form);

		if (!$fieldNode) {
			return $fieldNode;
		}

		$fieldNode->setAttribute('addfieldprefix', self::FIELD_PREFIX);

		return $fieldNode;
	}

	/**
	 * Before the value is rendered: give the API the table itself.
	 *
	 * The API shows `$field->apivalue` when it is set, and the stored value (a JSON string) when
	 * not. A client then has to decode a string inside the JSON; with apivalue it gets an object.
	 *
	 * @param   BeforePrepareFieldEvent  $event  The event.
	 *
	 * @return  void
	 *
	 * @since   0.1.0
	 */
	public function beforePrepareField(BeforePrepareFieldEvent $event): void
	{
		$app = $this->getApplication();

		if ($app === null || !$app->isClient('api')) {
			return;
		}

		// FieldsHelper::getFields() passes the field as a stdClass.
		$field = $event->getField();

		if (!$field instanceof \stdClass || !$this->isTypeSupported($field->type ?? '')) {
			return;
		}

		$table = TableValue::fromStored($field->value);

		$field->apivalue = $table->isEmpty() ? null : $table->toArray();
	}
}
