{{--
    Form sản phẩm, dùng chung cho trang thêm và sửa · [TV4]
    Biến: $product (model mới hoặc đang sửa, trang sửa đã nạp images và variants), $categories (danh mục gốc kèm con).
    - Biến thể: mỗi dòng là size, màu, mã màu, SKU, tồn kho; admin.js thêm/xóa dòng từ thẻ template.
    - Ảnh: ảnh cũ sắp xếp bằng nút trái/phải (thứ tự gửi lên qua các ô ẩn image_order[]), ảnh đầu tiên là ảnh đại diện.
      Nút xóa ảnh thuộc các form riêng đặt SAU form này (HTML không cho form lồng nhau), liên kết qua thuộc tính form="...".
--}}
@php
    $isEditing = $product->exists;
    $variantRows = old('variants', $isEditing
        ? $product->variants->map(fn ($variant) => $variant->only(['id', 'size', 'color', 'color_hex', 'sku', 'stock']))->all()
        : [['id' => null, 'size' => 'M', 'color' => '', 'color_hex' => '#F4C2C2', 'sku' => null, 'stock' => 0]]);
    $selectedCategory = (string) old('category_id', $product->category_id);
@endphp

@if ($errors->any())
    <x-alert type="error" class="admin-form__alert">Có {{ $errors->count() }} chỗ cần sửa, bạn xem các ô có viền đỏ bên dưới nhé.</x-alert>
@endif

