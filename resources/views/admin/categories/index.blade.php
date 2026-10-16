{{--
    Danh sách danh mục dạng cây 2 cấp · [TV4]
    Nút xóa chỉ hiện khi danh mục không còn danh mục con và không còn sản phẩm (server vẫn kiểm tra lại).
--}}
@extends('layouts.admin')

@section('title', 'Danh mục')
@section('page_title', 'Danh mục')

@section('page_actions')
    <a href="{{ route('admin.categories.create') }}" class="btn-bloom btn-bloom--sm">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm danh mục
    </a>
@endsection

@section('content')
    <div class="admin-card admin-card--flush">
        <div class="table-responsive">
            <table class="table admin-table table-hover">
                <thead>
                    <tr>
                        <th scope="col">Danh mục</th>
                        <th scope="col">Đường dẫn</th>
                        <th scope="col" class="text-center">Thứ tự</th>
                        <th scope="col" class="text-center">Sản phẩm</th>
                        <th scope="col" class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $root)
                        @foreach ([$root, ...$root->children] as $category)
                            @php
                                $isChild = ! $category->isRoot();
                                $isDeletable = $category->products_count === 0 && ($isChild || $category->children_count === 0);
                            @endphp
                            <tr @class(['admin-table__child' => $isChild])>
                                <td>
                                    <span class="admin-entity">
                                        @if ($isChild)
                                            <i class="bi bi-arrow-return-right admin-muted" aria-hidden="true"></i>
                                        @endif
                                        <img src="{{ $category->image_url }}" alt="" class="admin-thumb" width="40" height="53" loading="lazy">
                                        <span>
                                            <strong>{{ $category->name }}</strong>
                                            @unless ($isChild)
                                                <small class="admin-muted d-block">{{ $category->children_count }} danh mục con</small>
                                            @endunless
                                        </span>
                                    </span>
                                </td>
                                <td><code class="admin-code">{{ $category->slug }}</code></td>
                                <td class="text-center">{{ $category->sort_order }}</td>
                                <td class="text-center">{{ $category->products_count }}</td>
                                <td class="text-end">
                                    <div class="admin-actions">
                                        <a href="{{ route('categories.show', $category) }}" class="admin-icon-btn" target="_blank" rel="noopener" aria-label="Xem {{ $category->name }} trên cửa hàng" title="Xem trên cửa hàng">
                                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                        </a>
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="admin-icon-btn" aria-label="Sửa {{ $category->name }}" title="Sửa">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                        @if ($isDeletable)
                                            @include('admin.partials.delete-button', [
                                                'action' => route('admin.categories.destroy', $category),
                                                'confirm' => "Xóa danh mục “{$category->name}”?",
                                                'label' => "Xóa {$category->name}",
                                            ])
                                        @else
                                            <span class="admin-icon-btn is-disabled" title="Còn sản phẩm hoặc danh mục con nên chưa xóa được" aria-hidden="true">
                                                <i class="bi bi-trash3"></i>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="5" class="admin-muted">Chưa có danh mục nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
