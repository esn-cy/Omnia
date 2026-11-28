<?php

namespace Drupal\omnia\Config;

use Drupal\Core\Config\Config;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;

abstract class SettingsBase
{
    abstract static function getConfigName(): string;

    protected Config|ImmutableConfig $config;

    public function __construct(ConfigFactoryInterface $config_factory, bool $editable = false) {
        if ($editable) {
            $this->config = $config_factory->getEditable(self::getConfigName());
        } else {
            $this->config = $config_factory->get(self::getConfigName());
        }
    }

    public function save(): void {
        $this->config->save();
    }
}