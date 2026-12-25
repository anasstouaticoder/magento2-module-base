<?php
/**
 * Copyright (c) 2023
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */
declare(strict_types=1);

namespace AnassTouatiCoder\Base\Block\Adminhtml\Form;

use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\CollectionFactory;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Data\Form\Element\Multiselect;
use Magento\Framework\Escaper;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
/**
 * Todo Move this class to AnassTouatiCoder\Base\Block\Adminhtml\Form\Element
 */
class MultiSelectChooser extends Multiselect
{
    /**
     * @var Json
     */
    private $json;

    /**
     * @param Factory $factoryElement
     * @param CollectionFactory $factoryCollection
     * @param Escaper $escaper
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Factory           $factoryElement,
        CollectionFactory $factoryCollection,
        Escaper           $escaper,
        Json              $json,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null,
        ?Random $random = null
    ) {
        $this->json = $json;

        parent::__construct($factoryElement, $factoryCollection, $escaper, $data, $secureRenderer, $random);
        $this->setNoWrapAsAddon(true);
    }

    /**
     * @return string
     */
    public function getElementHtml()
    {
        $this->addClass('admin__field-control admin__control-grouped');
        $name = $this->getOriginalName();
        $scope = $this->_escaper->escapeHtmlAttr($this->json->serialize($this->getComponentName()));
        $disabled = $this->getDisabled() ? ' disabled="disabled"' : '';
        $attributes = $disabled;
        foreach (['title', 'class', 'size', 'tabindex', 'data-form-part', 'data-role', 'data-action'] as $key) {
            $value = $this->getData($key);
            if (is_scalar($value)) {
                $attributes .= ' ' . $key . '="' . $this->_escaper->escapeHtmlAttr($value) . '"';
            }
        }

        return <<<HTML
<div id="{$this->getHtmlId()}"{$attributes} {$this->_getUiId()}
     data-bind="scope: {$scope}" data-index="index">
<!-- ko foreach: elems() -->
<input type="hidden" name="{$name}" data-bind="value: value"{$disabled}>
<!-- ko template: elementTmpl --><!-- /ko -->
<!-- /ko -->
</div>
{$this->getAfterElementHtml()}
HTML;
    }

    private function getComponentName(): string
    {
        // Magento's getName() returns an HTML-escaped name. JSON needs the original text.
        return html_entity_decode($this->getOriginalName(), ENT_QUOTES, 'UTF-8');
    }

    /**
     * get Original name without []
     * @return mixed
     */
    protected function getOriginalName()
    {
        return AbstractElement::getName();
    }

    /**
     * get Original name without []
     * @return mixed
     */
    public function getName()
    {
        return AbstractElement::getName();
    }

    /**
     * @return string
     */
    public function getAfterElementHtml()
    {
        $name = $this->getComponentName();
        $child = 'select_' . $name;
        $select = [
            'component' => 'AnassTouatiCoder_Base/js/multiselect-chooser',
            'config' => [
                'filterOptions' => true,
                'disableLabel' => true,
                'chipsEnabled' => true,
                'levelsVisibility' => '1',
                'elementTmpl' => 'ui/grid/filters/elements/ui-select',
                'targetElementName' => $name,
                'options' => $this->getItems(),
                'value' => $this->getValues(),
                'listens' => [
                    'index=create_category:responseData' => 'setParsed',
                    'newOption' => 'toggleOptionSelected'
                ],
                'config' => ['dataScope' => $child, 'sortOrder' => 10]
            ]
        ];
        $components = [$name => ['component' => 'uiComponent', 'children' => [$child => $select]]];
        $init = ['*' => ['Magento_Ui/js/core/app' => ['components' => $components]]];
        // Keep angle brackets out of the script body without HTML-encoding the JSON.
        $json = str_replace(['<', '>'], ['\u003C', '\u003E'], $this->json->serialize($init));

        return '<script type="text/x-magento-init">' . $json . '</script>';
    }

    /**
     * @return array
     */
    public function getItems()
    {
        $sourceArray = [];
        foreach ($this->getData('values') as $value) {
            $sourceArray[] = [
                'is_active' => 1,
                'label' => $value['label'],
                'value' => $value['value'],
                "__disableTmpl" => 0,
            ];
        }

        return $sourceArray;
    }

    /**
     * @return array
     */
    public function getValues()
    {
        $values = $this->getValue();
        if (!is_array($values) && !is_null($values)) {
            $values = explode(',', $values);
        }
        if (empty($values)) {
            return [];
        }

        return $values;
    }
}
