<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Notifikasi stok menipis milik user yang login (master dan admin).
// Semua query lewat $request->user()->notifications(), jadi notifikasi milik user lain tidak ketemu (404).
class NotificationController extends Controller
{
    // Halaman daftar notifikasi, terbaru dulu. Filter: semua (bawaan) atau belum dibaca.
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = $request->user()->notifications()
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->paginate(15)
            ->withQueryString();

        $unreadCount = $request->user()->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'filter', 'unreadCount'));
    }

    // Dipanggil JavaScript di layout setiap 10 detik: jumlah belum dibaca dan 10 notifikasi terbaru.
    public function unread(Request $request)
    {
        $items = $request->user()->unreadNotifications()->take(10)->get()->map(fn ($notification) => [
            'id' => $notification->id,
            'message' => $notification->data['message'] ?? '',
            'level' => $notification->data['level'] ?? 'menipis',
            'item_id' => $notification->data['item_id'] ?? null,
            'created_at' => $notification->created_at->diffForHumans(),   // contoh: "5 menit yang lalu"
        ]);

        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    // Klik notifikasi: tandai dibaca, lalu buka kartu stok barangnya
    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $itemId = $notification->data['item_id'] ?? null;

        return redirect()->route('stock-cards.index', $itemId ? ['item_id' => $itemId] : []);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
