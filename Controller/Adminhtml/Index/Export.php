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
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Csv;
use Magento\Framework\Filesystem;

class Export extends DataMigration
{
    /** @var Filesystem */
    private $filesystem;

    public function __construct(
        HttpRequest $request,
        FileFactory $fileFactory,
        Csv $csv,
        Config $config,
        Filesystem $filesystem
    ) {
        $this->filesystem = $filesystem;
        parent::__construct($request, $fileFactory, $csv, $config);
    }

    public function execute()
    {
        try {
            $this->CSVdata = $this->config->getCSVContent($this->xmlPath, $this->websiteId, $this->storeId);
        } catch (LocalizedException $exception) {
            return (new Raw())->setHttpResponseCode(422)->setContents('');
        }

        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::TMP);
        $path = 'base-export-' . bin2hex(random_bytes(16)) . '.csv';
        $file = $directory->openFile($path, 'x');
        try {
            try {
                $file->writeCsv($this->CSVHeader);
                foreach ($this->CSVdata ?? [] as $row) {
                    $rowData = [];
                    foreach ($row as $column) {
                        $rowData[] = is_array($column) ? implode(',', $column) : $column;
                    }
                    if ($rowData) {
                        $file->writeCsv($rowData);
                    }
                }
            } finally {
                $file->close();
            }

            return $this->fileFactory->create(
                'data.csv',
                ['type' => 'filename', 'value' => $path, 'rm' => true],
                DirectoryList::TMP
            );
        } catch (\Throwable $exception) {
            $directory->delete($path);
            throw $exception;
        }
    }
}
