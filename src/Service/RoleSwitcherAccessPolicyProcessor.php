<?php

namespace Drupal\role_switcher_session\Service;

use Drupal\Core\Session\AccessPolicyInterface;
use Drupal\Core\Session\AccessPolicyProcessorInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Session\CalculatedPermissionsInterface;

/**
 * Applies the switched role to every permission check on the current user.
 *
 * Core statically caches calculated permissions by the roles of the
 * current_user service, which are the switched ones. A permission check on
 * the user entity of the current user would calculate the permissions from
 * all roles of the account, and store them for the switched role. This makes
 * the user.permissions cache context wrong, so output of another role, such as
 * the toolbar, is served from the render cache.
 */
class RoleSwitcherAccessPolicyProcessor implements AccessPolicyProcessorInterface {

  /**
   * Constructs a RoleSwitcherAccessPolicyProcessor.
   *
   * @param \Drupal\Core\Session\AccessPolicyProcessorInterface $inner
   *   The decorated access policy processor.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user, with the switched role applied.
   */
  public function __construct(
    protected AccessPolicyProcessorInterface $inner,
    protected AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function addAccessPolicy(AccessPolicyInterface $access_policy): void {
    $this->inner->addAccessPolicy($access_policy);
  }

  /**
   * {@inheritdoc}
   */
  public function processAccessPolicies(AccountInterface $account, string $scope = AccessPolicyInterface::SCOPE_DRUPAL): CalculatedPermissionsInterface {
    if ((int) $account->id() === (int) $this->currentUser->id()) {
      $account = $this->currentUser;
    }

    return $this->inner->processAccessPolicies($account, $scope);
  }

}
