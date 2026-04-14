<?php

namespace Drupal\idestination_home\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides the iDestination Header Block.
 *
 * D7: idestination_header_block in hook_block_view()
 *
 * @Block(
 *   id = "idestination_header_block",
 *   admin_label = @Translation("iDestination Header Block"),
 *   category = @Translation("iDestination"),
 * )
 */
class HeaderBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The current user.
   */
  protected AccountProxyInterface $currentUser;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $uid = $this->currentUser->id();
    if ($uid == 0) {
      return [];
    }

    $user = $this->entityTypeManager->getStorage('user')->load($uid);
    if (!$user) {
      return [];
    }

    $first_name = $user->get('field_first_name')->value ?? '';
    $last_name = $user->get('field_last_name')->value ?? '';
    $user_name = trim($first_name . ' ' . $last_name);

    // Get profile picture URL.
    $profile_pic_url = '';
    if ($user->hasField('field_profile_picture') && !$user->get('field_profile_picture')->isEmpty()) {
      $file = $user->get('field_profile_picture')->entity;
      if ($file) {
        $image_style = $this->entityTypeManager->getStorage('image_style')->load('thumbnail');
        if ($image_style) {
          $profile_pic_url = $image_style->buildUrl($file->getFileUri());
        }
      }
    }

    $edit_url = Url::fromRoute('entity.user.edit_form', ['user' => $uid])->toString();
    $logout_url = Url::fromRoute('user.logout')->toString();

    $build = [
      '#theme' => 'idestination_header_block',
      '#user_name' => $user_name,
      '#profile_pic_url' => $profile_pic_url,
      '#edit_url' => $edit_url,
      '#logout_url' => $logout_url,
      '#uid' => $uid,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => ['user:' . $uid],
      ],
      '#attached' => [
        'library' => ['idestination_home/home'],
      ],
    ];

    return $build;
  }

}
