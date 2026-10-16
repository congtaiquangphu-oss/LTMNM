{{--
    Mega menu danh mục · [TV2]
    Mở bằng rê chuột hoặc phím Tab (motion.js), hiện bằng mờ dần + trượt nhẹ (CSS mục 09).
    Rê chuột vào cột nào thì ảnh minh họa bên phải đổi theo danh mục đó.
--}}
<div class="mega-menu" id="megaMenu" data-mega-panel>
    <div class="mega-menu__inner container-bloom">
        <div class="mega-menu__columns">
            @foreach ($menuCategories as $rootCategory)
                <div class="mega-menu__col" data-mega-image="{{ $rootCategory->image_url }}" data-mega-caption="{{ $rootCategory->name }}">
                    <a href="{{ route('categories.show', $rootCategory->slug) }}" class="mega-menu__title">{{ $rootCategory->name }}</a>
                    <ul class="mega-menu__list">
                        @foreach ($rootCategory->children as $childCategory)
                            <li><a href="{{ route('categories.show', $childCategory->slug) }}">{{ $childCategory->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        @if ($menuCategories->isNotEmpty())
            <a href="{{ route('categories.show', $menuCategories->first()->slug) }}" class="mega-menu__feature" data-mega-feature>
                <img src="{{ $menuCategories->first()->image_url }}" alt="" width="360" height="450" loading="lazy" data-mega-preview>
                <span class="mega-menu__feature-caption">
                    <span class="eyebrow">Bộ sưu tập</span>
                    <span data-mega-preview-caption>{{ $menuCategories->first()->name }}</span>
                </span>
            </a>
        @endif
    </div>
</div>
