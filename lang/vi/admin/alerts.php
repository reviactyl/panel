<?php

return [

    'label' => 'Cảnh báo',
    'plural_label' => 'Cảnh báo',

    'sections' => [
        'content' => 'Nội dung',
        'content_description' => 'Nội dung và hình thức hiển thị của cảnh báo.',
        'buttons' => 'Kêu gọi hành động',
        'buttons_description' => 'Thêm tối đa ba nút để dẫn người dùng đến một trang nào đó.',
        'display' => 'Màn hình',
        'display_description' => 'Vị trí hiển thị thông báo và liệu người dùng có thể đóng thông báo đó hay không.',
        'schedule' => 'Lịch trình',
        'schedule_description' => 'Hãy để trống cả hai ô này để hiển thị thông báo cảnh báo cho đến khi nó được tắt.',
        'audience' => 'Đối tượng',
        'audience_description' => 'Mọi quy tắc bạn thiết lập đều phải khớp thì người dùng mới có thể nhìn thấy thông báo cảnh báo. Không có ai đăng nhập trên các trang đăng nhập, do đó, thông báo cảnh báo có bất kỳ quy tắc nào được thiết lập tại đây hoặc trong phần Máy chủ sẽ không bao giờ hiển thị ở đó.',
        'servers' => 'Máy chủ',
        'servers_description' => 'Xác định đối tượng dựa trên các máy chủ mà họ có thể truy cập. Trên trang máy chủ, các quy tắc sẽ được kiểm tra dựa trên máy chủ đang được xem.',
    ],

    'fields' => [
        'name' => 'Tên',
        'type' => 'Loại',
        'title' => 'Tiêu đề',
        'message' => 'Thông điệp',
        'color' => 'Màu nhấn',
        'buttons' => 'Các nút',
        'button_label' => 'Nhãn',
        'button_url' => 'Liên kết',
        'button_style' => 'Phong cách',
        'button_new_tab' => 'Mở trong một tab mới',
        'dismiss_on_action' => 'Ẩn sau khi nhấp vào nút',
        'enabled' => 'Đã bật',
        'placements' => 'Phát sóng',
        'priority' => 'Ưu tiên',
        'dismissible' => 'Có thể bị bác bỏ',
        'redisplay_after_days' => 'Hiển thị lại sau',
        'starts_at' => 'Giá khởi điểm từ',
        'ends_at' => 'Kết thúc vào lúc',
        'audience' => 'Ai có thể xem nội dung này',
        'users' => 'Người dùng cụ thể',
        'languages' => 'Ngôn ngữ',
        'two_factor' => 'Xác thực hai yếu tố',
        'account_age_min' => 'Thời gian mở tài khoản tối thiểu',
        'account_age_max' => 'Thời gian tồn tại tối đa của tài khoản',
        'servers' => 'Quyền truy cập máy chủ',
        'nodes' => 'Các nút',
        'locations' => 'Địa điểm',
        'nests' => 'Tổ',
        'eggs' => 'Trứng',
    ],

    'helpers' => [
        'name' => 'Chỉ hiển thị trong khu vực quản trị để phân biệt các cảnh báo.',
        'title' => 'Một tiêu đề in đậm tùy chọn được hiển thị trước nội dung tin nhắn.',
        'message' => 'Hỗ trợ văn bản **in đậm** và [liên kết](https://example.com).',
        'color' => 'Ghi đè màu mặc định của phông chữ.',
        'button_url' => 'Một URL đầy đủ, hoặc một đường dẫn trên bảng điều khiển này, chẳng hạn như /account.',
        'dismiss_on_action' => 'Thông báo sẽ biến mất đối với người dùng ngay khi họ nhấn vào một trong các nút trên đó.',
        'enabled' => 'Các cảnh báo bị vô hiệu hóa vẫn được lưu giữ nhưng không bao giờ được hiển thị.',
        'placements' => 'Các phần của bảng điều khiển mà cảnh báo này được hiển thị.',
        'priority' => 'Các thông báo có mức độ ưu tiên cao hơn sẽ được hiển thị trước.',
        'dismissible' => 'Cho phép người dùng đóng thông báo. Thông báo sẽ vẫn ở trạng thái đã đóng trên mọi thiết bị mà họ sử dụng. Việc tắt tính năng này sẽ làm xuất hiện lại thông báo cho tất cả những người đã đóng nó.',
        'redisplay_after_days' => 'Hiển thị lại cảnh báo sau số ngày này kể từ khi nó được đóng. Để trống để giữ nguyên trạng thái đã đóng.',
        'starts_at' => 'Thời gian được hiển thị theo múi giờ của bảng điều khiển (:timezone).',
        'ends_at' => 'Lúc này, cảnh báo sẽ không còn hiển thị nữa.',
        'users' => 'Để trống để không giới hạn cảnh báo cho những người cụ thể.',
        'languages' => 'Chỉ những người sử dụng một trong các ngôn ngữ này mới nhìn thấy thông báo cảnh báo.',
        'account_age' => 'Trong những ngày kể từ khi tài khoản được tạo.',
        'server_filters' => 'Để trống để phù hợp với bất kỳ tùy chọn nào. Việc chọn một tùy chọn ở đây đòi hỏi phải có máy chủ tương ứng.',
    ],

    'types' => [
        'info' => 'Thông tin',
        'announcement' => 'Thông báo',
        'success' => 'Thành công',
        'warning' => 'Cảnh báo',
        'danger' => 'Nguy hiểm',
    ],

    'placements' => [
        'dashboard' => 'Bảng điều khiển',
        'server' => 'Trang máy chủ',
        'account' => 'Trang tài khoản',
        'auth' => 'Trang đăng nhập',
    ],

    'audiences' => [
        'everyone' => 'Mọi người',
        'admins' => 'Chỉ dành cho quản trị viên',
        'users' => 'Chỉ dành cho người dùng thường xuyên',
    ],

    'two_factor' => [
        'any' => 'Bất kỳ',
        'enabled' => 'Đã bật',
        'disabled' => 'Chưa được bật',
    ],

    'servers' => [
        'any' => 'Bất kỳ',
        'has' => 'Có quyền truy cập vào máy chủ',
        'owner' => 'Sở hữu một máy chủ',
        'subuser' => 'Là người dùng phụ của một máy chủ',
        'none' => 'Không có máy chủ nào',
    ],

    'button_styles' => [
        'primary' => 'Tiểu học',
        'secondary' => 'Trung học',
    ],

    'statuses' => [
        'active' => 'Hoạt động',
        'scheduled' => 'Theo lịch trình',
        'expired' => 'Đã hết hạn',
        'disabled' => 'Người khuyết tật',
    ],

    'columns' => [
        'name' => 'Tên',
        'type' => 'Loại',
        'status' => 'Tình trạng',
        'audience' => 'Đối tượng',
        'placements' => 'Được chiếu trên',
        'enabled' => 'Đã bật',
        'dismissals' => 'Bị sa thải',
        'clicks' => 'Lượt nhấp chuột',
        'priority' => 'Ưu tiên',
        'ends_at' => 'Kết thúc',
    ],

    'suffixes' => [
        'days' => 'ngày',
    ],

    'actions' => [
        'add_button' => 'Nút Thêm',
        'duplicate' => 'Bản trùng lặp',
        'reset_dismissals' => 'Đặt lại các trường hợp sa thải',
        'reset_dismissals_description' => 'Tất cả những ai đã đóng thông báo này hoặc ẩn nó bằng cách nhấn vào nút sẽ lại thấy thông báo này.',
    ],

    'notices' => [
        'dismissals_reset' => 'Cảnh báo hiện đã hiển thị trở lại cho tất cả mọi người.',
        'duplicated' => 'Cảnh báo này đã bị tạo trùng lặp và vẫn ở trạng thái bị vô hiệu hóa.',
    ],

    'validation' => [
        'ends_after_start' => 'Thời gian kết thúc phải muộn hơn thời gian bắt đầu.',
        'age_range' => 'Tuổi tối đa của tài khoản không được thấp hơn tuổi tối thiểu.',
        'button_url' => 'Hãy sử dụng một URL đầy đủ bắt đầu bằng http:// hoặc https://, một liên kết mailto: hoặc một đường dẫn bắt đầu bằng /.',
    ],

    'copy_suffix' => ':tên (bản sao)',

];
