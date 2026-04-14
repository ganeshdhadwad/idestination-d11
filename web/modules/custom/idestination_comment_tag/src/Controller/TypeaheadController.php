<?php

namespace Drupal\idestination_comment_tag\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for typeahead user search.
 */
class TypeaheadController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a TypeaheadController object.
   */
  public function __construct(Connection $database, RequestStack $request_stack) {
    $this->database = $database;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('request_stack')
    );
  }

  /**
   * Returns typeahead search results as HTML.
   */
  public function results() {
    $request = $this->requestStack->getCurrentRequest();
    $search_key = str_replace('@', '', $request->query->get('searchword', ''));
    $total_results = (int) $request->query->get('count', 10);

    if (empty($search_key)) {
      return new Response('');
    }

    $query = $this->database->select('user__field_first_name', 'fn');
    $query->leftJoin('user__field_last_name', 'ln', 'fn.entity_id = ln.entity_id');
    $query->fields('fn', ['entity_id', 'field_first_name_value']);
    $query->fields('ln', ['field_last_name_value']);

    $or = $query->orConditionGroup();
    $or->condition('fn.field_first_name_value', $this->database->escapeLike($search_key) . '%', 'LIKE');
    $or->condition('ln.field_last_name_value', $this->database->escapeLike($search_key) . '%', 'LIKE');
    $query->condition($or);
    $query->range(0, $total_results);

    $results = $query->execute()->fetchAll();

    $output = '';
    if (!empty($results)) {
      $output .= '<div role="presentation" class="dropdown-inner js-typeahead-results">';
      $output .= '<ul role="presentation" class="typeahead-items typeahead-accounts social-context js-typeahead-accounts">';

      $i = 0;
      foreach ($results as $row) {
        $user = $this->entityTypeManager()->getStorage('user')->load($row->entity_id);
        $full_name = ($row->field_first_name_value ?? '') . ' ' . ($row->field_last_name_value ?? '');

        // Get profile picture URL.
        $picture_url = '';
        if ($user && $user->hasField('field_profile_picture') && !$user->get('field_profile_picture')->isEmpty()) {
          $file = $user->get('field_profile_picture')->entity;
          if ($file) {
            $picture_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          }
        }

        $output .= '<li role="presentation" class="js-selectable typeahead-accounts-shortcut js-shortcut">';
        $output .= '<a role="option" class="js-nav" data-search-query="' . htmlspecialchars($search_key) . '" data-user-id="' . $row->entity_id . '" data-fn="' . htmlspecialchars($row->field_first_name_value ?? '') . '" data-ln="' . htmlspecialchars($row->field_last_name_value ?? '') . '" href="javascript:void(0);" id="typeahead-item-' . $i . '">';
        if ($picture_url) {
          $output .= '<img src="' . $picture_url . '" class="thumbnail" width="32" height="32" />';
        }
        $output .= '<span class="typeahead-user-item-info"><span class="fullname">' . htmlspecialchars(trim($full_name)) . '</span></span>';
        $output .= '</a></li>';
        $i++;
      }

      $output .= '</ul></div>';
    }
    else {
      $output .= '<div role="presentation" class="dropdown-inner js-typeahead-results">';
      $output .= '<ul role="presentation" class="typeahead-items"><li>No User Found...</li></ul></div>';
    }

    return new Response($output);
  }

}
