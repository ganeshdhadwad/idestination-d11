<?php

namespace Drupal\idestination_home\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form to trigger sending birthday/anniversary emails.
 *
 * D7: birthday_anniversary_email_form()
 */
class BirthdayAnniversaryEmailForm extends FormBase {

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->mailManager = $container->get('plugin.manager.mail');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'idestination_home_birthday_anniversary_email_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['description'] = [
      '#prefix' => '<div class="weekly-email-form">',
      '#markup' => $this->t('Form for send email of Birthdays & Anniversaries'),
      '#suffix' => '</div>',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Send Email'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // TODO: Migrate full birthday/anniversary email sending logic.
    // D7 version called todays_special_page() to get content,
    // then sent HTML email to configured recipients.
    $base_url = $this->getRequest()->getSchemeAndHttpHost();
    $params = [
      'body' => '<a href="' . $base_url . '/todays_special">View Today\'s Special</a>',
    ];
    $from = 'idestination1@iksula.com';

    // TODO: Replace with configured email list.
    $email_ids = [];

    foreach ($email_ids as $email) {
      $result = $this->mailManager->mail(
        'idestination_home',
        'birthday_anniversary_email',
        $email,
        'en',
        $params,
        $from
      );
      if ($result['result']) {
        $this->messenger()->addStatus($this->t('Email sent to @email', ['@email' => $email]));
      }
    }
  }

}
