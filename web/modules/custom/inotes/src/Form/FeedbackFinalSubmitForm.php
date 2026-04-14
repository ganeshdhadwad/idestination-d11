<?php

namespace Drupal\inotes\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Final submit form for feedback (after preview).
 *
 * D7: user_feedback_finalsubmit_form()
 */
class FeedbackFinalSubmitForm extends FormBase {

  protected Connection $database;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  public function getFormId(): string {
    return 'inotes_feedback_final_submit_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $uid = NULL): array {
    $form['uid'] = [
      '#type' => 'hidden',
      '#value' => $uid,
    ];

    $form['back_button'] = [
      '#markup' => '<input type="button" value="Edit" onClick="window.history.back();" class="btn inotes-feedback-back-button">',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = $form_state->getValue('uid');
    $session = \Drupal::request()->getSession();
    $feedback = $session->get('inotes_feedback', '');
    $current_user = \Drupal::currentUser();

    $this->database->insert('inotes_feedback')
      ->fields([
        'user_id' => $uid,
        'feedback' => $feedback,
        'feedback_author_uid' => $current_user->id(),
        'feedback_date_time' => time(),
      ])
      ->execute();

    $session->remove('inotes_feedback');
    $this->messenger()->addStatus($this->t('Thank you for posting your Feedback.'));
    $form_state->setRedirect('idestination_handler.organisation_hierarchy');
  }

}
