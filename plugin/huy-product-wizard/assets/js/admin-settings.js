// Admin Settings Page - Tab Switching Logic
jQuery(document).ready(function ($) {
    var tabs = $('.nav-tab');
    var contents = $('.hn-tab-content');

    // Xử lý click vào tab
    tabs.on('click', function (e) {
        e.preventDefault();
        var targetTab = $(this).attr('data-tab');

        if (!targetTab) {
            return;
        }

        // Remove active class từ tất cả tabs
        tabs.removeClass('nav-tab-active');
        // Add active class cho tab được click
        $(this).addClass('nav-tab-active');

        // Ẩn tất cả content
        contents.hide();
        // Hiện content tương ứng
        $('#tab-' + targetTab).show();

        // Cập nhật URL hash
        if (history.pushState) {
            history.pushState(null, null, '#tab-' + targetTab);
        } else {
            window.location.hash = '#tab-' + targetTab;
        }
    });

    // Xử lý hash trong URL để mở tab tương ứng khi load trang
    var hash = window.location.hash;
    if (hash && hash.indexOf('#tab-') === 0) {
        var tabName = hash.replace('#tab-', '');
        var tab = $('.nav-tab[data-tab="' + tabName + '"]');
        if (tab.length) {
            tab.click();
        }
    }

    // Tự động mở tab setup nếu có GET param
    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('hn_setup_done') || urlParams.get('tab') === 'setup') {
        var setupTab = $('.nav-tab[data-tab="setup"]');
        if (setupTab.length) {
            setupTab.click();
        }
    }

    // Xử lý nút Upload Media (Tại chỗ)
    var mediaFrame;
    var currentUploadBtn; // Lưu btn hiện tại để xử lý logic folder

    $(document).on('click', '.hn-upload-media-btn', function (e) {
        e.preventDefault();
        currentUploadBtn = $(this);

        // Nếu frame đã tạo thì open lại
        if (mediaFrame) {
            mediaFrame.open();
            return;
        }

        // Tạo media frame mới
        mediaFrame = wp.media({
            title: 'Chọn hoặc Upload ảnh',
            button: {
                text: 'Sử dụng ảnh này'
            },
            multiple: false // Chỉ chọn 1 ảnh
        });

        // Xử lý khi chọn ảnh xong
        mediaFrame.on('select', function () {
            var attachment = mediaFrame.state().get('selection').first().toJSON();
            var imageId = attachment.id;
            var folderId = currentUploadBtn.data('folder-id');

            currentUploadBtn.text('Đang xử lý...');
            currentUploadBtn.prop('disabled', true);

            if (folderId) {
                // Gọi AJAX để gán folder
                $.post(ajaxurl, {
                    action: 'hn_assign_folder',
                    id: imageId,
                    folder_id: folderId
                }, function (res) {
                    if (res.success) {
                        window.location.reload();
                    } else {
                        // Vẫn reload nhưng alert lỗi nhẹ hoặc log
                        console.warn(res.data);
                        window.location.reload();
                    }
                }).fail(function () {
                    window.location.reload();
                });
            } else {
                // Fallback cũ nếu không có folder id (hiếm)
                window.location.reload();
            }
        });

        mediaFrame.open();
    });

    // Handle Delete Image
    $(document).on('click', '.hn-delete-image-btn', function (e) {
        e.preventDefault();
        if (!confirm('Bạn có chắc chắn muốn xóa ảnh này không? Hành động này không thể hoàn tác.')) return;

        var $btn = $(this);
        var id = $btn.data('attachment-id');

        $btn.text('Đang xóa...').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'hn_delete_attachment',
            id: id
        }, function (res) {
            if (res.success) {
                window.location.reload();
            } else {
                alert(res.data || 'Có lỗi xảy ra.');
                $btn.text('❌ Xóa').prop('disabled', false);
            }
        });
    });

    // Handle Replace Image
    var replaceFrame;
    var replaceBtn;
    $(document).on('click', '.hn-replace-image-btn', function (e) {
        e.preventDefault();
        replaceBtn = $(this);

        if (replaceFrame) {
            replaceFrame.open();
            return;
        }

        replaceFrame = wp.media({
            title: 'Chọn ảnh thay thế',
            button: { text: 'Thay thế ảnh này' },
            multiple: false
        });

        replaceFrame.on('select', function () {
            var attachment = replaceFrame.state().get('selection').first().toJSON();
            var newId = attachment.id;

            var oldId = replaceBtn.data('attachment-id');
            var targetSlug = replaceBtn.data('term-slug');
            var folderId = replaceBtn.data('folder-id');

            replaceBtn.text('Đang xử lý...').prop('disabled', true);

            $.post(ajaxurl, {
                action: 'hn_replace_attachment',
                old_id: oldId,
                new_id: newId,
                target_slug: targetSlug,
                folder_id: folderId
            }, function (res) {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert(res.data || 'Có lỗi xảy ra.');
                    replaceBtn.text('🔄 Thay ảnh').prop('disabled', false);
                }
            });
        });

        replaceFrame.open();
    });

    // Handle Delete Term (Attribute)
    $(document).on('click', '.hn-delete-term-btn', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var termId = $btn.data('term-id');
        var termSlug = $btn.data('term-slug');
        var taxonomy = $btn.data('taxonomy');

        if (!confirm('Bạn có chắc muốn xóa Icon/Màu này không? Hành động này sẽ xóa cả attribute và ảnh tương ứng trong FileBird.')) {
            return;
        }

        $btn.text('Đang xóa...').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'hn_delete_term',
            term_id: termId,
            term_slug: termSlug,
            taxonomy: taxonomy
        }, function (res) {
            if (res.success) {
                window.location.reload();
            } else {
                alert(res.data || 'Có lỗi xảy ra.');
                $btn.text('❌ Xóa').prop('disabled', false);
            }
        });
    });

    // Handle Delete All Items
    $(document).on('click', '.hn-delete-all-btn', function (e) {
        e.preventDefault();
        var type = $(this).data('type');
        var typeLabel = (type === 'icon') ? 'Icon' : ((type === 'font') ? 'Font' : 'Color Text');

        if (!confirm('⚠️ CẢNH BÁO: Bạn có chắc chắn muốn xóa TẤT CẢ ' + typeLabel + ' không?\n\nHành động này sẽ:\n- Xóa toàn bộ attribute ' + typeLabel + '\n- Xóa toàn bộ hình ảnh trong folder tương ứng\n- KHÔNG THỂ HOÀN TÁC!')) {
            return;
        }

        if (!confirm('Xác nhận lần 2: Bạn thực sự muốn xóa sạch dữ liệu ' + typeLabel + '?')) {
            return;
        }

        var $btn = $(this);
        $btn.text('Đang xử lý...').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'hn_delete_all_items',
            type: type
        }, function (res) {
            if (res.success) {
                alert('✅ Đã xóa thành công!');
                window.location.reload();
            } else {
                alert('❌ Lỗi: ' + (res.data || 'Không xác định'));
                $btn.text('⚠️ Thử lại').prop('disabled', false);
            }
        }).fail(function () {
            alert('❌ Lỗi kết nối server.');
            $btn.text('⚠️ Thử lại').prop('disabled', false);
        });
    });

    // Check All Checkboxes
    $(document).on('change', '.hn-check-all', function () {
        var target = $(this).data('target');
        $(target).prop('checked', $(this).prop('checked'));
    });

    // Handle Delete Selected Items
    $(document).on('click', '.hn-delete-selected-btn', function (e) {
        e.preventDefault();
        var type = $(this).data('type');
        var typeLabel = (type === 'icon') ? 'Icon' : ((type === 'font') ? 'Font' : 'Color Text');
        var selector = '.hn-check-item-' + (type === 'color_text' ? 'color' : type);

        var selected = [];
        $(selector + ':checked').each(function () {
            var val = $(this).val();
            // Font dùng filename, Icon/Color Text dùng Term ID + Slug
            if (type === 'font') {
                selected.push(val);
            } else {
                selected.push({
                    id: val,
                    slug: $(this).data('slug'),
                    taxonomy: $(this).data('taxonomy')
                });
            }
        });

        if (selected.length === 0) {
            alert('Vui lòng chọn ít nhất 1 mục để xóa.');
            return;
        }

        if (!confirm('Bạn có chắc muốn xóa ' + selected.length + ' mục ' + typeLabel + ' đã chọn không?')) {
            return;
        }

        var $btn = $(this);
        var originalText = $btn.text();

        // Prevent double click
        if ($btn.data('processing')) return;
        $btn.data('processing', true);

        $btn.text('Đang xóa ' + selected.length + ' mục...').prop('disabled', true);

        $.post(ajaxurl, {
            action: 'hn_delete_bulk_items',
            type: type,
            items: selected
        }, function (res) {
            if (res.success) {
                // Reload trang sau khi xóa thành công (Delay 500ms để DB kịp update)
                setTimeout(function () {
                    window.location.reload();
                }, 500);
            } else {
                alert('❌ Lỗi: ' + (res.data || 'Không xác định'));
                $btn.text(originalText).prop('disabled', false);
                $btn.data('processing', false);
            }
        }).fail(function () {
            alert('❌ Lỗi kết nối server.');
            $btn.text(originalText).prop('disabled', false);
            $btn.data('processing', false);
        });
    });
});
