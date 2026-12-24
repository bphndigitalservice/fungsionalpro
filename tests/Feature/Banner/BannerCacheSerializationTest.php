<?php

namespace Tests\Feature\Banner;

use Filament\Facades\Filament;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Kenepa\Banner\Facades\BannerManager;
use Kenepa\Banner\Models\Banner as BannerModel;
use Tests\TestCase;

class BannerCacheSerializationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);

        Cache::flush();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_banner_lookup_survives_a_serializing_cache_hit_when_objects_are_not_unserializable(): void
    {
        BannerModel::query()->create([
            'data' => $this->bannerPayload(),
        ]);

        $first = BannerManager::getAll();
        $second = BannerManager::getAll();

        $this->assertCount(1, $first);
        $this->assertCount(1, $second);
        $this->assertSame('cache-hit-banner', $second[0]->id);
        $this->assertIsArray(Cache::get('kenepa::db-banners'));
    }

    public function test_banner_lookup_rebuilds_when_cache_holds_an_unserializable_collection(): void
    {
        BannerModel::query()->create([
            'data' => $this->bannerPayload(),
        ]);

        Cache::forever(
            'kenepa::db-banners',
            BannerModel::all()->map(fn (BannerModel $banner) => $banner->data),
        );

        $banners = BannerManager::getAll();

        $this->assertCount(1, $banners);
        $this->assertSame('cache-hit-banner', $banners[0]->id);
        $this->assertIsArray(Cache::get('kenepa::db-banners'));
    }

    public function test_login_page_loads_after_banner_cache_is_warmed(): void
    {
        BannerModel::query()->create([
            'data' => $this->bannerPayload(),
        ]);

        $this->get(Filament::getLoginUrl())->assertOk();
        $this->get(Filament::getLoginUrl())->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function bannerPayload(): array
    {
        return [
            'id' => 'cache-hit-banner',
            'name' => 'Cache hit banner',
            'content' => 'Hello',
            'is_active' => true,
            'active_since' => now()->toDateTimeString(),
            'icon' => null,
            'background_type' => 'solid',
            'start_color' => '#111827',
            'end_color' => null,
            'start_time' => null,
            'end_time' => null,
            'can_be_closed_by_user' => true,
            'text_color' => '#FFFFFF',
            'icon_color' => '#FFFFFF',
            'render_location' => PanelsRenderHook::BODY_START,
            'scope' => null,
            'link_url' => null,
            'link_text' => null,
            'link_click_action' => null,
            'link_button_style' => null,
            'link_button_color' => null,
            'link_text_color' => null,
            'link_active' => null,
            'link_open_in_new_tab' => null,
            'link_button_icon' => null,
            'link_button_icon_color' => null,
        ];
    }
}
