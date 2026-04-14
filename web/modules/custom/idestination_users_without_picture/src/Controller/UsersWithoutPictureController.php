<?php

namespace Drupal\idestination_users_without_picture\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for listing users without profile pictures and iLibrary.
 */
class UsersWithoutPictureController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a UsersWithoutPictureController object.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Page callback for users without profile picture.
   */
  public function missingUsers() {
    $rows = $this->getUsersWithoutProfilePicture();

    return [
      '#type' => 'table',
      '#header' => [
        $this->t('User Name'),
        $this->t('Full Name'),
        $this->t('Last Access'),
      ],
      '#rows' => $rows,
      '#empty' => $this->t('All users have profile pictures.'),
    ];
  }

  /**
   * iLibrary page callback.
   */
  public function iLibrary() {
    $mumbai_url = 'https://docs.google.com/spreadsheets/d/1sASqAkBXmIK5ABidngoYhx4y2ERGlSxBkd9EJFAuOZk/edit#gid=0';
    $indore_url = 'https://docs.google.com/spreadsheets/d/1CUYPxHGfBHZlCyQm0RvfFmAUYUhIsHWZbKGLTNafwR4/edit#gid=1031728777';

    return [
      '#markup' => '<h2>iLibrary</h2><br>'
        . '<div class="ilibrary-description">'
        . 'Intensify your love for reading with a generous supply of books at your disposal. Click on your location below and check out all the books available by different authors, '
        . '<br>covering a variety of subjects. Get one. Get them all.<br><br>'
        . 'Feel free to further fuel the reading culture by donating books to the library if you choose to. To borrow or donate a book, please get in touch with the Admin team at the '
        . '<br>respective location.<br><br>'
        . '<strong><u>Things to remember</u></strong>:<br>'
        . '<ul class="ilibrary-rules-list">'
        . '<li>The books are to be borrowed for a period of 7 days only</li>'
        . '<li>In case you need to extend, please get the book re-issued after 7 days.</li>'
        . '<li>If a book overdue by an additional 7 days, or the book is lost then a sum of Rs.750 or the actual cost of the book at the time of calculation, whichever is higher, '
        . '<br>will be deducted from the borrower\'s salary.</li></ul><br>'
        . 'Please maintain the books in good repair.</div>'
        . '<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12 library-wrapper">'
        . '<figure><a href="' . $mumbai_url . '" class="kitkat-link library-link" target="_blank">Mumbai'
        . '<div class="text-overlay"><div class="info"><span class="btn btn-white">Show More</span></div></div>'
        . '<div class="field-item even"></div></a></figure></div>'
        . '<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12 library-wrapper">'
        . '<figure><a href="' . $indore_url . '" class="kitkat-link library-link" target="_blank">Indore'
        . '<div class="text-overlay"><div class="info"><span class="btn btn-white">Show More</span></div></div>'
        . '<div class="field-item even"></div></a></figure></div>',
    ];
  }

  /**
   * Get list of users who have not uploaded a profile picture.
   */
  protected function getUsersWithoutProfilePicture() {
    // Get all active users.
    $all_users_query = $this->database->select('users_field_data', 'u');
    $all_users_query->fields('u', ['name']);
    $all_users_query->condition('u.status', 1);
    $all_users = $all_users_query->execute()->fetchCol();

    // Get users who have a profile picture.
    $with_pic_query = $this->database->select('user__field_profile_picture', 'fpp');
    $with_pic_query->leftJoin('users_field_data', 'u', 'u.uid = fpp.entity_id');
    $with_pic_query->fields('u', ['name']);
    $with_picture = $with_pic_query->execute()->fetchCol();

    // Find users without picture.
    $users_without = array_diff($all_users, $with_picture);

    $rows = [];
    $user_storage = $this->entityTypeManager()->getStorage('user');

    foreach ($users_without as $username) {
      $users = $user_storage->loadByProperties(['name' => $username]);
      $user = reset($users);
      if (!$user) {
        continue;
      }

      $fn = $user->hasField('field_first_name') ? ($user->get('field_first_name')->value ?? '') : '';
      $ln = $user->hasField('field_last_name') ? ($user->get('field_last_name')->value ?? '') : '';
      $full_name = trim($fn . ' ' . $ln);
      $last_login = $user->getLastAccessedTime() ? date('d-m-Y', $user->getLastAccessedTime()) : $this->t('Never');

      $rows[] = [$username, $full_name, $last_login];
    }

    return $rows;
  }

}
