<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const PREFIX = 'mconnect_security_headers/';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param string $path Path inside the mconnect_security_headers section, e.g. "hsts/enabled"
     * @return bool
     */
    public function isSetFlag(string $path): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path, ScopeInterface::SCOPE_STORE);
    }

    /**
     * @param string $path Path inside the mconnect_security_headers section, e.g. "referrer/value"
     * @return string
     */
    public function getValue(string $path): string
    {
        return trim((string)$this->scopeConfig->getValue(self::PREFIX . $path, ScopeInterface::SCOPE_STORE));
    }

    /**
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->isSetFlag('general/enabled');
    }
}
