<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    private function conversation(): Conversation
    {
        return Conversation::firstOrCreate(['user_id' => auth()->id()]);
    }

    public function show()
    {
        return $this->conversation()->load('operator:id,name');
    }

    public function messages()
    {
        $conversation = $this->conversation();

        // operatorun yazdığı mesajları oxundu işarələ
        $conversation->messages()
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $conversation->messages()
            ->with('sender:id,name,role')
            ->latest('id')
            ->cursorPaginate(30);
    }

    public function send(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'order_id' => [
                'nullable',
                Rule::exists('orders', 'id')->where('user_id', $user->id),
            ],
        ]);

        $conversation = $this->conversation();

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'order_id' => $data['order_id'] ?? null,
            'body' => $data['body'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json($message->load('sender:id,name,role'), 201);
    }
}
