<?php

namespace Drupal\idestination_social_events\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for sending mail to social event participants.
 *
 * D7: send_mail_participants_form()
 */
class SendMailParticipantsForm extends FormBase {

  protected Connection $database;
  protected MailManagerInterface $mailManager;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    $instance->mailManager = $container->get('plugin.manager.mail');
    return $instance;
  }

  public function getFormId(): string {
    return 'idestination_social_events_send_mail_participants_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $nid = NULL): array {
    $form['nid'] = [
      '#type' => 'hidden',
      '#value' => $nid,
    ];

    $node = \Drupal::entityTypeManager()->getStorage('node')->load($nid);
    $event_title = $node ? $node->getTitle() : '';

    $form['info'] = [
      '#markup' => '<p>' . $this->t('Send email to all participants of: <strong>@title</strong>', ['@title' => $event_title]) . '</p>',
    ];

    $form['subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subject'),
      '#required' => TRUE,
      '#default_value' => $this->t('Update: @title', ['@title' => $event_title]),
    ];

    $form['message'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Message'),
      '#required' => TRUE,
      '#format' => 'basic_html',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Send Email'),
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $nid = $form_state->getValue('nid');
    $subject = $form_state->getValue('subject');
    $message = $form_state->getValue('message')['value'] ?? '';

    $node = \Drupal::entityTypeManager()->getStorage('node')->load($nid);
    if (!$node) {
      $this->messenger()->addError($this->t('Event not found.'));
      return;
    }

    // Collect all participant emails.
    $emails = [];

    // From invite_people field.
    if ($node->hasField('field_invite_people')) {
      foreach ($node->get('field_invite_people') as $item) {
        $user = \Drupal\user\Entity\User::load($item->target_id);
        if ($user) {
          $emails[] = $user->getEmail();
        }
      }
    }

    // From social_events_table.
    $invited = idestination_social_events_get_all_invited_friends($nid);
    foreach ($invited as $friend_uid) {
      $user = \Drupal\user\Entity\User::load($friend_uid);
      if ($user) {
        $emails[] = $user->getEmail();
      }
    }

    $emails = array_unique(array_filter($emails));
    $from = 'idestination1@iksula.com';

    $sent_count = 0;
    foreach ($emails as $email) {
      $params = [
        'subject' => $subject,
        'body' => $message,
      ];
      $result = $this->mailManager->mail('idestination_home', 'social_events_mail', $email, 'en', $params, $from);
      if ($result['result']) {
        $sent_count++;
      }
    }

    $this->messenger()->addStatus($this->t('Email sent to @count participants.', ['@count' => $sent_count]));
    $form_state->setRedirect('entity.node.canonical', ['node' => $nid]);
  }

}