<form method="POST" action="{{ $isEditing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="admin-form" novalidate>
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="admin-form__main">
        <section class="admin-card admin-form__section">
            <h2 class="admin-card__title">Thông tin sản phẩm</h2>

            <div class="form-grid">
                <div class="form-grid__full">
                    <x-input name="name" label="Tên sản phẩm" :value="$product->name" required maxlength="150" />
                </div>
                <x-input name="slug" label="Đường dẫn (slug)" :value="$product->slug" maxlength="180" help="Để trống thì tự tạo từ tên." />

                <div class="field">
                    <label for="field-category_id" class="form-label">Danh mục <span class="field__required" aria-hidden="true">*</span></label>
                    <select id="field-category_id" name="category_id" @class(['form-select', 'is-invalid' => $errors->has('category_id')]) required>
                        <option value="">Chọn danh mục</option>
                        @foreach ($categories as $root)
                            <optgroup label="{{ $root->name }}">
                                <option value="{{ $root->id }}" @selected($selectedCategory === (string) $root->id)>{{ $root->name }} (chung)</option>
                                @foreach ($root->children as $child)
                                    <option value="{{ $child->id }}" @selected($selectedCategory === (string) $child->id)>{{ $child->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="price" label="Giá gốc (₫)" :value="$product->price" required inputmode="numeric" placeholder="VD 450.000" />
                <x-input name="sale_price" label="Giá khuyến mãi (₫)" :value="$product->sale_price" inputmode="numeric" placeholder="Để trống nếu không giảm" />

                <div class="form-grid__full">
                    <x-input name="description" type="textarea" label="Mô tả" :value="$product->description" rows="5" maxlength="5000" />
                </div>
                <div class="form-grid__full">
                    <x-input name="material" type="textarea" label="Chất liệu và bảo quản" :value="$product->material" rows="3" maxlength="2000" />
                </div>
            </div>
        </section>

        <section class="admin-card admin-form__section" aria-labelledby="variantsTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="variantsTitle">Biến thể (size, màu, tồn kho)</h2>
                <button type="button" class="btn-bloom btn-bloom--outline btn-bloom--sm" data-variant-add>
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm biến thể
                </button>
            </div>
            @error('variants')
                <p class="field__error">{{ $message }}</p>
            @enderror

            <div class="table-responsive">
                <table class="table admin-table variant-table">
                    <thead>
                        <tr>
                            <th scope="col">Size</th>
                            <th scope="col">Màu</th>
                            <th scope="col">Mã màu</th>
                            <th scope="col">SKU</th>
                            <th scope="col">Tồn kho</th>
                            <th scope="col"><span class="visually-hidden">Xóa</span></th>
                        </tr>
                    </thead>
                    <tbody data-variant-list>
                        @foreach (array_values($variantRows) as $index => $row)
                            @include('admin.products._variant-row', ['index' => $index, 'row' => $row])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="field__help">Xóa một dòng rồi bấm Lưu thì biến thể đó bị xóa; đơn hàng cũ vẫn giữ đủ thông tin nhờ dữ liệu chụp lại lúc đặt.</p>

            {{-- Mẫu dòng mới: admin.js sao chép và thay __INDEX__ bằng số thứ tự chưa dùng --}}
            <template data-variant-template>
                @include('admin.products._variant-row', ['index' => '__INDEX__', 'row' => []])
            </template>
        </section>

        <section class="admin-card admin-form__section" aria-labelledby="imagesTitle">
            <h2 class="admin-card__title" id="imagesTitle">Ảnh sản phẩm</h2>

            @if ($isEditing && $product->images->isNotEmpty())
                <ul class="image-manager" data-image-manager aria-label="Ảnh hiện có, ảnh đầu tiên là ảnh đại diện">
                    @foreach ($product->images as $image)
                        <li class="image-manager__item" data-image-item>
                            <input type="hidden" name="image_order[]" value="{{ $image->id }}">
                            <img src="{{ $image->url }}" alt="Ảnh {{ $loop->iteration }} của {{ $product->name }}" width="150" height="200" loading="lazy">
                            <span class="image-manager__cover">Ảnh đại diện</span>
                            <div class="image-manager__tools">
                                <button type="button" class="admin-icon-btn" data-image-move="-1" aria-label="Đưa ảnh lên trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                                <button type="button" class="admin-icon-btn" data-image-move="1" aria-label="Đưa ảnh ra sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                                <button type="submit" form="delete-image-{{ $image->id }}" class="admin-icon-btn admin-icon-btn--danger" aria-label="Xóa ảnh {{ $loop->iteration }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="field__help">Ảnh đứng đầu là ảnh đại diện ở trang danh sách. Đổi thứ tự xong nhớ bấm Lưu.</p>
            @endif

            <div class="field">
                <label for="field-images" class="form-label">Tải ảnh mới lên</label>
                <input type="file" id="field-images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple @class(['form-control', 'is-invalid' => $errors->has('images') || $errors->has('images.*')]) data-upload-input>
                @if ($errors->has('images') || $errors->has('images.*'))
                    <p class="field__error">{{ $errors->first('images') ?: $errors->first('images.*') }}</p>
                @else
                    <p class="field__help">Tối đa {{ \App\Http\Requests\Admin\ProductRequest::MAX_IMAGES }} ảnh mỗi lần, JPG, PNG hoặc WEBP, mỗi ảnh tối đa 2MB. Ảnh mới được xếp sau ảnh cũ.</p>
                @endif
            </div>
            <ul class="upload-preview" data-upload-preview aria-live="polite"></ul>
        </section>
    </div>

    <aside class="admin-form__side">
        <section class="admin-card admin-form__section">
            <h2 class="admin-card__title">Hiển thị</h2>
            <label class="form-check form-switch admin-switch">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" role="switch" @checked(old('is_active', $product->is_active ?? true))>
                <span class="form-check-label">Đang bán (hiện trên cửa hàng)</span>
            </label>
            <label class="form-check form-switch admin-switch">
                <input type="checkbox" name="is_featured" value="1" class="form-check-input" role="switch" @checked(old('is_featured', $product->is_featured))>
                <span class="form-check-label">Sản phẩm nổi bật</span>
            </label>

            @if ($isEditing)
                <dl class="admin-meta">
                    <div><dt>Tạo lúc</dt><dd>{{ $product->created_at->format('H:i d/m/Y') }}</dd></div>
                    <div><dt>Sửa lần cuối</dt><dd>{{ $product->updated_at->format('H:i d/m/Y') }}</dd></div>
                </dl>
                @if ($product->is_active)
                    <a href="{{ route('products.show', $product) }}" class="link-underline" target="_blank" rel="noopener">Xem trên cửa hàng</a>
                @endif
            @endif
        </section>

        <div class="admin-form__actions">
            <button type="submit" class="btn-bloom btn-bloom--block">{{ $isEditing ? 'Lưu thay đổi' : 'Thêm sản phẩm' }}</button>
            <a href="{{ route('admin.products.index') }}" class="btn-bloom btn-bloom--outline btn-bloom--block">Quay lại danh sách</a>
        </div>
    </aside>
</form>

{{-- Form xóa từng ảnh, nằm NGOÀI form sản phẩm; nút xóa bên trên trỏ tới đây bằng thuộc tính form="delete-image-..." --}}
@if ($isEditing)
    @foreach ($product->images as $image)
        <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', $image) }}" class="d-none" data-confirm="Xóa ảnh này? File ảnh sẽ bị xóa khỏi máy chủ." data-confirm-title="Xóa ảnh" data-confirm-button="Xóa ảnh">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endif
