<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Notifikasi stok menipis milik user yang login
// Query selalu lewat $request->user()->notifications(), jadi punya user lain tidak bisa dibuka (404)
class NotificationController extends Controller
{
    // Daftar notifikasi, terbaru di atas. Filter: semua / belum dibaca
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

    // Dipanggil JS di layout tiap 10 detik (jumlah belum dibaca + 10 terbaru)
    public function unread(Request $request)
    {
        $items = $request->user()->unreadNotifications()->take(10)->get()->map(fn ($notification) => [
            'id' => $notification->id,
            'message' => $notification->data['message'] ?? '',
            'level' => $notification->data['level'] ?? 'menipis',
            'item_id' => $notification->data['item_id'] ?? null,
            'created_at' => $notification->created_at->diffForHumans(),   // "5 menit yang lalu"
        ]);

        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    // Klik notifikasi: tandai dibaca lalu buka kartu stoknya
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
