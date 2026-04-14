<?php

namespace Drupal\idestination_home\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Mail\MailManagerInterface;

/**
 * Service for birthday and anniversary logic.
 *
 * Handles querying users with birthdays/anniversaries today
 * and sending notification emails.
 */
class BirthdayAnniversaryService {

  /**
   * The database connection.
   */
  protected Connection $database;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The mail manager.
   */
  protected MailManagerInterface $mailManager;

  /**
   * The config factory.
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a BirthdayAnniversaryService.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    MailManagerInterface $mail_manager,
    ConfigFactoryInterface $config_factory,
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->mailManager = $mail_manager;
    $this->configFactory = $config_factory;
  }

  /**
   * Get users with birthdays today.
   *
   * @return array
   *   Array of user entities with birthdays today.
   */
  public function getTodaysBirthdays(): array {
    $today_month = date('m');
    $today_day = date('d');

    // Query users whose field_birthdate month and day match today.
    $query = $this->database->select('user__field_birthdate', 'fb');
    $query->join('users_field_data', 'u', 'u.uid = fb.entity_id');
    $query->fields('fb', ['entity_id']);
    $query->condition('u.status', 1);
    $query->where("MONTH(fb.field_birthdate_value) = :month AND DAY(fb.field_birthdate_value) = :day", [
      ':month' => $today_month,
      ':day' => $today_day,
    ]);
    $uids = $query->execute()->fetchCol();

    if (empty($uids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('user')->loadMultiple($uids);
  }

  /**
   * Get users with work anniversaries today.
   *
   * @return array
   *   Array of user entities with work anniversaries today.
   */
  public function getTodaysAnniversaries(): array {
    $today_month = date('m');
    $today_day = date('d');
    $current_year = date('Y');

    $query = $this->database->select('user__field_date_of_joining', 'fdj');
    $query->join('users_field_data', 'u', 'u.uid = fdj.entity_id');
    $query->fields('fdj', ['entity_id', 'field_date_of_joining_value']);
    $query->condition('u.status', 1);
    $query->where("MONTH(fdj.field_date_of_joining_value) = :month AND DAY(fdj.field_date_of_joining_value) = :day", [
      ':month' => $today_month,
      ':day' => $today_day,
    ]);
    // Exclude users who joined this year (no anniversary yet).
    $query->where("YEAR(fdj.field_date_of_joining_value) < :year", [
      ':year' => $current_year,
    ]);
    $results = $query->execute()->fetchAll();

    if (empty($results)) {
      return [];
    }

    $uids = array_column($results, 'entity_id');
    return $this->entityTypeManager->getStorage('user')->loadMultiple($uids);
  }

  /**
   * Send birthday/anniversary email notifications.
   *
   * @param array $birthday_users
   *   Users with birthdays.
   * @param array $anniversary_users
   *   Users with anniversaries.
   */
  public function sendNotificationEmails(array $birthday_users, array $anniversary_users): void {
    $config = $this->configFactory->get('idestination_home.settings');
    $from = 'idestination1@iksula.com';

    // TODO: Build HTML email content from birthday/anniversary user lists.
    // The D7 version built a detailed HTML with user pictures and names.
    $body = $this->buildEmailBody($birthday_users, $anniversary_users);

    $params = [
      'body' => $body,
      'subject' => "Today's Special - Birthdays & Anniversaries",
    ];

    // TODO: Get recipient list from configuration.
    // D7 version sent to specific email addresses.
  }

  /**
   * Build email body HTML.
   */
  protected function buildEmailBody(array $birthday_users, array $anniversary_users): string {
    $html = '<h3>Today\'s Birthdays</h3>';
    foreach ($birthday_users as $user) {
      $name = ($user->get('field_first_name')->value ?? '') . ' ' . ($user->get('field_last_name')->value ?? '');
      $html .= '<div>' . trim($name) . '</div>';
    }

    $html .= '<h3>Today\'s Work Anniversaries</h3>';
    foreach ($anniversary_users as $user) {
      $name = ($user->get('field_first_name')->value ?? '') . ' ' . ($user->get('field_last_name')->value ?? '');
      $html .= '<div>' . trim($name) . '</div>';
    }

    return $html;
  }

}
