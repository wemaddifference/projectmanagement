<?php

namespace App\Http\Controllers;

class NotificationController extends Controller
{
    public function index()
    {
        $items = $this->me()->notifications()->limit(100)->get();

        return view('notifications', compact('items'));
    }

    public function readAll()
    {
        $this->me()->unreadNotifications->markAsRead();

        return back();
    }

    public function open(string $id)
    {
        $n = $this->me()->notifications()->findOrFail($id);
        $n->markAsRead();
        $url = $n->data['url'] ?? route('dashboard');
        // only allow in-app redirects
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && $host !== request()->getHost()) {
            $url = route('dashboard');
        }

        return redirect($url);
    }
}
