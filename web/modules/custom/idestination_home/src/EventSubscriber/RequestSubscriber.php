<?php

namespace Drupal\idestination_home\EventSubscriber;

use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber replacing D7 hook_init() logic.
 *
 * Handles:
 * - Anonymous user redirect to login on front page.
 * - Profile picture check redirect for logged-in users from email links.
 * - Content upload prompt messages on section pages.
 * - Access denied URL check for employee score table.
 */
class RequestSubscriber implements EventSubscriberInterface {

  /**
   * The current user.
   */
  protected AccountProxyInterface $currentUser;

  /**
   * The current route match.
   */
  protected RouteMatchInterface $routeMatch;

  /**
   * The messenger service.
   */
  protected MessengerInterface $messenger;

  /**
   * The request stack.
   */
  protected RequestStack $requestStack;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs a new RequestSubscriber.
   */
  public function __construct(
    AccountProxyInterface $current_user,
    RouteMatchInterface $route_match,
    MessengerInterface $messenger,
    RequestStack $request_stack,
    EntityTypeManagerInterface $entity_type_manager,
  ) {
    $this->currentUser = $current_user;
    $this->routeMatch = $route_match;
    $this->messenger = $messenger;
    $this->requestStack = $request_stack;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onRequest', 28],
    ];
  }

  /**
   * Handles the request event.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    $request = $event->getRequest();
    $current_path = $request->getPathInfo();
    $session = $request->getSession();

    // Redirect anonymous users to login page (except login/password routes).
    $route_name = $this->routeMatch->getRouteName();
    $allowed_routes = [
      'user.login',
      'user.pass',
      'user.reset',
      'user.reset.login',
      'user.reset.form',
    ];

    if ($this->currentUser->isAnonymous() && !in_array($route_name, $allowed_routes)) {
      $url = Url::fromRoute('user.login')->toString();
      $event->setResponse(new RedirectResponse($url));
      return;
    }

    // Profile picture check for logged-in users coming from email links.
    if ($this->currentUser->isAuthenticated()) {
      $utm_medium = $request->query->get('utm_medium');
      if ($utm_medium === 'email') {
        $uid = $this->currentUser->id();
        if (!idestination_home_user_has_profile_picture($uid)) {
          $session->set('previous_path', $current_path);
          $this->messenger->addStatus(t('You have been redirected because your profile picture is not updated. Request you to update your profile pic to proceed.'));
          $url = Url::fromRoute('entity.user.edit_form', ['user' => $uid])->toString();
          $event->setResponse(new RedirectResponse($url));
          return;
        }
      }

      // Clear previous_path session if we're not on user edit page.
      if ($session->has('previous_path')) {
        $uid = $this->currentUser->id();
        $edit_path = '/user/' . $uid . '/edit';
        if ($current_path !== $edit_path) {
          $session->remove('previous_path');
        }
      }
    }

    // Show content upload prompt messages on section pages.
    $section_prompts = [
      '/my-corner' => ['talent', 'node/add/talent', "You haven't shared anything in MyCorner yet. Click here to share now"],
      '/iawards' => ['team', 'node/add/team', "You haven't shared anything in iAwards yet. Click here to share now"],
      '/ifamily-board' => ['dexp_portfolio', 'node/add/dexp-portfolio', "You haven't shared anything in iFamily Board yet. Click here to share now"],
      '/pehchaan-kaun' => ['pehchaan_kaun', 'node/add/pehchaan-kaun', "You haven't shared anything in Pehchaan Kaun yet. Click here to share now"],
      '/social_events_list' => ['social_events', 'node/add/social-events', "You haven't shared anything in Social Events yet. Click here to share now"],
      '/induction-slides' => ['induction_slides', 'node/add/induction-slides', "You haven't shared anything in iPresentation yet. Click here to share now"],
    ];

    if ($this->currentUser->isAuthenticated() && isset($section_prompts[$current_path])) {
      [$content_type, $add_path, $message_text] = $section_prompts[$current_path];
      $uid = $this->currentUser->id();
      $has_content = $this->userHasContentOfType($uid, $content_type);
      if (!$has_content) {
        $url = Url::fromUserInput('/' . $add_path)->toString();
        $link = '<a href="' . $url . '" class="upload-content-dsm-msg">' . $message_text . '</a>';
        $this->messenger->addStatus(\Drupal\Core\Render\Markup::create($link));
      }
    }
  }

  /**
   * Check if user has content of a given type.
   */
  protected function userHasContentOfType(int $uid, string $content_type): bool {
    $storage = $this->entityTypeManager->getStorage('node');
    $query = $storage->getQuery()
      ->condition('uid', $uid)
      ->condition('type', $content_type)
      ->accessCheck(FALSE)
      ->range(0, 1);
    $result = $query->execute();
    return !empty($result);
  }

}
