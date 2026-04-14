<?php

namespace Drupal\inotes\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Filter form for iNotes view.
 *
 * D7: inotes_view_filter_form()
 */
class InotesViewFilterForm extends FormBase {

  public function getFormId(): string {
    return 'inotes_view_filter_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $request = $this->getRequest();
    $filter_user_id = $request->query->get('user_id', 'all');
    $filter_start_date = $request->query->get('start_date', '');
    $filter_end_date = $request->query->get('end_date', '');

    $current_user = \Drupal::currentUser();
    $roles = $current_user->getRoles();

    // Build user options based on access level.
    $name = [];
    if (in_array('administrator', $roles)) {
      // Get all active users.
      $query = \Drupal::database()->select('users_field_data', 'u');
      $query->fields('u', ['uid']);
      $query->condition('u.status', 1);
      $query->condition('u.uid', 0, '>');
      $uids = $query->execute()->fetchCol();
    }
    else {
      $uid = $current_user->id();
      $uids = idestination_handler_get_employees_under_user($uid);
    }

    foreach ($uids as $user_uid) {
      $user_entity = \Drupal\user\Entity\User::load($user_uid);
      if ($user_entity) {
        $first = $user_entity->get('field_first_name')->value ?? '';
        $last = $user_entity->get('field_last_name')->value ?? '';
        $full_name = trim($first . ' ' . $last);
        if ($full_name) {
          $name[$user_uid] = $full_name;
        }
      }
    }
    asort($name);
    $final_name = ['all' => $this->t('All')] + $name;

    $form['select_user'] = [
      '#type' => 'select',
      '#title' => $this->t('For Whom'),
      '#options' => $final_name,
      '#default_value' => $filter_user_id,
      '#attributes' => ['class' => ['inotes-select-user-filter']],
    ];

    $form['feedback_start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Enter Start Date'),
      '#default_value' => $filter_start_date,
    ];

    $form['feedback_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Enter End Date'),
      '#default_value' => $filter_end_date,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $start_date = $form_state->getValue('feedback_start_date');
    $end_date = $form_state->getValue('feedback_end_date');

    if (empty($start_date) && !empty($end_date)) {
      $form_state->setErrorByName('feedback_start_date', $this->t('Please enter start date.'));
    }
    if (!empty($end_date) && !empty($start_date) && $end_date < $start_date) {
      $form_state->setErrorByName('feedback_start_date', $this->t('End date should be greater than Start date.'));
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $form_state->setRedirect('inotes.view', [], [
      'query' => [
        'user_id' => $form_state->getValue('select_user'),
        'start_date' => $form_state->getValue('feedback_start_date'),
        'end_date' => $form_state->getValue('feedback_end_date'),
      ],
    ]);
  }

}
