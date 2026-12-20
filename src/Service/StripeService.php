<?php

namespace Drupal\omnia\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\omnia\Config\OmniaSettings;
use Exception;
use Stripe\Event;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\PaymentIntent;
use Stripe\PaymentLink;
use Stripe\Price;
use Stripe\Product;
use Stripe\Refund;
use Stripe\StripeClient;
use Stripe\Terminal\ConnectionToken;
use Stripe\Terminal\Location;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a centralised wrapper around the Stripe PHP SDK.
 */
class StripeService {

  /**
   * The Omnia settings wrapper.
   *
   * @var \Drupal\omnia\Config\OmniaSettings
   */
  protected OmniaSettings $omniaSettings;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * The lazily initialised Stripe API client.
   *
   * @var \Stripe\StripeClient|null
   */
  protected ?StripeClient $client = NULL;

  /**
   * Metadata key attached to Stripe resources to identify the owning module.
   */
  public const string METADATA_MODULE_KEY = 'omnia_module';

  /**
   * Constructs a StripeService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->omniaSettings = new OmniaSettings($configFactory);
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * Gets the initialised Stripe client.
   *
   * @return \Stripe\StripeClient|null
   *   The Stripe client instance, or NULL if the Stripe Secret Key is not
   *   configured.
   */
  public function getClient(): ?StripeClient {
    if ($this->client) {
      return $this->client;
    }

    if ($stripeSecretKey = $this->omniaSettings->getStripeSecretKey()) {
      $client = new StripeClient($stripeSecretKey);
      $this->client = $client;
      return $client;
    }
    else {
      $this->logger->error('Stripe Secret Key not set in Omnia Settings.');
      return NULL;
    }
  }

  /**
   * Parses and verifies a Stripe webhook event from an HTTP request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming webhook HTTP request.
   *
   * @return \Stripe\Event
   *   The verified Stripe event object.
   *
   * @throws \Exception
   *   Thrown when the Stripe Webhook Secret is not configured.
   * @throws \Stripe\Exception\UnexpectedValueException
   *   Thrown when Stripe sends an invalid webhook payload.
   * @throws \Stripe\Exception\SignatureVerificationException
   *   Thrown when webhook signature verification fails.
   */
  public function parseWebhookEvent(Request $request): Event {
    $webhookSecret = $this->omniaSettings->getStripeWebhookSecret();
    if (empty($webhookSecret)) {
      $this->logger->error('Stripe Webhook Key not set in Omnia Settings.');
      throw new Exception('Stripe Webhook Key not set in Omnia Settings.');
    }

    $payload = $request->getContent();
    $signatureHeader = $request->headers->get('Stripe-Signature');

    try {
      return Webhook::constructEvent($payload, $signatureHeader, $webhookSecret);
    }
    catch (UnexpectedValueException|SignatureVerificationException $e) {
      $this->logger->error('Unable to construct webhook event. @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }


  /**
   * Creates a Stripe payment link tagged with the calling module.
   *
   * @param array[] $prices
   *   An array of line items containing price IDs and quantities.
   * @param string $module
   *   The machine name of the module creating the payment link.
   * @param string[]|null $metadata
   *   (optional) Key-value metadata pairs to attach to the payment link.
   *
   * @return \Stripe\PaymentLink
   *   The created Stripe PaymentLink object.
   *
   * @throws \Exception
   *   Thrown when the Stripe Secret Key is not configured in Omnia Settings.
   * @throws \Stripe\Exception\ApiErrorException
   *   Thrown when the Stripe API request fails.
   */
  public function createPaymentLink(array $prices, string $module, ?array $metadata = NULL): PaymentLink {
    if (!$this->getClient()) {
      throw new Exception('Stripe Secret Key not set in Omnia Settings.');
    }

    $linkParameters = [
      'line_items' => $prices,
      'metadata' => array_merge($metadata ?? [], [self::METADATA_MODULE_KEY => $module]),
    ];

    try {
      return $this->client->paymentLinks->create($linkParameters);
    }
    catch (ApiErrorException $e) {
      $this->logger->error('Payment Link creation error. @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }

  /**
   * Disables a Stripe payment link.
   *
   * @param string $linkID
   *   The ID of the payment link to disable.
   *
   * @return true
   *   TRUE when the link is successfully disabled.
   *
   * @throws \Exception
   *   Thrown when the Stripe Secret Key is not configured in Omnia Settings.
   * @throws \Stripe\Exception\ApiErrorException
   *   Thrown when the Stripe API request fails.
   */
  public function disablePaymentLink(string $linkID): true {
    if (!$this->getClient()) {
      throw new Exception('Stripe Secret Key not set in Omnia Settings.');
    }

    try {
      $this->client->paymentLinks->update(
        $linkID,
        ['active' => FALSE],
      );
      return TRUE;
    }
    catch (ApiErrorException $e) {
      $this->logger->error('Payment Link disabling error. @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }

  /**
   * Retrieves a Stripe price object by ID.
   *
   * @param string $priceID
   *   The Stripe price ID to retrieve.
   *
   * @return \Stripe\Price
   *   The retrieved Stripe Price object.
   *
   * @throws \Exception
   *   Thrown when the Stripe Secret Key is not configured in Omnia Settings.
   * @throws \Stripe\Exception\ApiErrorException
   *   Thrown when the Stripe API request fails.
   */
  public function getPrice(string $priceID): Price {
    if (!$this->getClient()) {
      throw new Exception('Stripe Secret Key not set in Omnia Settings.');
    }

    try {
      return $this->client->prices->retrieve($priceID);
    }
    catch (ApiErrorException $e) {
      $this->logger->error('Unable to get price. @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }

}
