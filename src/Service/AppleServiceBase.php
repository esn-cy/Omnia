<?php

namespace Drupal\omnia\Service;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use PKPass\PKPass;
use PKPass\PKPassException;

/**
 * Base service for Apple Wallet passes, APNs updates, and Sign in with Apple.
 */
class AppleServiceBase {

  /**
   * The Omnia file service.
   *
   * @var \Drupal\omnia\Service\FileServiceBase
   */
  protected FileServiceBase $fileService;

  /**
   * The HTTP client service.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected ClientInterface $httpClient;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs an AppleServiceBase object.
   *
   * @param \Drupal\omnia\Service\FileServiceBase $fileService
   *   The Omnia file service.
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The HTTP client service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    FileServiceBase $fileService,
    ClientInterface $httpClient,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->fileService = $fileService;
    $this->httpClient = $httpClient;
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * Builds a Sign in with Apple OAuth authorisation URL.
   *
   * @param string $clientID
   *   The Apple Services ID (client ID).
   * @param string $redirectURI
   *   The registered callback redirect URI.
   * @param string|null $state
   *   (optional) A signed stateless state parameter for CSRF protection.
   *
   * @return string
   *   The Sign in with Apple authorisation URL.
   */
  protected function getAuthURL(string $clientID, string $redirectURI, ?string $state = NULL): string {
    $params = [
      'client_id' => $clientID,
      'redirect_uri' => $redirectURI,
      'response_type' => 'code id_token',
      'scope' => 'name email',
      'response_mode' => 'form_post',
    ];

    if ($state !== NULL) {
      $params['state'] = $state;
    }

    return 'https://appleid.apple.com/auth/authorize?' . http_build_query($params);
  }

  /**
   * Creates a signed Apple Wallet .pkpass archive.
   *
   * @param array $passData
   *   An associative array representing the pass.json payload.
   * @param array $images
   *   An associative array mapping target filenames in the pass to local paths.
   * @param string $certificateP12
   *   The raw P12 certificate string.
   * @param string $certificatePassword
   *   The password for the P12 certificate.
   *
   * @return string|null
   *   The created .pkpass binary data, or NULL if creation failed.
   *
   * @throws \Exception
   *   Thrown if the underlying PKPass builder fails unexpectedly.
   */
  protected function createPass(
    array $passData,
    array $images,
    string $certificateP12,
    string $certificatePassword,
  ): ?string {
    $pass = new PKPass();

    $pass->setCertificateString($certificateP12);
    $pass->setCertificatePassword($certificatePassword);

    $pass->setData($passData);

    foreach ($images as $name => $path) {
      $pass->addFile($path, $name);
    }

    try {
      return $pass->create();
    }
    catch (PKPassException $e) {
      $this->logger->error('Apple Wallet Pass creation failed: ' . $e->getMessage());
      return NULL;
    }
  }

  /**
   * Sends an update notification via Apple Push Notification service (APNs).
   *
   * @param string $pushToken
   *   The device push token.
   * @param string $passTypeID
   *   The Apple Pass Type Identifier used as the apns-topic header.
   * @param string $certificatePEM
   *   The raw PEM certificate string.
   * @param string $certificatePassword
   *   The password for the PEM certificate.
   *
   * @return bool
   *   TRUE if the notification was sent successfully, FALSE otherwise.
   */
  protected function sendUpdateNotification(
    string $pushToken,
    string $passTypeID,
    string $certificatePEM,
    string $certificatePassword,
  ): bool {
    $certificatePath = $this->fileService->getTemporaryFile('apns_cert_', '.pem');

    try {
      file_put_contents($certificatePath, $certificatePEM);

      $this->httpClient->request('POST', "https://api.push.apple.com/3/device/$pushToken", [
        'version' => '2.0',
        'body' => '{}',
        'cert' => [$certificatePath, $certificatePassword],
        'headers' => [
          'apns-topic' => $passTypeID,
        ],
      ]);

      return TRUE;
    }
    catch (GuzzleException $e) {
      $this->logger->error(
        'APNs Push Failed for token @token: @error',
        ['@token' => $pushToken, '@error' => $e->getMessage(),],
      );

      if (method_exists($e, 'hasResponse') && $e->hasResponse()) {
        /** @var RequestException $e */
        $responseBody = (string) $e->getResponse()->getBody();
        $statusCode = $e->getResponse()->getStatusCode();
        $this->logger->error('APNs Error Details (@code): @body', ['@code' => $statusCode, '@body' => $responseBody]);
      }

      return FALSE;
    }
    finally {
      if (file_exists($certificatePath)) {
        unlink($certificatePath);
      }
    }
  }

}
