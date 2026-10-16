{{--
    Khung modal "Xem nhanh" dùng chung cho mọi thẻ sản phẩm; nội dung tải bằng fetch (product.js). · [TV2]
--}}
<div class="modal fade bloom-modal quick-view-modal" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewTitle" aria-hidden="true" data-quick-view-modal data-lenis-prevent>
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <button type="button" class="quick-view-modal__close" data-bs-dismiss="modal" aria-label="Đóng xem nhanh">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
            <div class="modal-body" data-quick-view-body></div>
        </div>
    </div>
</div>
