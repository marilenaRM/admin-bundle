<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Stimulus;

use PHPUnit\Framework\TestCase;

final class StimulusLazyLoadingTest extends TestCase
{
    private const string CONTROLLERS_DIR = __DIR__ . '/../../../assets/controllers';

    private const array EAGER_CONTROLLERS = [
        'lumine_layout_controller.js',
        'lumine_modal_action_controller.js',
        'lumine_confirm_modal_controller.js',
        'lumine_modal_crud_controller.js',
        'lumine_toast_controller.js',
    ];

    private const array LAZY_CONTROLLERS = [
        'chart_controller.js',
        'lumine_autocomplete_controller.js',
        'lumine_builder_controller.js',
        'lumine_bulk_controller.js',
        'lumine_clipboard_controller.js',
        'lumine_code_editor_controller.js',
        'lumine_collapsible_controller.js',
        'lumine_collection_controller.js',
        'lumine_dirty_form_controller.js',
        'lumine_dropdown_controller.js',
        'lumine_form_guard_controller.js',
        'lumine_inline_create_controller.js',
        'lumine_nav_group_controller.js',
        'lumine_media_upload_controller.js',
        'lumine_notifications_controller.js',
        'lumine_password_controller.js',
        'lumine_reactive_form_controller.js',
        'lumine_reorder_controller.js',
        'lumine_repeater_controller.js',
        'lumine_rich_text_controller.js',
        'lumine_row_link_controller.js',
        'lumine_shortcuts_controller.js',
        'lumine_slug_controller.js',
        'lumine_table_columns_controller.js',
        'lumine_tabs_controller.js',
        'lumine_tags_controller.js',
        'lumine_toggle_controller.js',
        'lumine_wizard_controller.js',
    ];

    public function testLazyControllersHaveAnnotation(): void
    {
        foreach (self::LAZY_CONTROLLERS as $filename) {
            $path = self::CONTROLLERS_DIR . '/' . $filename;
            $this->assertFileExists($path);
            $this->assertStringContainsString(
                "/* stimulusFetch: 'lazy' */",
                file_get_contents($path),
                "Controller $filename should have stimulusFetch: 'lazy' annotation.",
            );
        }
    }

    public function testEagerControllersHaveNoLazyAnnotation(): void
    {
        foreach (self::EAGER_CONTROLLERS as $filename) {
            $path = self::CONTROLLERS_DIR . '/' . $filename;
            $this->assertFileExists($path);
            $this->assertStringNotContainsString(
                "/* stimulusFetch: 'lazy' */",
                file_get_contents($path),
                "Controller $filename must remain eager — do not add stimulusFetch: 'lazy'.",
            );
        }
    }

    public function testAllControllersAreClassified(): void
    {
        $allFiles = array_map('basename', glob(self::CONTROLLERS_DIR . '/*.js') ?: []);
        $classified = array_merge(self::EAGER_CONTROLLERS, self::LAZY_CONTROLLERS);

        $unclassified = array_diff($allFiles, $classified);
        $this->assertEmpty(
            $unclassified,
            'New controllers must be explicitly classified as eager or lazy: ' . implode(', ', $unclassified),
        );
    }
}
