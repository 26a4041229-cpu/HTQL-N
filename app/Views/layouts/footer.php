        </div><!-- end page-wrapper -->
    </div><!-- end main-content -->
</div><!-- end wrapper -->

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
var BASE_URL = '<?= BASE_URL ?>';

// =======================================
// Topbar clock
// =======================================
function updateClock() {
    var d = new Date();
    var pad = n => String(n).padStart(2,'0');
    document.getElementById('topbarTime').textContent =
        pad(d.getHours())+':'+pad(d.getMinutes())+':'+pad(d.getSeconds())+
        ' '+pad(d.getDate())+'/'+(pad(d.getMonth()+1))+'/'+d.getFullYear();
}
setInterval(updateClock, 1000);
updateClock();

// =======================================
// Sidebar toggle
// =======================================
document.getElementById('sidebarToggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
});

// =======================================
// Yêu cầu 3: Notification Bell
// =======================================
var notifLoaded = false;

function loadNotifications() {
    $.get(BASE_URL + '/api/notifications.php', function(res) {
        var count = res.count || 0;
        var badge = document.getElementById('notifCount');
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }

        var list = document.getElementById('notifList');
        if (!res.items || res.items.length === 0) {
            list.innerHTML = '<div class="text-center p-4 text-muted"><i class="fas fa-bell-slash fa-2x mb-2"></i><br>Không có thông báo mới</div>';
            return;
        }
        list.innerHTML = res.items.map(function(n) {
            var time = n.NgayTao ? new Date(n.NgayTao).toLocaleString('vi-VN') : '';
            return '<div class="notif-item ' + (n.DaDoc == 0 ? 'unread' : '') + '" data-id="' + n.ID + '">' +
                '<div class="notif-icon ' + getNotifIcon(n.LoaiThongBao) + '"><i class="fas ' + getNotifIconClass(n.LoaiThongBao) + '"></i></div>' +
                '<div class="notif-content">' +
                    '<div class="notif-title">' + (n.TieuDe || '') + '</div>' +
                    '<div class="notif-body">' + (n.NoiDung || '') + '</div>' +
                    '<div class="notif-time">' + time + '</div>' +
                '</div></div>';
        }).join('');

        // Click to mark read & navigate
        list.querySelectorAll('.notif-item').forEach(function(el) {
            el.addEventListener('click', function() {
                var id = this.dataset.id;
                $.post(BASE_URL + '/api/notifications.php', {action:'mark_read', id:id});
                this.classList.remove('unread');
            });
        });
    });
}

function getNotifIcon(type) {
    var map = {du_an:'icon-blue', de_nghi:'icon-green', he_thong:'icon-gray'};
    return map[type] || 'icon-gray';
}
function getNotifIconClass(type) {
    var map = {du_an:'fa-project-diagram', de_nghi:'fa-file-alt', he_thong:'fa-bell'};
    return map[type] || 'fa-bell';
}

// Poll mỗi 30 giây
setInterval(function() { loadNotifications(); }, 30000);
loadNotifications();

// Khi mở dropdown
$('#notifDropdown').on('click', function() {
    loadNotifications();
});

// Đánh dấu tất cả đã đọc
$('#markAllReadBtn').on('click', function(e) {
    e.stopPropagation();
    $.post(BASE_URL + '/api/notifications.php', {action:'mark_read', id:0}, function() {
        document.getElementById('notifCount').style.display = 'none';
        document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
    });
});

function showToast(message, type = 'success', title = '') {
    var icon = ['success','error','warning','info'].includes(type) ? type : 'success';
    SwalSMI.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: title || (icon === 'success' ? 'Thành công' : icon === 'error' ? 'Lỗi' : icon === 'warning' ? 'Cảnh báo' : 'Thông báo'),
        html: message,
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
        customClass: { popup: 'swal-smi-toast' }
    });
}

function showConfirmDialog(options) {
    return SwalSMI.fire(Object.assign({
        title: options.title || 'Xác nhận',
        html: options.html || '',
        icon: options.icon || 'warning',
        showCancelButton: true,
        confirmButtonText: options.confirmText || '<i class="fas fa-check mr-1"></i> Đồng ý',
        cancelButtonText: options.cancelText || '<i class="fas fa-times mr-1"></i> Hủy',
        reverseButtons: true,
        focusCancel: true,
        allowOutsideClick: options.allowOutsideClick !== undefined ? options.allowOutsideClick : false,
        customClass: { popup: 'swal-smi-modal' }
    }, options || {}));
}

function showMessageDialog(title, message, icon = 'info') {
    return SwalSMI.fire({
        title: title || 'Thông báo',
        html: message,
        icon: icon,
        showCancelButton: false,
        confirmButtonText: '<i class="fas fa-check mr-1"></i> Đóng',
        customClass: { popup: 'swal-smi-modal' },
        allowOutsideClick: false
    });
}
</script>

<?php if (!empty($extraJS)) echo $extraJS; ?>
</body>
</html>
