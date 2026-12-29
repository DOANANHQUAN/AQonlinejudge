(function () {
    'use strict';

    // Còn bài chờ chấm thì cứ 5 giây cập nhật lại khung "Bài đã nộp",
    // không tải lại cả trang nên file đang chọn không bị mất
    function refreshHistory() {
        if (!document.querySelector('[data-waiting]')) {
            return;
        }
        fetch(location.href, { cache: 'no-store' })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                var page = new DOMParser().parseFromString(html, 'text/html');
                var fresh = page.getElementById('history');
                if (fresh) {
                    document.getElementById('history').replaceWith(fresh);
                }
            })
            .catch(function () { /* mất kết nối tạm thời: thử lại ở lượt sau */ })
            .then(function () { setTimeout(refreshHistory, 5000); });
    }
    setTimeout(refreshHistory, 5000);
})();
