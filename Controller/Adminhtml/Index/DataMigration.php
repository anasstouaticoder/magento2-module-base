<?php
/**
 * Copyright (c) 2023
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */
declare(strict_types=1);

namespace AnassTouatiCoder\Base\Controller\Adminhtml\Index;

use AnassTouatiCoder\Base\Model\Config;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Csv;

abstract class DataMigration implements HttpPostActionInterface
{
    /**
     * @var int
     */
    protected $websiteId;

    /**
     * @var int
     */
    protected $storeId;

    /**
     * @var HttpRequest
     */
    protected $request;

    /**
     * @var FileFactory
     */
    protected $fileFactory;

    /**
     * @var array
     */
    protected $CSVHeader;

    /**
     * @var Csv
     */
    protected $csv;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var array
     */
    protected $CSVdata;

    /**
     * @var string
     */
    protected $xmlPath;

    /**
     * @var array
     */
    protected $fields;

    /** @var bool[] */
    protected $requiredFields = [];

    /**
     * @param HttpRequest $request
     * @param FileFactory $fileFactory
     * @param Csv $csv
     * @param Config $config
     */
    public function __construct(
        HttpRequest   $request,
        FileFactory   $fileFactory,
        Csv           $csv,
        Config        $config
    ) {
        $this->request = $request;
        $this->fileFactory = $fileFactory;
        $this->csv = $csv;
        $this->config = $config;
        $this->initScopeIds();
        $this->initDataConfig();
    }

    /**
     * @return void
     */
    protected function initScopeIds(): void
    {
        // Older cached import scripts sent the website ID under a misspelled key.
        $websiteId = $this->request->getParam('website_id', $this->request->getParam('webiste_id'));
        $this->websiteId = $this->parseScopeId($websiteId);
        $this->storeId = $this->parseScopeId($this->request->getParam('store_id'));
        if ($this->websiteId && $this->storeId) {
            throw new LocalizedException(__('Select a single configuration scope.'));
        }
    }

    private function parseScopeId($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($id === false) {
            throw new LocalizedException(__('Invalid configuration scope ID.'));
        }
        return $id;
    }

    /**
     * @return string|null
     */
    protected function getDataConfig(): ?string
    {
        return $this->request->getParam('data_config');
    }

    /**
     * @return void
     */
    protected function initDataConfig(): void
    {
        $dataConfig = $this->config->getConfigData($this->getDataConfig());
        $this->xmlPath = $dataConfig['table_config'];
        foreach ($dataConfig['field_list'] as $element) {
            $this->CSVHeader[] = $element['label'];
            $this->fields[$element['name']] = $element['type'];
            $this->requiredFields[$element['name']] = !empty($element['required']);
        }
    }
}
