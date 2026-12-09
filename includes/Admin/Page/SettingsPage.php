<?php

namespace HfH\Catalog\Admin\Page;

use HfH\Catalog\Frontend;
use HfH\Catalog\Repository\Catalogs;

class SettingsPage extends AdminPage
{
    const SLUG = 'hfh-catalog-settings';

    const ACTION_UPDATE = 'hfh_catalog_settings_update';

    const ERROR_INVALID = 'invalid';
    const ERROR_MAIN_CATALOG_NOT_FOUND = 'main_catalog_not_found';

    public function page_title(): string
    {
        return __('Catalog Settings', 'hfh-catalog');
    }

    public function menu_title(): string
    {
        return __('Settings', 'hfh-catalog');
    }

    protected function handlers(): array
    {
        return [
            self::ACTION_UPDATE => 'update_settings',
        ];
    }

    public function render(): void
    {
        $frontend = Frontend::get_instance();
        $main_catalog = $frontend->main_catalog();
        $main_catalog_id = (int) ($this->values['main_catalog_id'] ?? ($main_catalog ? $main_catalog->id : 0));

        $errors = [
            self::ERROR_INVALID                => __('Please enter a valid URL base.', 'hfh-catalog'),
            self::ERROR_MAIN_CATALOG_NOT_FOUND => __('The selected main catalog no longer exists.', 'hfh-catalog'),
            self::ERROR_DB                     => __('Your changes could not be saved.', 'hfh-catalog'),
        ];
        $successes = [
            self::ACTION_UPDATE => __('Settings saved.', 'hfh-catalog'),
        ];
?>
        <div class="wrap">
            <h1><?= esc_html($this->page_title()); ?></h1>
            <?php $this->render_notices($errors, $successes); ?>

            <form method="post" action="<?= esc_url(self::url()); ?>">
                <?php wp_nonce_field(self::ACTION_UPDATE); ?>
                <input type="hidden" name="hfh_action" value="<?= esc_attr(self::ACTION_UPDATE); ?>">
                <table class="form-table" role="presentation">
                    <tr class="form-field form-required">
                        <th scope="row"><label for="hfh-catalog-url-base"><?php esc_html_e('URL base', 'hfh-catalog'); ?></label></th>
                        <td>
                            <input type="text" id="hfh-catalog-url-base" name="url_base" required aria-describedby="hfh-catalog-url-base-desc" value="<?= esc_attr($this->values['url_base'] ?? $frontend->url_base()); ?>">
                            <p class="description" id="hfh-catalog-url-base-desc">
                                <?php if (Frontend::INDEX_ENABLED) :
                                    esc_html_e('Catalog index:', 'hfh-catalog'); ?>
                                    <a href="<?= esc_url($frontend->index_url()); ?>"><?= esc_html($frontend->index_url()); ?></a><br>
                                <?php endif;
                                esc_html_e('Changing the URL base changes the address of every catalog, and existing links to them will stop working.', 'hfh-catalog'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr class="form-field">
                        <th scope="row"><label for="hfh-catalog-main-catalog"><?php esc_html_e('Main catalog', 'hfh-catalog'); ?></label></th>
                        <td>
                            <select id="hfh-catalog-main-catalog" name="main_catalog_id" aria-describedby="hfh-catalog-main-catalog-desc">
                                <option value="0"><?php esc_html_e('— None —', 'hfh-catalog'); ?></option>
                                <?php foreach (Catalogs::findAll() as $catalog) : ?>
                                    <option value="<?= esc_attr($catalog->id); ?>" <?php selected((int) $catalog->id, $main_catalog_id); ?>><?= esc_html($catalog->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description" id="hfh-catalog-main-catalog-desc">
                                <?php esc_html_e('Old links to /catalog/… redirect to this catalog. Without a main catalog, they redirect to the home page.', 'hfh-catalog'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(__('Save Changes', 'hfh-catalog')); ?>
            </form>
        </div>
<?php
    }

    protected function update_settings(): void
    {
        $this->values['url_base'] = sanitize_title(wp_unslash($_POST['url_base'] ?? ''));
        $this->values['main_catalog_id'] = absint($_POST['main_catalog_id'] ?? 0);
        $base = $this->values['url_base'];
        $main_catalog_id = $this->values['main_catalog_id'];
        $frontend = Frontend::get_instance();

        if ($base === '') {
            $this->error = self::ERROR_INVALID;
        } elseif ($main_catalog_id && !Catalogs::findById($main_catalog_id)) {
            $this->error = self::ERROR_MAIN_CATALOG_NOT_FOUND;
        } elseif (!$frontend->update_url_base($base) || !$frontend->update_main_catalog_id($main_catalog_id)) {
            $this->error = self::ERROR_DB;
        }

        if ($this->error === '') {
            $this->redirect_with_notice(self::url());
        }
    }
}
