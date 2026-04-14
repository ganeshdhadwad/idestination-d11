<?php

namespace Drupal\idestination_training_videos\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for training video tracking.
 */
class TrainingVideosController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a TrainingVideosController object.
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
   * End video tutorial callback - records the end time.
   */
  public function endVideoTutorial() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Find the user's training_videos node.
    $nids = $this->database->select('node_field_data', 'n')
      ->fields('n', ['nid'])
      ->condition('type', 'training_videos')
      ->condition('status', 1)
      ->condition('uid', $uid)
      ->orderBy('created', 'ASC')
      ->execute()
      ->fetchCol();

    if (!empty($nids)) {
      $node = $this->entityTypeManager()->getStorage('node')->load($nids[0]);
      if ($node && $node->hasField('field_visit_date')) {
        // Set the end date (value2 in D7 = end_value in D11).
        $node->set('field_visit_date', [
          'value' => $node->get('field_visit_date')->value,
          'end_value' => date('Y-m-d\TH:i:s', time()),
        ]);
        $node->save();
      }
    }

    return new RedirectResponse(Url::fromRoute('<front>')->toString());
  }

  /**
   * Show POSH video callback - records start time and redirects to video.
   */
  public function showPoshVideo() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    $node_storage = $this->entityTypeManager()->getStorage('node');

    // Check if user already has a training_videos node.
    $query = $this->database->select('node_field_data', 'n');
    $query->join('node__field_user_name', 'fd', 'n.nid = fd.entity_id');
    $query->fields('n', ['nid']);
    $query->condition('fd.field_user_name_value', $uid);
    $existing = $query->execute()->fetchAll();

    if (!empty($existing)) {
      // Update existing node with start time.
      $node = $node_storage->load($existing[0]->nid);
      if ($node && $node->hasField('field_visit_date')) {
        $node->set('field_visit_date', [
          'value' => date('Y-m-d\TH:i:s', time()),
        ]);
        $node->save();
      }
    }
    else {
      // Create new training_videos node.
      $node = $node_storage->create([
        'type' => 'training_videos',
        'title' => 'Posh-story' . $uid,
        'langcode' => 'en',
        'uid' => $uid,
        'status' => 1,
        'field_visit_date' => [
          'value' => date('Y-m-d\TH:i:s', time()),
        ],
        'field_user_name' => $uid,
        'field_type_of_video' => 'Posh Video',
      ]);
      $node->save();
    }

    // Redirect to the POSH video HTML5 player.
    return new RedirectResponse('/training_videos/posh/story_html5.html');
  }

}
