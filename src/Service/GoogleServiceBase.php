<?php

namespace Drupal\omnia\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\omnia\Config\OmniaSettings;
use Exception;
use Firebase\JWT\JWT;
use Google\Client as GoogleClient;
use Google\Service\Sheets;
use Google\Service\Walletobjects;
use Google\Service\Walletobjects\GenericClass;
use Google\Service\Walletobjects\GenericObject;
use Google\Service\Walletobjects\LocalizedString;
use Google\Service\Walletobjects\TranslatedString;

/**
 * Base service for Google Wallet, Google Sheets, and Google OAuth 2.0.
 */
class GoogleServiceBase {

  /**
   * The Drupal configuration factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The Omnia file service.
   *
   * @var \Drupal\omnia\Service\FileServiceBase
   */
  protected FileServiceBase $fileService;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * The lazily initialised Google API client.
   *
   * @var \Google\Client|null
   */
  protected ?GoogleClient $client = NULL;

  /**
   * The lazily initialised Google Wallet Objects service.
   *
   * @var \Google\Service\Walletobjects|null
   */
  protected ?Walletobjects $walletService = NULL;

  /**
   * Constructs a GoogleServiceBase object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory service.
   * @param \Drupal\omnia\Service\FileServiceBase $fileService
   *   The Omnia file service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    FileServiceBase $fileService,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->configFactory = $configFactory;
    $this->fileService = $fileService;
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * Gets the initialised Google API client.
   *
   * @return \Google\Client|null
   *   The Google client instance, or NULL if configuration is missing or
   *   invalid.
   */
  protected function getClient(): ?GoogleClient {
    if ($this->client) {
      return $this->client;
    }

    $omniaSettings = new OmniaSettings($this->configFactory);

    $clientEmail = $omniaSettings->getGoogleClientEmail();
    $privateKey = $omniaSettings->getGooglePrivateKey();

    if (empty($clientEmail) || empty($privateKey)) {
      $this->logger->error('Google Service Account credentials were not configured.');
      return NULL;
    }

    $privateKey = str_replace("\\n", "\n", $privateKey);

    $authConfig = [
      'type' => 'service_account',
      'project_id' => $omniaSettings->getGoogleProjectID(),
      'private_key_id' => $omniaSettings->getGooglePrivateKeyID(),
      'private_key' => $privateKey,
      'client_email' => $clientEmail,
      'client_id' => $omniaSettings->getGoogleClientID(),
      'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
      'token_uri' => 'https://oauth2.googleapis.com/token',
      'auth_provider_x509_cert_url' => 'https://www.googleapis.com/oauth2/v1/certs',
      'client_x509_cert_url' => 'https://www.googleapis.com/robot/v1/metadata/x509/' . urlencode($clientEmail),
    ];

    try {
      $client = new GoogleClient();
      $client->setApplicationName('Omnia');
      $client->setScopes([Sheets::SPREADSHEETS, Walletobjects::WALLET_OBJECT_ISSUER]);
      $client->setAuthConfig($authConfig);
      $client->setAccessType('offline');
      $this->client = $client;

      $this->walletService = new Walletobjects($this->client);

      return $client;
    }
    catch (Exception $e) {
      $this->logger->error('Failed to initialize Google Client: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Builds a Google OAuth 2.0 authorisation URL.
   *
   * @param string $clientID
   *   The Google OAuth client ID.
   * @param string $clientSecret
   *   The Google OAuth client secret.
   * @param string $redirectURI
   *   The registered callback redirect URI.
   * @param string|null $state
   *   (optional) A CSRF state token stored in the session.
   *
   * @return string
   *   The Google OAuth authorisation URL.
   */
  protected function getAuthURL(
    string $clientID,
    string $clientSecret,
    string $redirectURI,
    ?string $state = NULL,
  ): string {
    $client = new GoogleClient();

    $client->setClientId($clientID);
    $client->setClientSecret($clientSecret);

    $client->setRedirectUri($redirectURI);

    $client->setPrompt('select_account');

    $client->addScope('email');
    $client->addScope('profile');

    if ($state !== NULL) {
      $client->setState($state);
    }

    return $client->createAuthUrl();
  }

  /**
   * Gets a Google Wallet generic class by its class name.
   *
   * @param string $className
   *   The suffix name of the class to retrieve.
   *
   * @return string|null
   *   The full class ID if found, or NULL if not found.
   *
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   * @throws \Google\Service\Exception
   *   Thrown if the Google Wallet API returns an unexpected error.
   */
  protected function getClass(string $className): ?string {
    $client = $this->getClient();
    if (!$client) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    $omniaSettings = new OmniaSettings($this->configFactory);
    $issuerID = $omniaSettings->getGoogleIssuerID();

    $classID = "$issuerID.$className";

    try {
      $this->walletService->genericclass->get($classID);
      return $classID;
    }
    catch (\Google\Service\Exception $error) {
      if (empty($error->getErrors()) || $error->getErrors()[0]['reason'] != 'classNotFound') {
        throw $error;
      }
    }
    return NULL;
  }

  /**
   * Creates a new Google Wallet generic class.
   *
   * @param \Google\Service\Walletobjects\GenericClass $class
   *   The generic class object to create.
   *
   * @return string|null
   *   The ID of the created class, or NULL on failure.
   *
   * @throws \Google\Service\Exception
   *   Thrown if the Google Wallet API request fails.
   */
  protected function createClass(GenericClass $class): ?string {
    $response = $this->walletService->genericclass->insert($class);
    return $response->id;
  }

  /**
   * Generates a signed save-to-wallet JWT link for a given object ID.
   *
   * @param string $objectID
   *   The full Google Wallet generic object ID.
   *
   * @return string
   *   The generated JWT link to save the object to Google Wallet.
   *
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   */
  private function getLink(string $objectID): string {
    if (!$this->getClient()) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    $omniaSettings = new OmniaSettings($this->configFactory);

    $clientEmail = $omniaSettings->getGoogleClientEmail();
    $privateKey = $omniaSettings->getGooglePrivateKey();

    $claims = [
      'iss' => $clientEmail,
      'aud' => 'google',
      'origins' => ['esncy.org'],
      'typ' => 'savetowallet',
      'payload' => [
        'genericObjects' => [
          ['id' => $objectID],
        ],
      ],
    ];

    $token = JWT::encode(
      $claims,
      $privateKey,
      'RS256',
    );

    return "https://pay.google.com/gp/v/save/$token";
  }

  /**
   * Gets a Google Wallet generic object by its object name.
   *
   * @param string $objectName
   *   The suffix name of the object to retrieve.
   *
   * @return string|null
   *   The save-to-wallet link if the object is found, or NULL if not found.
   *
   * @throws \Google\Service\Exception
   *   Thrown if the Google Wallet API returns an unexpected error.
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   Thrown if an underlying HTTP transport error occurs.
   */
  protected function getObject(string $objectName): ?string {
    $client = $this->getClient();
    if (!$client) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    $omniaSettings = new OmniaSettings($this->configFactory);

    $issuerID = $omniaSettings->getGoogleIssuerID();

    $objectID = "$issuerID.$objectName";
    try {
      $this->walletService->genericobject->get($objectID);
      return $this->getLink($objectID);
    }
    catch (\Google\Service\Exception $error) {
      if (empty($error->getErrors()) || $error->getErrors()[0]['reason'] != 'resourceNotFound') {
        throw $error;
      }
      return NULL;
    }
  }


  /**
   * Creates a new Google Wallet generic object.
   *
   * @param \Google\Service\Walletobjects\GenericObject $object
   *   The generic object to create.
   *
   * @return string|null
   *   The save-to-wallet link for the created or existing object.
   *
   * @throws \Google\Service\Exception
   *   Thrown if the Google Wallet API returns an unexpected error.
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   */
  protected function createObject(GenericObject $object): ?string {
    try {
      $inserted = $this->walletService->genericobject->insert($object);
      return $this->getLink($inserted->id);
    }
    catch (\Google\Service\Exception $error) {
      if (!empty($error->getErrors()) && $error->getErrors()[0]['reason'] === 'existingResource') {
        return $this->getLink($object->id);
      }
      throw $error;
    }
  }

  /**
   * Updates an existing Google Wallet generic object.
   *
   * @param \Google\Service\Walletobjects\GenericObject $object
   *   The generic object with updated data.
   *
   * @return bool
   *   TRUE if the object was updated (or does not exist), FALSE on failure.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   Thrown if an underlying HTTP transport error occurs.
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   */
  protected function updateObject(GenericObject $object): bool {
    $client = $this->getClient();
    if (!$client) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    try {
      @$this->walletService->genericobject->get($object->id);
    }
    catch (\Google\Service\Exception) {
      return TRUE;
    }

    try {
      $this->walletService->genericobject->update($object->id, $object);
    }
    catch (\Google\Service\Exception) {
      return FALSE;
    }
    return TRUE;
  }

  /**
   * Deletes (expires) a Google Wallet generic object.
   *
   * @param string $objectID
   *   The full ID of the object to expire.
   *
   * @return bool
   *   TRUE if the object was expired (or does not exist), FALSE on failure.
   *
   * @throws \Exception
   *   Thrown if Google Service Account credentials are not configured.
   */
  protected function deleteObject(string $objectID): bool {
    $client = $this->getClient();
    if (!$client) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    try {
      @$this->walletService->genericobject->get($objectID);
    }
    catch (\Google\Service\Exception) {
      return TRUE;
    }

    $patchObject = new GenericObject([]);
    $patchObject->setState('EXPIRED');
    $patchObject->setTextModulesData([]);
    $patchObject->setImageModulesData([]);
    $patchObject->setHeader(new LocalizedString([
      'defaultValue' => new TranslatedString([
        'language' => 'en-US',
        'value' => '',
      ]),
    ]));

    try {
      $this->walletService->genericobject->patch($objectID, $patchObject);
    }
    catch (\Google\Service\Exception) {
      return FALSE;
    }
    return TRUE;
  }

  /**
   * Uploads a private image to Google Wallet.
   *
   * @param string $fileID
   *   The ID of the Drupal file entity representing the image.
   *
   * @return string
   *   The uploaded private image ID returned by Google Wallet.
   *
   * @throws \Exception
   *   Thrown if the image cannot be read, settings are missing, or the upload
   *   fails.
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   Thrown if the HTTP upload request fails.
   */
  protected function uploadPrivateImage(string $fileID): string {
    $mimeType = $this->fileService->getFileMimeType($fileID);
    $imageContents = $this->fileService->readFile($fileID);
    if (empty($mimeType) || empty($imageContents)) {
      throw new Exception("Unable to read the image file.");
    }

    $client = $this->getClient();
    if (!$client) {
      throw new Exception('Google Service Account credentials were not configured.');
    }

    $omniaSettings = new OmniaSettings($this->configFactory);

    if (!($issuerID = $omniaSettings->getGoogleIssuerID())) {
      throw new Exception('Google Wallet Issuer ID is missing from settings.');
    }

    $httpClient = $client->authorize();
    $response = $httpClient->request(
      'POST',
      "https://walletobjects.googleapis.com/upload/walletobjects/v1/privateContent/$issuerID/uploadPrivateImage",
      [
        'headers' => [
          'Content-Type' => $mimeType,
        ],
        'body' => $imageContents,
      ],
    );

    $status = $response->getStatusCode();
    if ($status < 200 || $status >= 300) {
      throw new Exception("Failed to upload private image to Google Wallet. HTTP Status: $status");
    }

    $result = json_decode((string) $response->getBody(), TRUE);
    if (empty($result['privateImageId'])) {
      throw new Exception("Could not retrieve privateImageId from response.");
    }

    return $result['privateImageId'];
  }

}
