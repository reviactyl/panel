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
        'title' => 'Server Timezone',
        'label' => 'Timezone',
        'placeholder' => 'Search timezones',
        'default' => 'Panel default',
        'no-results' => 'No timezones match your search.',
        'current-time' => 'Current time',
        'use-browser' => 'Use my timezone (:timezone)',
        'button' => 'Save',
        'saved' => 'The server timezone has been updated. Restart the server for its own clock to follow it.',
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
