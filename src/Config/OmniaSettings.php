<?php

namespace Drupal\omnia\Config;

/**
 * Provides typed getters and setters for Omnia's global configuration.
 */
class OmniaSettings extends SettingsBase {

  /**
   * {@inheritDoc}
   */
  public static function getConfigName(): string {
    return 'omnia.settings';
  }

  /**
   * Gets whether the Stripe integration is enabled.
   *
   * @return bool
   *   TRUE if the Stripe integration is enabled, FALSE otherwise.
   */
  public function getStripeSwitch(): bool {
    return $this->config->get('switch_stripe') ?? FALSE;
  }

  /**
   * Sets whether the Stripe integration is enabled.
   *
   * @param bool $value
   *   TRUE to enable the Stripe integration, FALSE to disable it.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setStripeSwitch(bool $value): self {
    $this->config->set('switch_stripe', $value);
    return $this;
  }

  /**
   * Gets whether the Google integration is enabled.
   *
   * @return bool
   *   TRUE if the Google integration is enabled, FALSE otherwise.
   */
  public function getGoogleSwitch(): bool {
    return $this->config->get('switch_google') ?? FALSE;
  }

  /**
   * Sets whether the Google integration is enabled.
   *
   * @param bool $value
   *   TRUE to enable the Google integration, FALSE to disable it.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGoogleSwitch(bool $value): self {
    $this->config->set('switch_google', $value);
    return $this;
  }

  /**
   * Gets whether the Apple integration is enabled.
   *
   * @return bool
   *   TRUE if the Apple integration is enabled, FALSE otherwise.
   */
  public function getAppleSwitch(): bool {
    return $this->config->get('switch_apple') ?? FALSE;
  }

  /**
   * Sets whether the Apple integration is enabled.
   *
   * @param bool $value
   *   TRUE to enable the Apple integration, FALSE to disable it.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setAppleSwitch(bool $value): self {
    $this->config->set('switch_apple', $value);
    return $this;
  }

  /**
   * Gets the configured National Organisation ID.
   *
   * @return int|null
   *   The National Organisation entity ID, or NULL if not configured.
   */
  public function getNationalOrganisationID(): ?int {
    return $this->config->get('national_organisation_id');
  }

  /**
   * Sets the National Organisation ID.
   *
   * @param int $value
   *   The National Organisation entity ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setNationalOrganisationID(int $value): self {
    $this->config->set('national_organisation_id', $value);
    return $this;
  }

  /**
   * Gets the active Organisation ID (National Organisation or Section).
   *
   * @return int|null
   *   The Organisation entity ID, or NULL if not configured.
   */
  public function getOrganisationID(): ?int {
    return $this->config->get('organisation_id');
  }

  /**
   * Sets the active Organisation ID.
   *
   * @param int $value
   *   The Organisation entity ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setOrganisationID(int $value): self {
    $this->config->set('organisation_id', $value);
    return $this;
  }

  /**
   * Gets the display name of the active Organisation.
   *
   * @return string|null
   *   The Organisation name, or NULL if not configured.
   */
  public function getOrganisationName(): ?string {
    return $this->config->get('organisation_name');
  }

  /**
   * Sets the display name of the active Organisation.
   *
   * @param string $value
   *   The Organisation display name.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setOrganisationName(string $value): self {
    $this->config->set('organisation_name', $value);
    return $this;
  }

  /**
   * Gets the remote logo URL of the active Organisation.
   *
   * @return string|null
   *   The remote logo URL, or NULL if not configured.
   */
  public function getOrganisationLogoURL(): ?string {
    return $this->config->get('organisation_logo_url');
  }

  /**
   * Sets the remote logo URL of the active Organisation.
   *
   * @param string $value
   *   The remote logo URL.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setOrganisationLogoURL(string $value): self {
    $this->config->set('organisation_logo_url', $value);
    return $this;
  }

  /**
   * Gets whether Section Mode is enabled.
   *
   * @return bool
   *   TRUE if Section Mode is enabled, FALSE otherwise.
   */
  public function getSectionMode(): bool {
    return $this->config->get('section_mode') ?? FALSE;
  }

  /**
   * Sets whether Section Mode is enabled.
   *
   * @param bool $value
   *   TRUE to enable Section Mode, FALSE otherwise.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setSectionMode(bool $value): self {
    $this->config->set('section_mode', $value);
    return $this;
  }

  /**
   * Gets the default sender email address.
   *
   * @return string|null
   *   The sender email address, or NULL if not configured.
   */
  public function getEmailAddress(): ?string {
    return $this->config->get('email_address') ?? NULL;
  }

  /**
   * Sets the default sender email address.
   *
   * @param string $value
   *   The sender email address.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setEmailAddress(string $value): self {
    $this->config->set('email_address', $value);
    return $this;
  }

  /**
   * Gets the default sender display name for outgoing emails.
   *
   * @return string|null
   *   The sender display name, or NULL if not configured.
   */
  public function getEmailName(): ?string {
    return $this->config->get('email_name') ?? NULL;
  }

