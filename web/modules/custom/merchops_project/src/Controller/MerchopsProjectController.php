<?php

namespace Drupal\merchops_project\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for MerchOps Project pages.
 */
class MerchopsProjectController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a MerchopsProjectController object.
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
   * Project list page callback.
   */
  public function projectList() {
    $current_user = $this->entityTypeManager()->getStorage('user')->load($this->currentUser()->id());
    $user_dept = NULL;
    if ($current_user && $current_user->hasField('field_merchops_sub_department')) {
      $user_dept = $current_user->get('field_merchops_sub_department')->target_id ?? NULL;
    }

    $items = [];
    if ($user_dept) {
      $nodes = $this->getNodesByDepartment($user_dept);
      foreach ($nodes as $node_data) {
        $items[] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['merchops-project-list']],
          'title' => [
            '#type' => 'link',
            '#title' => $node_data['title'],
            '#url' => Url::fromRoute('entity.node.canonical', ['node' => $node_data['nid']]),
            '#prefix' => '<div class="merchops-project-list-title">',
            '#suffix' => '</div>',
          ],
          'description' => [
            '#markup' => '<div class="merchops-project-list-description">' . strip_tags($node_data['body_value'] ?? '') . '</div>',
          ],
          'timestamp' => [
            '#markup' => '<div class="merchops-project-list-time">' . date('jS F Y G:i A', $node_data['changed']) . '</div>',
          ],
        ];
      }
    }

    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['merchops-project-main']],
      'items' => $items,
    ];
  }

  /**
   * Get nodes by department taxonomy term ID.
   */
  protected function getNodesByDepartment($department_tid) {
    $query = $this->database->select('node_field_data', 'n');
    $query->leftJoin('node__field_merchops_project_departmen', 'mpd', 'mpd.entity_id = n.nid');
    $query->leftJoin('node__body', 'b', 'b.entity_id = n.nid');
    $query->fields('n', ['nid', 'title', 'changed']);
    $query->fields('b', ['body_value']);
    $query->condition('mpd.field_merchops_project_departmen_target_id', $department_tid);
    $query->condition('n.status', 1);
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Understood people page callback.
   */
  public function understoodPeople(NodeInterface $node) {
    return $this->buildFlaggedUsersPage($node, 'understood_flag', 'Understood');
  }

  /**
   * Not understood people page callback.
   */
  public function notUnderstoodPeople(NodeInterface $node) {
    return $this->buildFlaggedUsersPage($node, 'not_understood_flag', 'Not Understood');
  }

  /**
   * Not responded people page callback.
   */
  public function notRespondedPeople(NodeInterface $node) {
    $title = $node->getTitle();
    $nid = $node->id();

    // Get users who flagged (understood + not understood).
    $responded_uids = [];
    if (\Drupal::moduleHandler()->moduleExists('flag')) {
      $flag_service = \Drupal::service('flag');
      foreach (['understood_flag', 'not_understood_flag'] as $flag_id) {
        $flag = $flag_service->getFlagById($flag_id);
        if ($flag) {
          $flaggings = $this->entityTypeManager()
            ->getStorage('flagging')
            ->loadByProperties(['flag_id' => $flag_id, 'entity_id' => $nid]);
          foreach ($flaggings as $flagging) {
            $responded_uids[] = $flagging->getOwnerId();
          }
        }
      }
    }

    // Get all users in same department/team.
    $term_id = $node->hasField('field_merchops_project_departmen') ? $node->get('field_merchops_project_departmen')->target_id : NULL;
    $team_type = $node->hasField('field_merchops_section') ? strtolower(trim($node->get('field_merchops_section')->value ?? '')) : '';

    $all_users = $this->getUsersByDepartmentAndTeam($term_id, $team_type);
    $not_responded = array_diff($all_users, $responded_uids);

    $rows = [];
    foreach ($not_responded as $uid) {
      $name = $this->getUserFullName($uid);
      if ($name) {
        $rows[] = [$name];
      }
    }

    $build = [];
    $build['title'] = [
      '#markup' => '<div class="understood-not-understood-node-title">' . $title . '</div>',
    ];

    if (!empty($rows)) {
      $build['table'] = [
        '#type' => 'table',
        '#header' => [$this->t('Not Responded')],
        '#rows' => $rows,
      ];
      $build['pager'] = ['#type' => 'pager'];
    }
    else {
      $build['empty'] = [
        '#markup' => '<div class="understood-not-understood-node-not-found">There are no users</div>',
      ];
    }

    return $build;
  }

  /**
   * Build a page listing users who flagged a node.
   */
  protected function buildFlaggedUsersPage(NodeInterface $node, $flag_id, $label) {
    $title = $node->getTitle();
    $nid = $node->id();

    $rows = [];
    if (\Drupal::moduleHandler()->moduleExists('flag')) {
      $flaggings = $this->entityTypeManager()
        ->getStorage('flagging')
        ->loadByProperties(['flag_id' => $flag_id, 'entity_id' => $nid]);
      foreach ($flaggings as $flagging) {
        $name = $this->getUserFullName($flagging->getOwnerId());
        if ($name) {
          $rows[] = [$name];
        }
      }
    }

    $build = [];
    $build['title'] = [
      '#markup' => '<div class="understood-not-understood-node-title">' . $title . '</div>',
    ];

    if (!empty($rows)) {
      $build['table'] = [
        '#type' => 'table',
        '#header' => [$label],
        '#rows' => $rows,
      ];
      $build['pager'] = ['#type' => 'pager'];
    }
    else {
      $build['empty'] = [
        '#markup' => '<div class="understood-not-understood-node-not-found">There are no users</div>',
      ];
    }

    return $build;
  }

  /**
   * Get user full name by UID.
   */
  protected function getUserFullName($uid) {
    $user = $this->entityTypeManager()->getStorage('user')->load($uid);
    if ($user) {
      $fn = $user->hasField('field_first_name') ? ($user->get('field_first_name')->value ?? '') : '';
      $ln = $user->hasField('field_last_name') ? ($user->get('field_last_name')->value ?? '') : '';
      return trim($fn . ' ' . $ln);
    }
    return '';
  }

  /**
   * Get user IDs by department TID and team type.
   */
  protected function getUsersByDepartmentAndTeam($tid, $team) {
    if (empty($tid)) {
      return [];
    }
    $query = $this->database->select('users_field_data', 'u');
    $query->leftJoin('user__field_merchops_sub_department', 'msd', 'msd.entity_id = u.uid');
    $query->leftJoin('user__field_merchops_team', 'fmt', 'fmt.entity_id = u.uid');
    $query->fields('u', ['uid']);
    $query->condition('msd.field_merchops_sub_department_target_id', $tid);
    $query->condition('fmt.field_merchops_team_value', $team);
    return $query->execute()->fetchCol();
  }

}
