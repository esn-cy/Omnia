<?php

namespace Drupal\omnia\Controller;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Exception;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use UnexpectedValueException;

/**
 * Base controller for handling Sign in with Apple OAuth callbacks.
 */
abstract class AppleAuthControllerBase extends ControllerBase {

  /**
   * The HTTP client service.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected ClientInterface $httpClient;

  /**
   * The Drupal site settings service.
   *
   * @var \Drupal\Core\Site\Settings
   */
  protected Settings $settings;

  /**
   * The default cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected CacheBackendInterface $cache;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs an AppleAuthControllerBase object.
   *
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The HTTP client service.
   * @param \Drupal\Core\Site\Settings $settings
   *   The Drupal site settings service.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   The default cache backend.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    ClientInterface $httpClient,
    Settings $settings,
    CacheBackendInterface $cache,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->httpClient = $httpClient;
    $this->settings = $settings;
    $this->cache = $cache;
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * {@inheritDoc}
   */
  public static function create(ContainerInterface $container): self {
    /** @var ClientInterface $httpClient */
    $httpClient = $container->get('http_client');

    /** @var Settings $settings */
    $settings = $container->get('settings');

    /** @var CacheBackendInterface $cache */
    $cache = $container->get('cache.default');

    /** @var LoggerChannelFactoryInterface $loggerFactory */
    $loggerFactory = $container->get('logger.factory');

    return new static(
      $httpClient,
      $settings,
      $cache,
      $loggerFactory,
    );
  }

  /**
   * Gets the Apple Services ID (OAuth client ID).
   *
   * @return string
   *   The Apple client ID.
   */
  abstract protected function getClientID(): string;

  /**
   * Gets the OAuth redirect URI for the current request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming HTTP request.
   *
   * @return string
   *   The absolute redirect URI.
   */
  protected function getRedirectURI(Request $request): string {
    return $request->getUriForPath($request->getPathInfo());
  }

  /**
   * Handles a verified Sign in with Apple authentication response.
   *
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $email
   *   The verified, lowercase email address from the Apple ID token.
   * @param array $payload
   *   The decoded JWT payload, including given_name and family_name on first
   *   sign-in when provided.
   * @param array|null $stateData
   *   The verified stateless state data decoded from the callback.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming HTTP request.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response after handling authentication success.
   */
  abstract protected function onAppleAuthSuccess(
    TranslatableMarkup|string $email,
    array $payload,
    ?array $stateData,
    Request $request,
  ): RedirectResponse;

  /**
   * Handles a failed or cancelled Sign in with Apple callback.
   *
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $errorMessage
   *   A user-facing error message describing the failure.
   * @param array|null $stateData
   *   The verified stateless state data, or NULL if state validation failed.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming HTTP request.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response after handling authentication failure.
   */
  abstract protected function onAppleAuthFailure(
    TranslatableMarkup|string $errorMessage,
    ?array $stateData,
    Request $request,
  ): RedirectResponse;

  /**
   * Fetches and caches Apple's JSON Web Key Set (JWKS) public keys.
   *
   * @param bool $forceRefresh
   *   (optional) TRUE to bypass the 24-hour cache and fetch fresh keys.
   *
   * @return array
   *   The decoded JWKS array from Apple.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   Thrown if the HTTP request to Apple's JWKS endpoint fails.
   */
  protected function getApplePublicKeys(bool $forceRefresh = FALSE): array {
    $cid = 'omnia:apple_public_keys';
    if (!$forceRefresh && ($cached = $this->cache->get($cid))) {
      return $cached->data;
    }
    $response = $this->httpClient->request('GET', 'https://appleid.apple.com/auth/keys');
    $keys = json_decode((string) $response->getBody(), TRUE) ?? [];
    if (!empty($keys['keys'])) {
      $this->cache->set($cid, $keys, time() + 24 * 60 * 60);
    }
    return $keys;
  }

