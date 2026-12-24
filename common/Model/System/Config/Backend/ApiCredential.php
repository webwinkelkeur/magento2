<?php

namespace Valued\Magento2\Model\System\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use Valued\Magento2\Model\ApiCredentials;

class ApiCredential extends Value {
    public function beforeSave() {
        $value = $this->getValue();
        if ($value !== null && $value !== '') {
            if (basename($this->getPath()) === 'webshop_id') {
                if (!ApiCredentials::validWebshopId($value)) {
                    throw new LocalizedException(__('Enter a valid positive Webshop ID.'));
                }
            } elseif (!ApiCredentials::validApiKey($value)) {
                throw new LocalizedException(__('Enter the API key from your dashboard.'));
            }
        }

        return parent::beforeSave();
    }
}
