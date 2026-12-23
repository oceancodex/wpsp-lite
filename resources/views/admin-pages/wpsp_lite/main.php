<?php
/**
 * @var \WPSPCORELITE\App\View\View $this
 * @var array  $requestParams
 * @var string $menuSlug
 */
$titles = [
	'dashboard'    => 'Dashboard',
	'license'      => 'License key',
	'database'     => 'Database',
	'settings'     => 'Settings',
	'tools'        => 'Tools',
	'table'        => 'Table',
	'roles'        => 'Roles',
	'permissions'  => 'Permissions',
	'users'        => 'Users',
	'activity_log' => 'Activity log',
];

// Chỉ các tab có trong danh sách trên mới được render.
$tab = $requestParams['tab'] ?? null;
$tab = is_string($tab) && isset($titles[$tab]) ? $tab : 'dashboard';

$this->extends('admin-pages.layout');
$this->section('title', wpsp_lite_trans($titles[$tab], null, true));
?>

<?php $this->section('after-title'); ?>
	<?php if ($tab == 'roles'): ?>
		<a href="<?php echo esc_url(wpsp_lite_route('AdminPages', 'wpsp_lite.roles.index', ['action' => 'create'], true)); ?>" class="page-title-action button-secondary align-baseline"><?php echo esc_html(wpsp_lite_trans('Add new', null, true)); ?></a>
		<a href="<?php echo esc_url(wp_nonce_url('?page=' . urlencode($menuSlug) . '&tab=roles&doaction=refresh', 'wpsp_lite_refresh_roles')); ?>" class="page-title-action button-primary"><?php echo esc_html(wpsp_lite_trans('Refresh all custom roles', null, true)); ?></a>
	<?php elseif ($tab == 'table'): ?>
		<a href="?page=<?php echo esc_attr($menuSlug); ?>&tab=table&doaction=create" class="page-title-action button-secondary align-baseline"><?php echo esc_html(wpsp_lite_trans('Add new', null, true)); ?></a>
	<?php elseif ($tab == 'permissions'): ?>
		<a href="<?php echo esc_url(wpsp_lite_route('AdminPages', 'wpsp_lite.permissions.index', ['action' => 'create'], true)); ?>" class="page-title-action button-secondary align-baseline"><?php echo esc_html(wpsp_lite_trans('Add new', null, true)); ?></a>
	<?php elseif ($tab == 'users'): ?>
		<a href="<?php echo esc_url(wpsp_lite_route('AdminPages', 'wpsp_lite.users.create', true)); ?>" class="page-title-action button-secondary align-baseline"><?php echo esc_html(wpsp_lite_trans('Add new', null, true)); ?></a>
	<?php endif; ?>
<?php $this->endSection(); ?>

<?php $this->section('before-admin-page-content'); ?>
	<?php echo $this->include('admin-pages.wpsp_lite.navigation'); ?>
<?php $this->endSection(); ?>

<?php $this->section('content'); ?>
	<?php echo $this->include('admin-pages.wpsp_lite.' . $tab); ?>
<?php $this->endSection(); ?>
