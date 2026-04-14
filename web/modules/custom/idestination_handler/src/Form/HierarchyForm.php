<?php

namespace Drupal\idestination_handler\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Organisation Hierarchy search form.
 *
 * D7: idestination_handler_hierarchy_form()
 */
class HierarchyForm extends FormBase {

  protected Connection $database;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  public function getFormId(): string {
    return 'idestination_handler_hierarchy_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attached']['library'][] = 'idestination_handler/hierarchy';

    $form['user'] = [
      '#type' => 'textfield',
      '#title' => '',
      '#placeholder' => $this->t('Search User'),
      '#autocomplete_route_name' => 'idestination_handler.autocomplete_user',
      '#prefix' => '<div id="user-searching">',
      '#attributes' => ['id' => 'search-user'],
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Search'),
      '#suffix' => '</div>',
    ];

    // Build hierarchy display.
    $config = \Drupal::config('idestination_handler.settings');
    $top_user = $config->get('top_user') ?? '';
    $request = $this->getRequest();
    $query_user = $request->query->get('user', $top_user);

    if ($query_user) {
      $user_entity = \Drupal\user\Entity\User::load($query_user);
      if ($user_entity) {
        $form['hierarchy'] = [
          '#theme' => 'organisation_hierarchy',
          '#users' => $user_entity,
          '#top_user' => $top_user,
        ];
      }
    }

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $selected_user = $form_state->getValue('user');
    $parts = explode(':', $selected_user);
    $uid = $parts[1] ?? '';

    if ($uid) {
      $config = \Drupal::config('idestination_handler.settings');
      $top_user = $config->get('top_user') ?? '';

      if ($top_user == $uid) {
        $parent_uid = $uid;
      }
      else {
        // Get the parent (reporting manager) of the selected user.
        $parent_uid = $this->database->select('user__field_reporting', 'fr')
          ->fields('fr', ['field_reporting_target_id'])
          ->condition('fr.entity_id', $uid)
          ->execute()
          ->fetchField();
        if (!$parent_uid) {
          $parent_uid = $uid;
        }
      }

      $form_state->setRedirect('idestination_handler.organisation_hierarchy', [], [
        'query' => ['user' => $parent_uid],
      ]);
    }
  }

}