  /**
   * Sets the default sender display name for outgoing emails.
   *
   * @param string $value
   *   The sender display name.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setEmailName(string $value): self {
    $this->config->set('email_name', $value);
    return $this;
  }

  /**
   * Gets the default HTML footer for outgoing emails.
   *
   * @return string|null
   *   The HTML email footer, or NULL if not configured.
   */
  public function getEmailFooter(): ?string {
    return $this->config->get('email_footer') ?? NULL;
  }

  /**
   * Sets the default HTML footer for outgoing emails.
   *
   * @param string $value
   *   The HTML email footer.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setEmailFooter(string $value): self {
    $this->config->set('email_footer', $value);
    return $this;
  }

  /**
   * Gets the Stripe Secret Key.
   *
   * @return string|null
   *   The Stripe Secret Key, or NULL if not configured.
   */
  public function getStripeSecretKey(): ?string {
    return $this->config->get('stripe_secret_key') ?? NULL;
  }

  /**
   * Sets the Stripe Secret Key.
   *
   * @param string $value
   *   The Stripe Secret Key.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setStripeSecretKey(string $value): self {
    $this->config->set('stripe_secret_key', $value);
    return $this;
  }

  /**
   * Gets the Stripe Webhook signing secret.
   *
   * @return string|null
   *   The Stripe Webhook secret, or NULL if not configured.
   */
  public function getStripeWebhookSecret(): ?string {
    return $this->config->get('stripe_webhook_secret');
  }

  /**
   * Sets the Stripe Webhook signing secret.
   *
   * @param string $value
   *   The Stripe Webhook secret.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setStripeWebhookSecret(string $value): self {
    $this->config->set('stripe_webhook_secret', $value);
    return $this;
  }

  /**
   * Gets the Google Service Account client email.
   *
   * @return string|null
   *   The Google Service Account email, or NULL if not configured.
   */
  public function getGoogleClientEmail(): ?string {
    return $this->config->get('google_client_email') ?? NULL;
  }

  /**
   * Sets the Google Service Account client email.
   *
   * @param string $value
   *   The Google Service Account email.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGoogleClientEmail(string $value): self {
    $this->config->set('google_client_email', $value);
    return $this;
  }

  /**
   * Gets the Google Service Account private key.
   *
   * @return string|null
   *   The PEM-encoded private key, or NULL if not configured.
   */
  public function getGooglePrivateKey(): ?string {
    return $this->config->get('google_private_key') ?? NULL;
  }

  /**
   * Sets the Google Service Account private key.
   *
   * @param string $value
   *   The PEM-encoded private key.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGooglePrivateKey(string $value): self {
    $this->config->set('google_private_key', $value);
    return $this;
  }

  /**
   * Gets the Google Service Account private key ID.
   *
   * @return string|null
   *   The private key ID, or NULL if not configured.
   */
  public function getGooglePrivateKeyID(): ?string {
    return $this->config->get('google_private_key_id') ?? NULL;
  }

  /**
   * Sets the Google Service Account private key ID.
   *
   * @param string $value
   *   The private key ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGooglePrivateKeyID(string $value): self {
    $this->config->set('google_private_key_id', $value);
    return $this;
  }

  /**
   * Gets the Google Cloud project ID.
   *
   * @return string|null
   *   The Google Cloud project ID, or NULL if not configured.
   */
  public function getGoogleProjectID(): ?string {
    return $this->config->get('google_project_id') ?? NULL;
  }

  /**
   * Sets the Google Cloud project ID.
   *
   * @param string $value
   *   The Google Cloud project ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGoogleProjectID(string $value): self {
    $this->config->set('google_project_id', $value);
    return $this;
  }

  /**
   * Gets the Google Service Account client ID.
   *
   * @return string|null
   *   The Google client ID, or NULL if not configured.
   */
  public function getGoogleClientID(): ?string {
    return $this->config->get('google_client_id') ?? NULL;
  }

  /**
   * Sets the Google Service Account client ID.
   *
   * @param string $value
   *   The Google client ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGoogleClientID(string $value): self {
    $this->config->set('google_client_id', $value);
    return $this;
  }

  /**
   * Gets the Google Wallet Issuer ID.
   *
   * @return string|null
   *   The Google Wallet Issuer ID, or NULL if not configured.
   */
  public function getGoogleIssuerID(): ?string {
    return $this->config->get('google_issuer_id') ?? NULL;
  }

  /**
   * Sets the Google Wallet Issuer ID.
   *
   * @param string $value
   *   The Google Wallet Issuer ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setGoogleIssuerID(string $value): self {
    $this->config->set('google_issuer_id', $value);
    return $this;
  }

  /**
   * Gets the Apple Developer Team ID.
   *
   * @return string|null
   *   The 10-character Apple Team ID, or NULL if not configured.
   */
  public function getAppleTeamID(): ?string {
    return $this->config->get('apple_team_id') ?? NULL;
  }

  /**
   * Sets the Apple Developer Team ID.
   *
   * @param string $value
   *   The 10-character Apple Team ID.
   *
   * @return $this
   *   The current settings instance for method chaining.
   */
  public function setAppleTeamID(string $value): self {
    $this->config->set('apple_team_id', $value);
    return $this;
  }

}
