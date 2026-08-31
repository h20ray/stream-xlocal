/**
 * Canonical frontend role constants and access helpers.
 *
 * Values mirror the backend `App\UserRole` backed enum, which Inertia
 * serializes to its string value in `page.props.auth.user.role`. Keep the
 * string literals here in sync with `app/UserRole.php`.
 */

export const ROLE_SUPER_ADMIN = 'super_admin';
export const ROLE_ADMIN = 'admin';
export const ROLE_RADIO_MANAGER = 'radio_manager';
export const ROLE_EDITOR = 'editor';
export const ROLE_USER = 'user';

/** Roles allowed through the dashboard portal link in the header/sidebar. */
export const DASHBOARD_ROLES = [
    ROLE_SUPER_ADMIN,
    ROLE_ADMIN,
    ROLE_RADIO_MANAGER,
    ROLE_EDITOR,
] as const;

/** Roles that can view the dashboard's "Settings" section. */
export const ADMIN_ROLES = [ROLE_SUPER_ADMIN, ROLE_ADMIN] as const;

/**
 * Roles that can access the dashboard's "Radio" menu group.
 *
 * Mirrors the backend `EnsureUserIsRadioManager` middleware, which admits
 * RadioManager plus the editor/admin/super-admin staff roles.
 */
export const RADIO_ROLES = [
    ROLE_EDITOR,
    ROLE_RADIO_MANAGER,
    ROLE_ADMIN,
    ROLE_SUPER_ADMIN,
] as const;

type RoleSet = readonly string[];

const roleIsIn = (set: RoleSet) => (role: string | undefined | null) =>
    role !== undefined &&
    role !== null &&
    (set as readonly string[]).includes(role);

/** Whether a role may use the dashboard portal link. */
export const canAccessDashboard = roleIsIn(DASHBOARD_ROLES);

/** Whether a role may view the dashboard "Settings" section. */
export const isAdmin = roleIsIn(ADMIN_ROLES);

/** Whether a role may access the dashboard "Radio" menu group. */
export const canAccessRadio = roleIsIn(RADIO_ROLES);
