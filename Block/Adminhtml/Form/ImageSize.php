<?php

/*
 * Copyright (c) 2024
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */

declare(strict_types=1);

namespace AnassTouatiCoder\Base\Block\Adminhtml\Form;

use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Config\Block\System\Config\Form\Field;

class ImageSize extends Field
{
    protected function _getElementHtml(AbstractElement $element)
    {
        $value = $element->getValue();
        if (!is_array($value) && $value !== null && $value !== '') {
            return $this->_escaper->escapeHtml((string)__('The saved image size is invalid. No changes were made.'));
        }
        $disabled = $element->getDisabled() ? ' disabled="disabled"' : '';
        $html = '<div style="display: flex; gap: 10px;">';
        foreach (['width' => __('Width'), 'height' => __('Height')] as $key => $label) {
            $dimension = $value[$key] ?? '';
            $html .= sprintf(
                '<input type="number" name="%s[%s]" value="%s" placeholder="%s" style="width:100px"%s />',
                $element->getName(),
                $key,
                $this->_escaper->escapeHtmlAttr(is_scalar($dimension) ? $dimension : ''),
                $this->_escaper->escapeHtmlAttr((string)$label),
                $disabled
            );
        }
        return $html . '</div>';
    }
}