  /**
   * Verifies an Apple identity token (JWT) against Apple's public keys.
   *
   * Automatically refreshes cached keys once if signature verification fails
   * due to key rotation.
   *
   * @param string $idToken
   *   The raw JWT id_token returned by Apple.
   *
   * @return array|null
   *   The verified JWT claims array, or NULL if verification fails.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *   Thrown if fetching Apple's public keys fails.
   */
  protected function verifyToken(string $idToken): ?array {
    $jwks = $this->getApplePublicKeys();
    if (empty($jwks['keys'])) {
      $this->logger->error('Failed to retrieve Apple public keys.');
      return NULL;
    }

    try {
      $keys = JWK::parseKeySet($jwks);
      $decoded = JWT::decode($idToken, $keys);
    }
    catch (UnexpectedValueException) {
      $jwks = $this->getApplePublicKeys(TRUE);
      $keys = JWK::parseKeySet($jwks);
      $decoded = JWT::decode($idToken, $keys);
    }

    $payload = (array) $decoded;

    if (($payload['iss'] ?? '') !== 'https://appleid.apple.com') {
      $this->logger->error('Apple token issuer mismatch.');
      return NULL;
    }

    if (($payload['aud'] ?? '') !== $this->getClientID()) {
      $this->logger->error('Apple token audience mismatch.');
      return NULL;
    }

    if (empty($payload['email'])) {
      $this->logger->error('Apple token missing email claim.');
      return NULL;
    }

    return $payload;
  }

  /**
   * Handles the Sign in with Apple POST callback request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming form_post callback request from Apple.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   The redirect response produced by onAppleAuthSuccess() or onAppleAuthFailure().
   */
  public function callback(Request $request): RedirectResponse {
    $stateParam = $request->request->get('state');
    if (empty($stateParam)) {
      return $this->onAppleAuthFailure($this->t('Invalid session state. Please try again.'), NULL, $request);
    }

    $storedState = NULL;
    $decoded = base64_decode(strtr($stateParam, '-_', '+/'));
    $parts = $decoded ? explode('.', $decoded, 2) : [];

    if (count($parts) === 2) {
      [$json, $signature] = $parts;
      $expected = hash_hmac('sha256', $json, $this->settings::getHashSalt());
      if (hash_equals($expected, $signature)) {
        $data = json_decode($json, TRUE);
        if (!empty($data['ts']) && (time() - $data['ts'] < 900)) {
          $storedState = $data;
        }
      }
    }
    if (empty($storedState)) {
      $this->logger->warning('Apple OAuth state mismatch or expired.');
      return $this->onAppleAuthFailure($this->t('Invalid session state. Please try again.'), NULL, $request);
    }

    if ($error = $request->request->get('error')) {
      $this->logger->notice('Apple Auth cancelled or returned error: @error', ['@error' => $error]);
      return $this->onAppleAuthFailure($this->t('Apple authentication was cancelled.'), $storedState, $request);
    }

    $idToken = $request->request->get('id_token');
    if (empty($idToken)) {
      $this->logger->error('Apple identity token missing in callback request.');
      return $this->onAppleAuthFailure($this->t('Identity token missing.'), $storedState, $request);
    }

    try {
      $payload = $this->verifyToken($idToken);

      if ($payload && !empty($payload['email'])) {
        if (isset($payload['email_verified']) && $payload['email_verified'] !== TRUE && $payload['email_verified'] !== 'true') {
          return $this->onAppleAuthFailure(
            $this->t('Your Apple email address is not verified.'),
            $storedState,
            $request,
          );
        }

        $userParam = $request->request->get('user');
        if (!empty($userParam) && is_string($userParam)) {
          $userData = json_decode($userParam, TRUE);
          if (!empty($userData['name'])) {
            if (!empty($userData['name']['firstName'])) {
              $payload['given_name'] = $userData['name']['firstName'];
            }
            if (!empty($userData['name']['lastName'])) {
              $payload['family_name'] = $userData['name']['lastName'];
            }
          }
        }

        return $this->onAppleAuthSuccess(strtolower($payload['email']), $payload, $storedState, $request);
      }
    }
    catch (Exception|GuzzleException $e) {
      $this->logger->error('Exception during Apple verification: @msg', ['@msg' => $e->getMessage()]);
    }

    return $this->onAppleAuthFailure($this->t('An error occurred during Apple verification.'), $storedState, $request);
  }

}
