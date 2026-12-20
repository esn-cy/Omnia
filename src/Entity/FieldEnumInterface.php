<?php

namespace Drupal\omnia\Entity;

use BackedEnum;

/**
 * Defines the interface for enums describing Drupal entity base fields.
 */
interface FieldEnumInterface extends BackedEnum {

  /**
   * Retrieves the human-readable label for the field.
   *
   * @return string
   *   The field label.
   */
  public function label(): string;

  /**
   * Retrieves the Drupal field type (e.g. 'string', 'email', 'datetime').
   *
   * @return string
   *   The field type.
   */
  public function type(): string;

  /**
   * Determines whether the field is required.
   *
   * @return bool
   *   TRUE if required, FALSE otherwise.
   */
  public function required(): bool;

  /**
   * Determines whether the field must be unique.
   *
   * @return bool
   *   TRUE if unique, FALSE otherwise.
   */
  public function unique(): bool;

  /**
   * Determines whether the field has unlimited cardinality.
   *
   * @return bool
   *   TRUE if unlimited cardinality, FALSE otherwise.
   */
  public function unlimitedCardinality(): bool;

  /**
   * Retrieves the default value for the field.
   *
   * @return mixed
   *   The default value, or NULL if there is no default.
   */
  public function default(): mixed;

  /**
   * Retrieves additional settings for the field (e.g. max_length).
   *
   * @return array
   *   An associative array of field settings.
   */
  public function settings(): array;

}
