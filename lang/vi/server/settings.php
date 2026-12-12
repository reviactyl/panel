<?php

return [
    'title' => 'Cài đặt',
    'sftp' => [
        'title' => 'Chi tiết SFTP',
        'address' => 'Địa chỉ máy chủ',
        'username' => 'Tên người dùng',
        'password' => 'Mật khẩu SFTP của bạn giống với mật khẩu bạn sử dụng để truy cập bảng này.',
        'button' => 'Khởi chạy SFTP',
    ],
    'info' => [
        'title' => 'Thông tin gỡ lỗi',
        'node' => 'Nút',
        'server' => 'Mã máy chủ',
        'public-status-page' => 'Trang trạng thái công khai',
    ],
    'rename' => [
        'title' => 'Thay đổi chi tiết máy chủ',
        'name' => 'Tên máy chủ',
        'description' => 'Mô tả máy chủ',
        'button' => 'Cứu',
    ],
    'timezone' => [
        'title' => 'Múi giờ máy chủ',
        'label' => 'Múi giờ',
        'placeholder' => 'Tìm kiếm múi giờ',
        'default' => 'Cài đặt mặc định của bảng điều khiển',
        'no-results' => 'Không có múi giờ nào khớp với tìm kiếm của bạn.',
        'current-time' => 'Giờ hiện tại',
        'use-browser' => 'Sử dụng múi giờ của tôi (:timezone)',
        'button' => 'Lưu',
        'saved' => 'Múi giờ của máy chủ đã được cập nhật. Hãy khởi động lại máy chủ để đồng hồ hệ thống của máy chủ đồng bộ với múi giờ mới.',
    ],
    'reinstall' => [
        'title' => 'Cài đặt lại máy chủ',
        'confirm-title' => 'Xác nhận cài đặt lại máy chủ',
        'confirm' => 'Có, cài đặt lại máy chủ',
        'info' => 'Máy chủ của bạn sẽ bị dừng và một số tệp có thể bị xóa hoặc sửa đổi trong quá trình này, bạn có chắc chắn muốn tiếp tục không?',
        'info-1' => 'Việc cài đặt lại máy chủ của bạn sẽ dừng máy chủ, sau đó chạy lại tập lệnh cài đặt đã thiết lập máy chủ ban đầu.',
        'info-2' => 'Một số tệp có thể bị xóa hoặc sửa đổi trong quá trình này, vui lòng sao lưu dữ liệu của bạn trước khi tiếp tục.',
        'button' => 'Cài đặt lại máy chủ',
        'disabled' => 'Không thể cài đặt lại vì máy chủ này đã được cấu hình để bỏ qua tập lệnh cài đặt của egg.',
    ],
];
