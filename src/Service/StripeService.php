<?php /** @noinspection PhpUnused */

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
use Stripe\PaymentLink;
use Stripe\Price;
use Stripe\StripeClient;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Request;

class StripeService
{
    protected OmniaSettings $omniaSettings;
    protected LoggerChannelInterface $logger;
    protected ?StripeClient $client = NULL;

    /**
     * Metadata key attached to Stripe resources to identify the owning Omnia module.
     */
    public const string METADATA_MODULE_KEY = 'omnia_module';

    public function __construct(
        ConfigFactoryInterface        $configFactory,
        LoggerChannelFactoryInterface $loggerFactory
    )
    {
        $this->omniaSettings = new OmniaSettings($configFactory);
        $this->logger = $loggerFactory->get('omnia');
    }

    /**
     * Gets the initialised Stripe client.
     *
     * @return ?StripeClient The Stripe client instance, or null if the Stripe Secret Key was not configured.
     */
    public function getClient(): ?StripeClient
    {
        if ($this->client) {
            return $this->client;
        }

        if ($stripeSecretKey = $this->omniaSettings->getStripeSecretKey()) {
            $client = new StripeClient($stripeSecretKey);
            $this->client = $client;
            return $client;
        } else {
            $this->logger->error('Stripe Secret Key not set in Omnia Settings.');
            return NULL;
        }
    }

    /**
     * Parses a webhook event out of a request.
     *
     * @param Request $request The request to be parsed.
     *
     * @return ?Event The event object that was parsed, null if the event couldn't be parsed.
     *
     * @throws Exception It's thrown when the Stripe Webhook Key is not configured.
     * @throws UnexpectedValueException If Stripe sends an invalid webhook event.
     * @throws SignatureVerificationException If the webhook signature verification fails.
     */
    public function parseWebhookEvent(Request $request): ?Event
    {
        $webhookSecret = $this->omniaSettings->getStripeWebhookSecret();
        if (empty($webhookSecret)) {
            $this->logger->error('Stripe Webhook Key not set in Omnia Settings.');
            throw new Exception('Stripe Webhook Key not set in Omnia Settings.');
        }

        $payload = $request->getContent();
        $signatureHeader = $request->headers->get('Stripe-Signature');

        try {
            return Webhook::constructEvent($payload, $signatureHeader, $webhookSecret);
        } catch (UnexpectedValueException|SignatureVerificationException $e) {
            $this->logger->error('Unable to construct webhook event. @error', ['@error' => $e->getMessage()]);
            throw $e;
        }
    }


    /**
     * Create a Stripe payment link for the given application.
     *
     * @param array[] $prices An array containing the price IDs and quanitites to be included in the payment link.
     * @param string $module The module machine name that's calling this function.
     * @param ?string[] $metadata Optional: An array containing key pairs to be included in the payment link as metadata.
     *
     * @return ?PaymentLink The payment link object that was created, null if creation failed.
     *
     * @throws Exception It's thrown when the Stripe Secret Key was not configured in Omnia Settings.
     * @throws ApiErrorException It's thrown when the Stripe request did not finish successfuly.
     */
    public function createPaymentLink(array $prices, string $module, ?array $metadata = null): ?PaymentLink
    {
        if (!$this->getClient()) {
            throw new Exception('Stripe Secret Key not set in the module configuration.');
        }

        $linkParameters = [
            'line_items' => $prices,
            'metadata' => array_merge($metadata ?? [], [self::METADATA_MODULE_KEY => $module]),
        ];

        try {
            return $this->client->paymentLinks->create($linkParameters);
        } catch (ApiErrorException $e) {
            $this->logger->error('Payment Link creation error. @error', ['@error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Disables a Stripe payment link.
     *
     * @param string $linkID The ID of the link to be disabled.
     *
     * @return bool A boolean value indicating if the link disabling was successful.
     *
     * @throws Exception It's thrown when the Stripe Secret Key was not configured in Omnia Settings.
     * @throws ApiErrorException It's thrown when the Stripe request did not finish successfuly.
     */
    public function disablePaymentLink(string $linkID): bool
    {
        if (!$this->getClient()) {
            throw new Exception('Stripe Secret Key not set in the module configuration.');
        }

        try {
            $this->client->paymentLinks->update(
                $linkID,
                ['active' => false]
            );
            return true;
        } catch (ApiErrorException $e) {
            $this->logger->error('Payment Link disabling error. @error', ['@error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Gets price object from a given price ID.
     *
     * @param string $priceID The price ID to be retrieved.
     *
     * @return ?Price The price object that was retrieved, null if there was a problem retrieving it.
     *
     * @throws Exception It's thrown when the Stripe Secret Key was not configured in Omnia Settings.
     * @throws ApiErrorException It's thrown when the Stripe request did not finish successfuly.
     */
    public function getPrice(string $priceID): ?Price
    {
        if (!$this->getClient()) {
            throw new Exception('Stripe Secret Key not set in the module configuration.');
        }

        try {
            return $this->client->prices->retrieve($priceID);
        } catch (ApiErrorException $e) {
            $this->logger->error('Unable to get price. @error', ['@error' => $e->getMessage()]);
            throw $e;
        }
    }
}