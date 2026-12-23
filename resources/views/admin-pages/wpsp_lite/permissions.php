<?php
if(isset($requestParams['action']) && $requestParams['action'] == 'create') :
    ?>
    <form method="POST">
        <input name="action" value="create_permission" type="hidden"/>
        <?php wp_nonce_field('wpsp_lite_create_permission'); ?>
        <div id="poststuff" class="row gx-3">
            <div class="col">
                <div class="meta-box-sortables ui-sortable">
                    <div class="postbox">

                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle">Add new permission</h2>
                            <div class="handle-actions">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="toggle-indicator"></span>
                                </button>
                            </div>
                        </div>

                        <div class="inside form-table w-auto">

                            <div class="input-group mt-2 mb-3">
                                <label for="name">
                                    Name:
                                    <input type="text" id="name" name="name" class="w-100 mt-1" required pattern="[a-z][a-z0-9_\-]{1,59}" placeholder="vd: export_orders"/>
                                </label>
                            </div>

                            <div class="input-group mt-2">
                                <label for="role">
                                    Role:
                                    <select id="role" name="role" class="w-100 mt-1"><?php wp_dropdown_roles('administrator'); ?></select>
                                </label>
                            </div>

                        </div>

                    </div>
                    <button type="submit" class="button button-primary">Add new</button>
                </div>
            </div>
        </div>
    </form>
<?php else : ?>
    <form method="GET">
        <input type="hidden" name="page" value="<?php echo esc_attr(wp_unslash($_REQUEST['page'] ?? '')); ?>"/>
        <input type="hidden" name="tab" value="<?php echo esc_attr(wp_unslash($_REQUEST['tab'] ?? '')); ?>"/>
        <?php
        $table?->prepare_items();
        $table?->views();
        $table?->search_box('Search', 'search_id');
        $table?->display();
        ?>
    </form>
<?php endif; ?>