<?php

return [

    'label' => '警报',
    'plural_label' => '提醒',

    'sections' => [
        'content' => '内容',
        'content_description' => '警报的内容及其显示形式。',
        'buttons' => '行动号召',
        'buttons_description' => '最多添加三个可引导用户前往某处的按钮。',
        'display' => '显示',
        'display_description' => '警报会出现在哪里，以及用户是否可以关闭它。',
        'schedule' => '日程安排',
        'schedule_description' => '将这两个字段都留空，即可显示该提示，直到将其禁用为止。',
        'audience' => '受众',
        'audience_description' => '您设置的每条规则都必须匹配，用户才能看到该警报。登录页面上没有已登录的用户，因此在此处或“服务器”下设置的任何规则所触发的警报都不会在登录页面上显示。',
        'servers' => '服务器',
        'servers_description' => '根据用户可访问的服务器来定位目标人群。在服务器页面上，系统会根据当前浏览的服务器来验证规则。',
    ],

    'fields' => [
        'name' => '姓名',
        'type' => '类型',
        'title' => '标题',
        'message' => '消息',
        'color' => '点缀色',
        'buttons' => '按钮',
        'button_label' => '标签',
        'button_url' => '链接',
        'button_style' => '风格',
        'button_new_tab' => '在新标签页中打开',
        'dismiss_on_action' => '点击按钮后隐藏',
        'enabled' => '已启用',
        'placements' => '“Show On”',
        'priority' => '优先级',
        'dismissible' => '可驳回的',
        'redisplay_after_days' => '“再次显示”后',
        'starts_at' => '起价为',
        'ends_at' => '截止于',
        'audience' => '谁可以看到它',
        'users' => '特定用户',
        'languages' => '语言',
        'two_factor' => '双因素认证',
        'account_age_min' => '账户最低使用年限',
        'account_age_max' => '账户最大使用年限',
        'servers' => '服务器访问',
        'nodes' => '节点',
        'locations' => '地点',
        'nests' => '巢',
        'eggs' => '鸡蛋',
    ],

    'helpers' => [
        'name' => '仅在管理后台显示，以便区分不同警报。',
        'title' => '消息前显示的可选粗体标题。',
        'message' => '支持**粗体**文本和[链接](https://example.com)。',
        'color' => '覆盖该字体默认的颜色。',
        'button_url' => '完整的 URL，或此面板上的路径，例如 /account。',
        'dismiss_on_action' => '用户点击该提示中的任意一个按钮后，该提示就会消失。',
        'enabled' => '已禁用的警报会被保留，但永远不会显示。',
        'placements' => '此警报显示在面板的哪些部分。',
        'priority' => '优先级较高的警报会优先显示。',
        'dismissible' => '允许用户关闭该提示。该提示在用户使用的所有设备上均保持关闭状态。关闭此功能后，所有曾关闭该提示的用户都会再次收到该提示。',
        'redisplay_after_days' => '在警报关闭后经过这几天，重新显示该警报。若要保持警报关闭状态，请留空。',
        'starts_at' => '时间采用面板时区（:timezone）。',
        'ends_at' => '此时，该警报将不再显示。',
        'users' => '若不希望将提醒限制在特定人员范围内，请留空。',
        'languages' => '只有使用以下任一语言的用户才会看到该提示。',
        'account_age' => '自该账户创建以来的天数。',
        'server_filters' => '留空表示匹配任意选项。在此处选择某项时，需要有相应的服务器。',
    ],

    'types' => [
        'info' => '信息',
        'announcement' => '公告',
        'success' => '成功',
        'warning' => '警告',
        'danger' => '危险',
    ],

    'placements' => [
        'dashboard' => '仪表盘',
        'server' => '服务器页面',
        'account' => '账户页面',
        'auth' => '登录页面',
    ],

    'audiences' => [
        'everyone' => '大家',
        'admins' => '仅限管理员',
        'users' => '仅限常用户',
    ],

    'two_factor' => [
        'any' => '任何',
        'enabled' => '已启用',
        'disabled' => '未启用',
    ],

    'servers' => [
        'any' => '任何',
        'has' => '有权访问服务器',
        'owner' => '拥有一个服务器',
        'subuser' => '是某服务器的子用户',
        'none' => '没有服务器',
    ],

    'button_styles' => [
        'primary' => '小学',
        'secondary' => '中学',
    ],

    'statuses' => [
        'active' => '有效',
        'scheduled' => '已安排',
        'expired' => '已过期',
        'disabled' => '已禁用',
    ],

    'columns' => [
        'name' => '姓名',
        'type' => '类型',
        'status' => '状态',
        'audience' => '受众',
        'placements' => '播出于',
        'enabled' => '已启用',
        'dismissals' => '驳回',
        'clicks' => '点击量',
        'priority' => '优先级',
        'ends_at' => '完',
    ],

    'suffixes' => [
        'days' => '天',
    ],

    'actions' => [
        'add_button' => '“添加”按钮',
        'duplicate' => '重复项',
        'reset_dismissals' => '重置解雇记录',
        'reset_dismissals_description' => '所有曾关闭此提醒，或通过点击按钮将其隐藏的用户，都将再次看到该提醒。',
    ],

    'notices' => [
        'dismissals_reset' => '该警报对所有人再次可见。',
        'duplicated' => '该警报已被复制，且处于禁用状态。',
    ],

    'validation' => [
        'ends_after_start' => '结束时间必须晚于开始时间。',
        'age_range' => '账户的最大使用年限不得低于最小使用年限。',
        'button_url' => '请使用以 http:// 或 https:// 开头的完整网址、mailto: 链接，或以 / 开头的路径。',
    ],

    'copy_suffix' => ':name (copy)',

];
