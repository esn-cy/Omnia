<?php

namespace Drupal\omnia\Service;

use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\Exception\FileException;
use Drupal\Core\File\Exception\NotRegularDirectoryException;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\file\FileInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\file\FileUsage\DatabaseFileUsageBackend;
use Drupal\omnia\StreamWrapper\StreamWrapperBase;
use Exception;
use finfo;
use ValueError;

/**
 * Service for managing files within Omnia modules.
 *
 * Provides utility methods for loading, reading, moving, saving, replacing, and
 * deleting managed files and directories in Drupal.
 */
class FileServiceBase {

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The Drupal file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected FileSystemInterface $fileSystem;

  /**
   * The Drupal file repository service.
   *
   * @var \Drupal\file\FileRepositoryInterface
   */
  protected FileRepositoryInterface $fileRepository;

  /**
   * The Drupal file usage backend service.
   *
   * @var \Drupal\file\FileUsage\DatabaseFileUsageBackend
   */
  protected DatabaseFileUsageBackend $fileUsage;

  /**
   * The stream wrapper manager service.
   *
   * @var \Drupal\Core\StreamWrapper\StreamWrapperManagerInterface
   */
  protected StreamWrapperManagerInterface $streamWrapperManager;

  /**
   * The Omnia logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs a FileServiceBase object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   The file system service.
   * @param \Drupal\file\FileRepositoryInterface $fileRepository
   *   The file repository service.
   * @param \Drupal\file\FileUsage\DatabaseFileUsageBackend $fileUsage
   *   The file usage service.
   * @param \Drupal\Core\StreamWrapper\StreamWrapperManagerInterface $streamWrapperManager
   *   The stream wrapper manager service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory service.
   */
  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    FileSystemInterface $fileSystem,
    FileRepositoryInterface $fileRepository,
    DatabaseFileUsageBackend $fileUsage,
    StreamWrapperManagerInterface $streamWrapperManager,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->entityTypeManager = $entityTypeManager;
    $this->fileSystem = $fileSystem;
    $this->fileRepository = $fileRepository;
    $this->fileUsage = $fileUsage;
    $this->streamWrapperManager = $streamWrapperManager;
    $this->logger = $loggerFactory->get('omnia');
  }

  /**
   * Loads a file entity by its ID.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity to load.
   *
   * @return \Drupal\file\FileInterface|null
   *   The loaded file entity, or NULL if it cannot be loaded or is invalid.
   */
  private function getFile(int|string|null $fileID): ?FileInterface {
    if (empty($fileID)) {
      return NULL;
    }

    try {
      $file = $this->entityTypeManager->getStorage('file')->load($fileID);
    }
    catch (InvalidPluginDefinitionException|PluginNotFoundException $e) {
      $this->logger->error('File @id access error: @error', ['@id' => $fileID, '@error' => $e->getMessage()]);
      return NULL;
    }
    if (!$file instanceof FileInterface) {
      return NULL;
    }
    return $file;
  }

  /**
   * Resets the cache for a specific file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity to reset.
   */
  private function resetFileCache(int|string|null $fileID): void {
    try {
      $this->entityTypeManager->getStorage('file')->resetCache([$fileID]);
    }
    catch (InvalidPluginDefinitionException|PluginNotFoundException) {
    }
  }

  /**
   * Determines the file extension from the file contents.
   *
   * @param string $fileData
   *   The raw file data whose extension will be determined.
   *
   * @return string|null
   *   The detected file extension (jpg, png, pdf), or NULL if unsupported.
   */
  private function getFileExtension(string $fileData): ?string {
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->buffer($fileData);

    return match ($mimeType) {
      'image/jpeg' => 'jpg',
      'image/png' => 'png',
      'application/pdf' => 'pdf',
      default => NULL,
    };
  }

  /**
   * Gets the filename of a file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return string|null
   *   The filename, or NULL if it cannot be determined.
   */
  public function getFileName(int|string|null $fileID): ?string {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return NULL;
    }

    return $file->getFilename();
  }

  /**
   * Gets the web-accessible URL for a file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return string|null
   *   The absolute URL to the file, or NULL if the file cannot be found.
   */
  public function getFileURL(int|string|null $fileID): ?string {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return NULL;
    }

    return $file->createFileUrl(FALSE);
  }

  /**
   * Gets the MIME type of a file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return string|null
   *   The MIME type of the file, or NULL if the file cannot be found.
   */
  public function getFileMimeType(int|string|null $fileID): ?string {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return NULL;
    }

    return $file->getMimeType();
  }

  /**
   * Checks whether a file entity exists for the given ID.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return bool
   *   TRUE if the file exists, FALSE otherwise.
   */
  public function fileExists(int|string|null $fileID): bool {
    $file = $this->getFile($fileID);
    return !empty($file);
  }

  /**
   * Reads and returns the raw contents of a file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return string|null
   *   The file contents, or NULL if the file cannot be read or found.
   */
  public function readFile(int|string|null $fileID): ?string {
    $filePath = $this->getFilePath($fileID);
    if (empty($filePath)) {
      return NULL;
    }

    return file_get_contents($filePath) ?? NULL;
  }

  /**
   * Gets the absolute local filesystem path of a file.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   *
   * @return string|null
   *   The absolute path to the file, or NULL if the file cannot be found.
   */
  public function getFilePath(int|string|null $fileID): ?string {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return NULL;
    }

    return $this->fileSystem->realpath($file->getFileUri());
  }

  /**
   * Creates a file in the filesystem and creates a file entity.
   *
   * @param string $fileData
   *   The raw binary file data to save.
   * @param string $directory
   *   The destination directory URI.
   * @param string $fileName
   *   The base filename (without extension).
   * @param string|null $moduleName
   *   The name of the module creating the file.
   * @param array|null $entities
   *   An associative array mapping entity types to entity IDs using the file.
   *
   * @return string|null
   *   The file ID of the created file, or NULL if the file cannot be created.
   */
  protected function createFile(
    string $fileData,
    string $directory,
    string $fileName,
    ?string $moduleName,
    ?array $entities,
  ): ?string {
    if (!$this->fileSystem->prepareDirectory(
      $directory,
      FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS,
    )) {
      $this->logger->error('Failed to create or prepare directory: @directory', ['@directory' => $directory]);
      return NULL;
    }

    try {
      $extension = $this->getFileExtension($fileData);
      if (!$extension) {
        $this->logger->error('File creation error: Unsupported MIME type.');
        return NULL;
      }

      $file = $this->fileRepository->writeData($fileData, "$directory/$fileName.$extension", FileExists::Replace);

      if ($this->saveFile($file->id(), $moduleName, $entities)) {
        return $file->id();
      }
      else {
        return NULL;
      }
    }
    catch (FileException|ValueError|EntityStorageException $e) {
      $this->logger->error('File @name creation error: @error', ['@name' => $fileName, '@error' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Sets a file's status to permanent, saves it, and adds a usage record.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   * @param string|null $moduleName
   *   The name of the module saving the file.
   * @param array|null $entities
   *   An associative array mapping entity types to entity IDs using the file.
   *
   * @return bool
   *   TRUE if the file was successfully saved and marked as used, FALSE
   *   otherwise.
   */
  protected function saveFile(int|string|null $fileID, ?string $moduleName, ?array $entities): bool {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return FALSE;
    }

    $file->setPermanent();
    try {
      $file->save();
    }
    catch (EntityStorageException $e) {
      $this->logger->error('File @id save error: @error', ['@id' => $fileID, '@error' => $e->getMessage()]);
      return FALSE;
    }

    if (!empty($moduleName) && !empty($entities)) {
      foreach ($entities as $type => $id) {
        $this->fileUsage->add($file, $moduleName, $type, $id);
      }
    }

    return TRUE;
  }

  /**
   * Deletes a file entity and its associated usage records.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   * @param string|null $moduleName
   *   The name of the module deleting the file.
   * @param array|null $entities
   *   An associative array mapping entity types to entity IDs using the file.
   *
   * @return bool
   *   TRUE if the file was successfully deleted, FALSE otherwise.
   */
  protected function deleteFile(int|string|null $fileID, ?string $moduleName, ?array $entities): bool {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return FALSE;
    }

    try {
      $file->delete();
      if (!empty($moduleName)) {
        foreach ($entities as $type => $id) {
          $this->fileUsage->delete($file, $moduleName, $type, $id, 0);
        }
      }
      return TRUE;
    }
    catch (Exception $e) {
      $this->logger->error('File @id delete error: @error', ['@id' => $fileID, '@error' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Checks whether a URI belongs to an Omnia StreamWrapperBase scheme.
   *
   * @param string $path
   *   The URI or path to validate.
   *
   * @return bool
   *   TRUE if the URI uses a StreamWrapperBase scheme, FALSE otherwise.
   */
  private function isPathSafe(string $path): bool {
    $scheme = StreamWrapperManager::getScheme($path);

    if (!$scheme) {
      return FALSE;
    }

    $wrapper = $this->streamWrapperManager->getViaScheme($scheme);

    return $wrapper instanceof StreamWrapperBase;
  }

  /**
   * Checks if a directory is empty.
   *
   * @param string $path
   *   The URI or path to the directory.
   *
   * @return bool
   *   TRUE if the directory is empty, FALSE otherwise.
   */
  public function isDirectoryEmpty(string $path): bool {
    if (!$this->isPathSafe($path)) {
      return FALSE;
    }

    try {
      $contents = $this->fileSystem->scanDirectory($path, '/.*/', ['recurse' => FALSE]);

      return empty($contents);
    }
    catch (NotRegularDirectoryException) {
      return FALSE;
    }
  }

  /**
   * Recursively deletes a directory from the filesystem.
   *
   * Contains a safeguard to prevent deletion of paths not starting with an
   * Omnia stream wrapper scheme.
   *
   * @param string $path
   *   The URI or path to the directory.
   *
   * @return bool
   *   TRUE if the directory was deleted, FALSE if the path was restricted.
   */
  public function deleteDirectory(string $path): bool {
    if (!$this->isPathSafe($path)) {
      return FALSE;
    }
    $this->fileSystem->deleteRecursive($path);
    return TRUE;
  }

  /**
   * Moves a file to a new directory and optionally renames it.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity.
   * @param string $directory
   *   The destination directory URI.
   * @param string|null $renameTo
   *   (optional) The new base filename without the extension.
   *
   * @return bool
   *   TRUE if the file was moved successfully, FALSE otherwise.
   */
  public function moveFile(int|string|null $fileID, string $directory, ?string $renameTo = NULL): bool {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return FALSE;
    }

    if (!$this->fileSystem->prepareDirectory(
      $directory,
      FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS,
    )) {
      $this->logger->error('Failed to create or prepare directory: @directory', ['@directory' => $directory]);
      return FALSE;
    }

    $filename = $file->getFilename();
    if ($renameTo) {
      $extension = pathinfo($filename, PATHINFO_EXTENSION);
      $filename = $renameTo . '.' . $extension;
    }
    try {
      $this->fileRepository->move($file, $directory . '/' . $filename);
      $this->resetFileCache($fileID);
      return TRUE;
    }
    catch (EntityStorageException $e) {
      $this->logger->error('File @id move error: @error', ['@id' => $fileID, '@error' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Replaces the contents of a file with new data.
   *
   * Automatically detects the MIME type and extension of the new data, updates
   * the file entity's URI, filename, MIME type, and size, replaces the physical
   * file, and resets Drupal's file cache.
   *
   * @param int|string|null $fileID
   *   The ID of the file entity to update.
   * @param string $fileData
   *   The raw binary data to write to the file.
   *
   * @return bool
   *   TRUE if the file was replaced successfully, FALSE on error or unsupported
   *   MIME type.
   */
  public function replaceFileData(int|string|null $fileID, string $fileData): bool {
    $file = $this->getFile($fileID);
    if (empty($file)) {
      return FALSE;
    }

    $extension = $this->getFileExtension($fileData);
    if (!$extension) {
      $this->logger->error('File @id replace data error: Unsupported MIME type.');
      return FALSE;
    }

    $currentURI = $file->getFileUri();
    $pathInfo = pathinfo($currentURI);
    $nameInfo = pathinfo($file->getFilename());
    $uri = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.' . $extension;
    $filename = $nameInfo['filename'] . '.' . $extension;

    try {
      $this->fileSystem->saveData($fileData, $uri, FileExists::Replace);

      $file->setFileUri($uri);
      $file->setFilename($filename);
      $file->setMimeType(
        match ($extension) {
          'jpg' => 'image/jpeg',
          'png' => 'image/png',
          'pdf' => 'application/pdf',
        },
      );
      $file->setSize(strlen($fileData));
      $file->save();

      if ($currentURI !== $uri && file_exists($currentURI)) {
        $this->fileSystem->delete($currentURI);
      }

      $this->resetFileCache($fileID);

      return TRUE;
    }
    catch (EntityStorageException $e) {
      $this->logger->error('File @id replace data error: @error', ['@id' => $fileID, '@error' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Generates a path for a temporary file.
   *
   * @param string|null $prefix
   *   (optional) A prefix for the temporary filename.
   * @param string|null $extension
   *   (optional) An extension to append to the filename.
   *
   * @return string
   *   The absolute path to the generated temporary file.
   */
  public function getTemporaryFile(?string $prefix = NULL, ?string $extension = NULL): string {
    $temporaryDirectory = $this->fileSystem->getTempDirectory();
    return $this->fileSystem->tempnam($temporaryDirectory, $prefix) . $extension;
  }

}
