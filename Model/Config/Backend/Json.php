<?php
/*
 * Copyright (c) 2024
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */

declare(strict_types=1);

namespace AnassTouatiCoder\Base\Model\Config\Backend;

use AnassTouatiCoder\Base\Model\Config\JsonArray;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json as MagentoJson;

class Json extends Value
{
    /**
     * @var MagentoJson
     */
    protected $json;

    public function __construct(
        Context              $context,
        Registry             $registry,
        ScopeConfigInterface $config,
        TypeListInterface    $cacheTypeList,
        MagentoJson          $json,
        ?AbstractResource     $resource = null,
        ?AbstractDb           $resourceCollection = null,
        array                $data = []
    ) {
        $this->json = $json;
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data
        );
    }

    /**
     * Before save, encode data to JSON
     *
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        // A save request uses a fresh backend instance, so check the stored value again.
        $previous = JsonArray::decode($this->getOldValue(), $this->json);
        $value = $this->getValue();
        if ($previous && ($value === null || (is_string($value) && trim($value) === ''))) {
            throw new LocalizedException(__('Cannot replace a saved configuration with a missing JSON value.'));
        }
        if (is_array($value)) {
            try {
                $this->setValue($this->json->serialize($value));
            } catch (\InvalidArgumentException $exception) {
                throw new LocalizedException(__('Unable to encode configuration data as JSON.'), $exception);
            }
        } else {
            JsonArray::decode($value, $this->json);
        }

        return parent::beforeSave();
    }

    /**
     * After load, decode data from JSON
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        try {
            $this->setValue(JsonArray::decode($this->getValue(), $this->json));
        } catch (LocalizedException $exception) {
            // Keep the original value so ImageSize can show a warning instead of submitting blank inputs.
        }

        return parent::_afterLoad();
    }
}
