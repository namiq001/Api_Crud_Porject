<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OperatorChatController extends Controller
{
    public function index()
    {
        return Conversation::with(['user:id,name,email', 'lastMessage', 'operator:id,name'])
            ->withCount(['messages as unread_count' => function ($q) {
                $q->whereNull('read_at')
                    ->whereColumn('messages.sender_id', 'conversations.user_id');
            }])
            ->whereNotNull('last_message_at')
            ->orderByDesc('last_message_at')
            ->paginate(20);
    }

    public function messages($id)
    {
        $conversation = Conversation::findOrFail($id);

        // userin yazdığı mesajları oxundu işarələ
        $conversation->messages()
            ->where('sender_id', $conversation->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $conversation->messages()
            ->with('sender:id,name,role', 'order:id,status')
            ->latest('id')
            ->cursorPaginate(30);
    }

    public function send(Request $request, $id)
    {
        $conversation = Conversation::findOrFail($id);

        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'order_id' => [
                'nullable',
                Rule::exists('orders', 'id')->where('user_id', $conversation->user_id),
            ],
        ]);

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'order_id' => $data['order_id'] ?? null,
            'body' => $data['body'],
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'operator_id' => $request->user()->id,
        ]);

        return response()->json($message->load('sender:id,name,role'), 201);
    }
}
