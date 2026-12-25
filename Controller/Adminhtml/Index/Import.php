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
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Csv;
use Magento\Framework\Message\ManagerInterface;

class Import extends DataMigration
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @param HttpRequest $request
     * @param FileFactory $fileFactory
     * @param Csv $csv
     * @param Config $config
     * @param JsonFactory $jsonFactory
     * @param ManagerInterface $messageManager
     */
    public function __construct(
        HttpRequest      $request,
        FileFactory      $fileFactory,
        Csv              $csv,
        Config           $config,
        JsonFactory      $jsonFactory,
        ManagerInterface $messageManager
    ) {
        $this->jsonFactory = $jsonFactory;
        $this->messageManager = $messageManager;

        parent::__construct(
            $request,
            $fileFactory,
            $csv,
            $config
        );
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();
        if (!$this->request->isPost()) {
            $message = __('No file uploaded');
            $this->messageManager->addErrorMessage($message);
        } else {
            $fileContainer = $this->request->getFiles('import_file');
            if (isset($fileContainer['tmp_name'])) {
                try {
                    $importData = $this->csv->getData($fileContainer['tmp_name']);
                    $this->validateHeader(array_shift($importData));
                    $dataToImport = $this->prepareDataToImport($importData);
                    if (!$dataToImport) {
                        throw new LocalizedException(__('The CSV file contains no data rows.'));
                    }

                    $this->config->saveCSVContent($this->xmlPath, $dataToImport, $this->websiteId, $this->storeId);
                    $message = __('Items have been imported.');
                    $this->messageManager->addSuccessMessage($message);
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                    $this->messageManager->addErrorMessage($message);
                }
            } else {
                $message = __('Please upload a file and submit');
                $this->messageManager->addErrorMessage($message);
            }
        }
        return $result->setData([$message]);
    }

    private function validateHeader(?array $header): void
    {
        if (!$header || $header === [null]) {
            throw new LocalizedException(__('The CSV header is missing.'));
        }

        // A UTF-8 BOM prevents fgetcsv from recognizing the first quoted label.
        if (strncmp((string)$header[0], "\xEF\xBB\xBF", 3) === 0) {
            $header[0] = str_getcsv(substr($header[0], 3), ',', '"', '\\')[0];
        }
        if ($header !== $this->CSVHeader) {
            throw new LocalizedException(__('Invalid CSV header. Expected: %1', implode(', ', $this->CSVHeader)));
        }
    }

    /**
     * @param array $importData
     * @return array
     * @throws LocalizedException
     */
    protected function prepareDataToImport($importData): array
    {
        $dataToImport = [];
        foreach ($importData as $index => $data) {
            if ($data === [null]) {
                continue;
            }

            $rowNumber = $index + 2;
            if (count($data) !== count($this->fields)) {
                throw new LocalizedException(
                    __('CSV row %1: expected %2 columns, found %3.', $rowNumber, count($this->fields), count($data))
                );
            }
            if ($data === $this->CSVHeader) {
                throw new LocalizedException(__('CSV row %1: repeated header.', $rowNumber));
            }

            $row = [];
            $column = 0;
            foreach ($this->fields as $field => $fieldType) {
                $value = $data[$column];
                if (!empty($this->requiredFields[$field]) && trim((string)$value) === '') {
                    throw new LocalizedException(
                        __('CSV row %1: %2 is required.', $rowNumber, $this->CSVHeader[$column])
                    );
                }
                $row[$field] = $fieldType === 'select' ? [$value] : $value;
                $column++;
            }
            $dataToImport[uniqid('_')] = $row;
        }

        return $dataToImport;
    }
}
