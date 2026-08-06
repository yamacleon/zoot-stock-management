<?php

namespace Zoot\StockManagement\Admin;

use Zoot\StockManagement\PluginHooks as Hookable;

final class Notices implements Hookable
{
    public function registerHooks(): void
    {
        add_action('admin_notices', [$this, 'missingDependencies']);
    }

    public function missingDependencies(): void
    {
        ?>
        <div class="notice notice-error">
            <p>
                <strong>Zoot Stock Management</strong> requires
                <strong>WooCommerce</strong> and
                <strong>Zoot Scooter Builder</strong> to be active.
            </p>
        </div>
        <?php
    }
}
