<?php
/** @var \WP_User|null $selected_user */
$selected_user = ($selected_user ?? null) ?: null;

if(
    isset($requestParams['doaction']) && $requestParams['doaction'] == 'show'
    && isset($requestParams['user']) && $requestParams['user']
) :
?>
    <div id="poststuff">
        <div class="actions mt-2 mb-3">
            <a class="button" href="?page=<?php echo esc_attr($menuSlug); ?>&tab=users">Back</a>
        </div>
        <div  class="row gx-3">
            <div class="col">
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle">Information</h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside">
                            <table>
                                <tbody>
                                <tr>
                                    <td>
                                        <?php
                                        // Không in toàn bộ đối tượng vì có chứa hash mật khẩu.
                                        $info = $selected_user ? [
                                            'ID'              => $selected_user->ID,
                                            'user_login'      => $selected_user->user_login,
                                            'user_email'      => $selected_user->user_email,
                                            'display_name'    => $selected_user->display_name,
                                            'user_registered' => $selected_user->user_registered,
                                        ] : [];
                                        echo '<pre>' . esc_html(print_r($info, true)) . '</pre>';
                                        ?>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
            <div class="col">
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle">Roles</h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside">
                            <table>
                                <tbody>
                                <tr>
                                    <td>
                                        <?php
                                        echo '<pre>' . esc_html(print_r($selected_user?->roles, true)) . '</pre>';
                                        ?>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle">Permissions</h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside">
                            <table>
                                <tbody>
                                <tr>
                                    <td>
                                        <?php
                                        echo '<pre>' . esc_html(print_r(array_keys(array_filter((array)$selected_user?->allcaps)), true)) . '</pre>';
                                        ?>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
elseif(
    isset($requestParams['doaction']) && $requestParams['doaction'] == 'create'
) :
?>
    <form method="POST">
        <input name="action" value="create_user" type="hidden"/>
        <?php wp_nonce_field('wpsp_lite_create_user'); ?>
        <div id="poststuff" class="row gx-3">
            <div class="col">
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle"><?php echo esc_html(wpsp_lite_trans('Add new user', null, true)); ?></h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside form-table w-auto">

                            <div class="input-group mt-2 mb-3">
                                <label for="name">
                                    <?php echo esc_html(wpsp_lite_trans('Name', null, true)); ?>:
                                    <input type="text" id="name" name="name" class="w-100 mt-1" value="<?php echo esc_attr(wp_unslash($_POST['name'] ?? 'name_' . time())); ?>"/>
                                </label>
                            </div>

                            <div class="input-group mt-2 mb-3">
                                <label for="email">
                                    <?php echo esc_html(wpsp_lite_trans('Email', null, true)); ?>:
                                    <input type="text" id="email" name="email" class="w-100 mt-1" value="<?php echo esc_attr(wp_unslash($_POST['email'] ?? 'email_' . time() . '@example.com')); ?>"/>
                                </label>
                            </div>

                            <div class="input-group mt-2">
                                <label for="password">
                                    <?php echo esc_html(wpsp_lite_trans('Password', null, true)); ?>:
                                    <input type="password" id="password" name="password" class="w-100 mt-1" value="" autocomplete="new-password"/>
                                </label>
                            </div>

                        </div>

                    </div>
                    <button type="submit" class="button button-primary"><?php echo esc_html(wpsp_lite_trans('Add new', null, true)); ?></button>
                </div>
            </div>
        </div>
    </form>

<?php
elseif(
    isset($requestParams['doaction']) && $requestParams['doaction'] == 'edit'
) :
?>
    <form method="POST">
        <input name="action" value="update_user" type="hidden"/>
        <?php wp_nonce_field('wpsp_lite_update_user'); ?>
        <div id="poststuff" class="row gx-3">
            <div class="col">
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle"><?php echo esc_html(wpsp_lite_trans('Edit user', null, true)); ?></h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside form-table w-auto">

                            <div class="input-group mt-2 mb-3">
                                <label for="name">
                                    <?php echo esc_html(wpsp_lite_trans('Name', null, true)); ?>:
                                    <input type="text" id="name" name="name" class="w-100 mt-1" value="<?php echo esc_attr(wp_unslash($_POST['name'] ?? ($selected_user->display_name ?? ''))); ?>"/>
                                </label>
                            </div>

                            <div class="input-group mt-2">
                                <label for="email">
                                    <?php echo esc_html(wpsp_lite_trans('Email', null, true)); ?>:
                                    <input type="text" id="email" name="email" class="w-100 mt-1" value="<?php echo esc_attr(wp_unslash($_POST['email'] ?? ($selected_user->user_email ?? ''))); ?>"/>
                                </label>
                            </div>

                        </div>

                    </div>
                    <button type="submit" class="button button-primary"><?php echo esc_html(wpsp_lite_trans('Update', null, true)); ?></button>
                </div>
            </div>
        </div>
    </form>

<?php
else :
?>
    <form method="GET">
        <input type="hidden" name="page" value="<?php echo esc_attr(wp_unslash($_REQUEST['page'] ?? '')); ?>"/>
        <input type="hidden" name="tab" value="<?php echo esc_attr(wp_unslash($_REQUEST['tab'] ?? '')); ?>"/>
        <?php
            $table?->prepare_items();
            $table?->views();
            $table?->search_box('Search', 'search_id');
			$table?->bulk_edit_form();
            $table?->display();
        ?>
    </form>
<?php
endif;