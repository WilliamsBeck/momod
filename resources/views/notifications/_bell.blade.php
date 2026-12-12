{{-- Lonceng notifikasi stok menipis di topbar (dipanggil layouts/app lewat @includeIf). --}}
{{-- Isi dropdown diambil JavaScript dari route notifications.unread setiap 10 detik. --}}
@auth
    @php($unreadCount = auth()->user()->unreadNotifications()->count())

    <div class="dropdown" id="notif-bell" data-url="{{ route('notifications.unread') }}">
        <button type="button" class="btn-icon position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
            <i class="bi bi-bell"></i>
            <span id="notif-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                  @if ($unreadCount === 0) hidden @endif>{{ $unreadCount }}</span>
        </button>

        <div class="dropdown-menu dropdown-menu-end p-0 notif-menu">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <span class="fw-semibold">Notifikasi</span>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">Tandai semua dibaca</button>
                </form>
            </div>

            <div id="notif-list" class="notif-list">
                <div class="px-3 py-4 text-center text-muted small">Memuat...</div>
            </div>

            <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2 border-top text-decoration-none">Lihat semua</a>
        </div>
    </div>

    {{-- Contoh satu baris notifikasi. JavaScript menyalinnya lalu mengisi pesan, ikon, dan waktunya. --}}
    <template id="notif-item-template">
        <form method="POST" class="border-bottom" data-no-lock>
            @csrf
            <button type="submit" class="dropdown-item d-flex gap-2 py-2 text-wrap">
                <i class="bi notif-icon mt-1"></i>
                <span>
                    <span class="notif-message d-block small"></span>
                    <span class="notif-time text-muted" style="font-size: .75rem"></span>
                </span>
            </button>
        </form>
    </template>

    {{-- Tempat toast notifikasi baru, pojok kanan bawah --}}
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="notif-toasts"></div>

    @push('scripts')
        <script>
            // Polling notifikasi stok menipis: tanya server setiap 10 detik (tanpa library tambahan).
            (function () {
                const bell = document.getElementById('notif-bell');
                const badge = document.getElementById('notif-count');
                const list = document.getElementById('notif-list');
                const template = document.getElementById('notif-item-template');
                const toasts = document.getElementById('notif-toasts');

                // Id notifikasi yang sudah pernah tampil disimpan di browser,
                // supaya toast tidak muncul lagi saat pindah halaman.
                const storageKey = 'momod-notif-shown';
                let shown = JSON.parse(localStorage.getItem(storageKey) || 'null');
                let firstVisit = shown === null;   // pertama kali dibuka: notifikasi lama tidak dijadikan toast
                shown = shown || [];

                const icons = {
                    menipis: 'bi-exclamation-triangle-fill text-warning',
                    habis: 'bi-x-octagon-fill text-danger',
                };

                function render(data) {
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                    badge.hidden = data.count === 0;

                    list.innerHTML = '';
                    if (data.items.length === 0) {
                        list.innerHTML = '<div class="px-3 py-4 text-center text-muted small">Tidak ada notifikasi baru.</div>';
                    }

                    data.items.forEach(function (item) {
                        const row = template.content.cloneNode(true);
                        row.querySelector('form').action = '{{ url('notifications') }}/' + item.id + '/read';
                        row.querySelector('.notif-icon').className += ' ' + icons[item.level];
                        row.querySelector('.notif-message').textContent = item.message;
                        row.querySelector('.notif-time').textContent = item.created_at;
                        list.appendChild(row);
                    });
                }

                function showToasts(items) {
                    items.forEach(function (item) {
                        if (shown.includes(item.id)) {
                            return;
                        }
                        shown.push(item.id);

                        if (firstVisit) {
                            return;
                        }

                        const toast = document.createElement('div');
                        toast.className = 'toast align-items-center border-0 text-bg-' + (item.level === 'habis' ? 'danger' : 'warning');
                        toast.setAttribute('role', 'alert');
                        toast.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="bi bi-bell me-2"></i><span></span></div>'
                            + '<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
                        toast.querySelector('span').textContent = item.message;
                        toasts.appendChild(toast);

                        new bootstrap.Toast(toast, { delay: 8000 }).show();
                        toast.addEventListener('hidden.bs.toast', () => toast.remove());
                    });

                    // Cukup simpan 50 id terakhir
                    shown = shown.slice(-50);
                    localStorage.setItem(storageKey, JSON.stringify(shown));
                    firstVisit = false;
                }

                function poll() {
                    // Lewati kalau tab sedang tidak dibuka
                    if (document.hidden) {
                        return;
                    }

                    fetch(bell.dataset.url, { headers: { 'Accept': 'application/json' } })
                        .then(response => response.ok ? response.json() : Promise.reject(response))
                        .then(function (data) {
                            render(data);
                            showToasts(data.items);
                        })
                        .catch(() => {});   // misalnya sesi login habis: diam saja
                }

                poll();
                setInterval(poll, 10000);
                // Begitu tab dibuka lagi, langsung ambil yang terbaru
                document.addEventListener('visibilitychange', poll);
            })();
        </script>
    @endpush
@endauth
