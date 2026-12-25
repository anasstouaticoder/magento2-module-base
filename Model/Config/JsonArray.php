<?php
declare(strict_types=1);

namespace AnassTouatiCoder\Base\Model\Config;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;

final class JsonArray
{
    /**
     * Missing configuration is empty. Invalid configuration must never become an empty replacement.
     *
     * @param mixed $value
     * @throws LocalizedException
     */
    public static function decode($value, Json $serializer): array
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return [];
        }

        if (is_string($value)) {
            try {
                $value = $serializer->unserialize($value);
            } catch (\InvalidArgumentException $exception) {
                throw new LocalizedException(__('The configuration contains invalid JSON.'), $exception);
            }
        }

        if (!is_array($value)) {
            throw new LocalizedException(__('The configuration must contain a JSON object or array.'));
        }

        return $value;
    }
}
