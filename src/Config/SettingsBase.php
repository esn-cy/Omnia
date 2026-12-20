<?php

namespace Drupal\omnia\Config;

use Drupal\Core\Config\Config;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;

/**
 * Provides a base class for strongly-typed Drupal configuration wrappers.
 */
abstract class SettingsBase {

  /**
   * Gets the Drupal configuration object name.
   *
   * @return string
   *   The configuration machine name.
   */
  abstract public static function getConfigName(): string;

  /**
   * The underlying Drupal configuration object.
   *
   * @var \Drupal\Core\Config\Config|\Drupal\Core\Config\ImmutableConfig
   */
  protected Config|ImmutableConfig $config;

  /**
   * Constructs a SettingsBase wrapper.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The Drupal configuration factory service.
   * @param bool $editable
   *   (optional) Whether to load an editable configuration object. Defaults to
   *   FALSE.
   */
  public function __construct(ConfigFactoryInterface $config_factory, bool $editable = FALSE) {
    if ($editable) {
      $this->config = $config_factory->getEditable(static::getConfigName());
    }
    else {
      $this->config = $config_factory->get(static::getConfigName());
    }
  }

  /**
   * Saves changes to the editable configuration object.
   */
  public function save(): void {
    $this->config->save();
  }

}
