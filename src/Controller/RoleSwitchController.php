<?php

namespace Drupal\role_switcher_session\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\role_switcher_session\Service\RoleSwitcherManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Handles role switches triggered from toolbar links.
 */
class RoleSwitchController extends ControllerBase {

  /**
   * Constructs a RoleSwitchController.
   *
   * @param \Drupal\role_switcher_session\Service\RoleSwitcherManager $manager
   *   The role switcher manager.
   */
  public function __construct(
    protected RoleSwitcherManager $manager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('role_switcher_session.manager'),
    );
  }

  /**
   * Activates a single role for the current session.
   *
   * @param string $role
   *   The role machine name.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect after switching.
   */
  public function switchRole(string $role, Request $request): RedirectResponse {
    try {
      $this->manager->setActiveRole($this->currentUser()->getAccount(), $role);
      $this->messenger()->addStatus($this->t('Switched active role successfully.'));
    }
    catch (AccessDeniedHttpException) {
      $this->messenger()->addError($this->t('You are not permitted to switch to that role.'));
    }
    return $this->redirectAfterSwitch($request);
  }

  /**
   * Clears the session role override.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect after clearing.
   */
  public function clearRole(Request $request): RedirectResponse {
    $this->manager->clearActiveRole();
    $this->messenger()->addStatus($this->t('Switched back to your original roles.'));
    return $this->redirectAfterSwitch($request);
  }

  /**
   * Redirects to the referer when safe, otherwise the front page.
   */
  protected function redirectAfterSwitch(Request $request): RedirectResponse {
    $referer = $request->headers->get('referer');
    if (is_string($referer) && $referer !== '') {
      $referer_host = parse_url($referer, PHP_URL_HOST);
      if ($referer_host === NULL || $referer_host === $request->getHost()) {
        return new RedirectResponse($referer);
      }
    }
    return new RedirectResponse(Url::fromRoute('<front>')->toString());
  }

}