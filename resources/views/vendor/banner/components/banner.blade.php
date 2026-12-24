<div
    @class([
        'mt-4' => $banner->getLocation() === 'panel',
        '' => $banner->getLocation() === 'body',
        '' => $banner->getLocation() === 'nav',
        '' => $banner->getLocation() === 'global_search',
    ])
>
    @if ($banner->isVisible())
        @php
            $safeColor = static function (?string $color, string $fallback): string {
                $value = trim((string) $color);
                if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) === 1) {
                    return $value;
                }
                if (preg_match('/^(?:rgb|hsl)a?\(\s*[0-9.%\s,\/]+\)$/i', $value) === 1) {
                    return $value;
                }

                return $fallback;
            };

            $start_color = $safeColor($banner->start_color, '#111827');
            $end_color = $banner->background_type === 'gradient'
                ? $safeColor($banner->end_color, $start_color)
                : $start_color;
            $text_color = $safeColor($banner->text_color, '#FFFFFF');
            $icon_color = $safeColor($banner->icon_color, '#FFFFFF');

            $purifierConfig = \HTMLPurifier_Config::createDefault();
            $purifierConfig->set('HTML.Allowed', 'a[href|title|target|rel],b,strong,i,em,u,br,span,p');
            $purifierConfig->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $purifierConfig->set('Attr.AllowedFrameTargets', ['_blank']);
            $purifierConfig->set('HTML.TargetNoopener', true);
            $purifierConfig->set('HTML.Nofollow', true);
            $purifierConfig->set('Cache.DefinitionImpl', null);
            $sanitizedContent = (new \HTMLPurifier($purifierConfig))->purify((string) $banner->content);
        @endphp
        <div
            x-title="banner-component"
            x-cloak
            x-show="show"
            x-data="{
                show: true,
                storageKey: 'kenepa-banners::closed',
                init() {
                    this.hasBeenClosedByUser();
                },
                close() {
                    this.show = false;
                    let storedBanners = localStorage.getItem(this.storageKey)
                    storedBanners = JSON.parse(storedBanners)

                    if (storedBanners) {
                        storedBanners.push(this.bannerId)
                        localStorage.setItem(this.storageKey, JSON.stringify(storedBanners))
                    } else {
                        let banners = [this.bannerId]
                        localStorage.setItem(this.storageKey, JSON.stringify(banners));
                    }
                },
                hasBeenClosedByUser() {
                    let storedBanners = localStorage.getItem(this.storageKey)

                    if (storedBanners) {
                        let parsedBanners = JSON.parse(storedBanners);
                        if (parsedBanners.indexOf(this.bannerId) > -1) {
                            this.show = false;
                        }
                    }
                },
                bannerId: '{{ $banner->id }}',
            }"
            style="background-color: {{ $start_color }}; background-image: linear-gradient(to right, {{ $start_color }}, {{ $end_color }}); color: {{ $text_color }};"
            id="{{ $banner->id }}"
            @class([
               'grid grid-cols-12 pl-6 py-2 pr-8',
               'rounded-lg' => $banner->render_location !== \Filament\View\PanelsRenderHook::BODY_START
            ])>
            <div class="col-span-11 flex items-center">
                <div>
                    @if ($banner->icon)
                        <x-filament::icon
                            alias="banner::close"
                            :icon="$banner->icon"
                            style="color: {{ $icon_color }}"
                            class="h-6 w-6 mr-2 text-gray-500 dark:text-gray-400 text-white"
                        />
                    @endif
                </div>
                <div>
                    {!! $sanitizedContent !!}
                </div>
            </div>
            <div class="col-span-1 flex justify-end">
                @if ($banner->can_be_closed_by_user)
                    <x-filament::icon
                        x-on:click="close"
                        alias="banner::close"
                        icon="heroicon-m-x-mark"
                        class="h-6 w-6 text-gray-500 dark:text-gray-400 text-white cursor-pointer hover:opacity-75"
                    />
                @endif
            </div>
        </div>
    @endif
</div>
