<?php

namespace Drupal\inotes\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * User feedback form.
 *
 * D7: users_feedback_form()
 */
class UsersFeedbackForm extends FormBase {

  public function getFormId(): string {
    return 'inotes_users_feedback_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $uid = NULL): array {
    $current_user = \Drupal::currentUser();
    $current_uid = $current_user->id();
    $roles = $current_user->getRoles();

    // Access check - user must be admin, HR, or have this person reporting to them.
    $has_access = in_array('administrator', $roles);
    if (!$has_access) {
      $employees = idestination_handler_get_employees_under_user($current_uid);
      $all_subordinates = [];
      // Recursively get all subordinates.
      $queue = $employees;
      while (!empty($queue)) {
        $next_uid = array_shift($queue);
        $all_subordinates[] = $next_uid;
        $sub_employees = idestination_handler_get_employees_under_user($next_uid);
        foreach ($sub_employees as $sub) {
          $queue[] = $sub;
        }
      }
      $has_access = in_array($uid, $all_subordinates);
    }

    if (!$has_access) {
      $form['access_denied'] = [
        '#markup' => '<p>' . $this->t('You do not have permission to write feedback for this user.') . '</p>',
      ];
      return $form;
    }

    $user_entity = \Drupal\user\Entity\User::load($uid);
    $user_name = '';
    if ($user_entity) {
      $user_name = trim(($user_entity->get('field_first_name')->value ?? '') . ' ' . ($user_entity->get('field_last_name')->value ?? ''));
    }

    $form['hidden_id'] = [
      '#type' => 'hidden',
      '#value' => $uid,
    ];

    $form['heading'] = [
      '#markup' => '<div class="inotes-feedback-form-heading"><h3>Feedback form for <span class="feedback-receiver-name" style="color:#cd2832">'
        . $user_name . '</span>.</h3></div>',
    ];

    $form['feedback'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Write A Feedback About @name', ['@name' => $user_name]),
      '#required' => TRUE,
      '#format' => 'basic_html',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Proceed'),
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = $form_state->getValue('hidden_id');
    $feedback = $form_state->getValue('feedback')['value'] ?? '';

    // Store in session for preview page.
    $session = \Drupal::request()->getSession();
    $session->set('inotes_feedback', $feedback);

    $form_state->setRedirect('inotes.preview_feedback', ['uid' => $uid]);
  }

}
