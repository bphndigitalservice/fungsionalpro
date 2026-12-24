<?php

namespace Tests\Feature\Docker;

use Tests\TestCase;

class StorageLinkReadOnlyFilesystemTest extends TestCase
{
    public function test_production_image_creates_the_public_storage_link_at_build_time(): void
    {
        $dockerfile = file_get_contents(base_path('Dockerfile'));

        $this->assertNotFalse($dockerfile);
        $this->assertStringContainsString('storage/app/public', $dockerfile);
        $this->assertMatchesRegularExpression(
            '/ln\s+-s[^\n]*public\/storage/',
            $dockerfile,
            'Read-only production containers cannot create public/storage at boot, so the image must bake the symlink in.',
        );
    }

    public function test_container_boot_skips_storage_link_when_the_public_directory_is_not_writable(): void
    {
        $startContainer = file_get_contents(base_path('deployment/start-container'));

        $this->assertNotFalse($startContainer);
        $this->assertMatchesRegularExpression(
            '/public\/storage/',
            $startContainer,
        );
        $this->assertMatchesRegularExpression(
            '/-w[^\n]*public|-w[^\n]*ROOT.*public|\[ -w /',
            $startContainer,
            'Boot must not run storage:link when /var/www/html/public is on a read-only root filesystem.',
        );
    }
}
